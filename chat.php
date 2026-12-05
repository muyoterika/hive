<?php
session_start();
require_once 'db_connect.php';
require_once 'r2_storage.php';
require_once 'env_config.php';
require_once 'mailer.php';
require_once 'beestie_access.php';

// 1. Enforce login
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id   = (int) $_SESSION['user_id'];
$user_code = (int) $_SESSION['user_code'];

$act_stmt = $conn->prepare("UPDATE user SET last_active_at = NOW() WHERE user_id = ?");
$act_stmt->bind_param("i", $user_id);
$act_stmt->execute();
$act_stmt->close();

// Fetch live verification & account status
$v_stmt = $conn->prepare("SELECT is_id_verified, account_status FROM user WHERE user_id = ?");
$v_stmt->bind_param("i", $user_id);
$v_stmt->execute();
$u_row = $v_stmt->get_result()->fetch_assoc();
$v_stmt->close();

$is_verified_user = ($u_row && ((int)$u_row['is_id_verified'] === 1 || $user_code === 3));

// Preset Beestie avatars (matches `beestie.php`)
function getChatBeestieAvatar(string $avatar_id): array {
    $presets = [
        'bee_classic' => ['bg' => '#FEF3C7', 'accent' => '#D97706', 'emoji' => '🐝'],
        'iskolar'     => ['bg' => '#FEE2E2', 'accent' => '#991B1B', 'emoji' => '🎓'],
        'night_owl'   => ['bg' => '#E0E7FF', 'accent' => '#3730A3', 'emoji' => '🦉'],
        'early_bird'  => ['bg' => '#D1FAE5', 'accent' => '#065F46', 'emoji' => '🐥'],
        'coffee_fuel' => ['bg' => '#FFEDD5', 'accent' => '#9A3412', 'emoji' => '☕'],
        'bookworm'    => ['bg' => '#FCE7F3', 'accent' => '#9D174D', 'emoji' => '📚'],
        'chill_cat'   => ['bg' => '#F3E8FF', 'accent' => '#6B21A8', 'emoji' => '🐱'],
        'sunflower'   => ['bg' => '#ECFCCB', 'accent' => '#3F6212', 'emoji' => '🌻'],
    ];
    return $presets[$avatar_id] ?? $presets['bee_classic'];
}

// Helper: Verify user belongs to thread and return thread metadata (supports both Listing & Beestie threads)
function getAuthorizedThread(mysqli $conn, int $thread_id, int $user_id): ?array {
    $stmt = $conn->prepare("
        SELECT 
            ct.thread_id,
            ct.listing_id,
            ct.seeker_id,
            ct.keeper_id,
            ct.created_at,
            l.title AS listing_title,
            l.monthly_rent,
            l.status AS listing_status,
            p.name AS property_name,
            (SELECT lp.image_url FROM listing_photo lp WHERE lp.listing_id = l.listing_id ORDER BY lp.is_primary DESC, lp.photo_id ASC LIMIT 1) AS cover_photo,
            s.first_name AS seeker_first_name,
            s.last_name AS seeker_last_name,
            s.is_id_verified AS seeker_verified,
            srp.avatar_id AS seeker_avatar,
            k.first_name AS keeper_first_name,
            k.last_name AS keeper_last_name,
            k.is_id_verified AS keeper_verified,
            krp.avatar_id AS keeper_avatar,
            ct.last_notified_at,
            s.email AS seeker_email,
            s.last_active_at AS seeker_last_active,
            k.email AS keeper_email,
            k.last_active_at AS keeper_last_active
        FROM chat_thread ct
        LEFT JOIN listing l ON ct.listing_id = l.listing_id
        LEFT JOIN property p ON l.property_id = p.property_id
        JOIN user s ON ct.seeker_id = s.user_id
        JOIN user k ON ct.keeper_id = k.user_id
        LEFT JOIN roommate_profile srp ON s.user_id = srp.user_id
        LEFT JOIN roommate_profile krp ON k.user_id = krp.user_id
        WHERE ct.thread_id = ?
          AND (ct.seeker_id = ? OR ct.keeper_id = ?)
    ");
    $stmt->bind_param("iii", $thread_id, $user_id, $user_id);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $row ?: null;
}

// 1B. GLOBAL UNREAD SUMMARY ENDPOINT (For Nav Badge & Sound Notifier across all pages)
if (isset($_GET['ajax']) && $_GET['ajax'] === 'unread_summary') {
    header('Content-Type: application/json; charset=utf-8');

    $u_stmt = $conn->prepare("
        SELECT
            COUNT(cm.message_id) AS unread_total,
            COALESCE(MAX(cm.message_id), 0) AS latest_msg_id
        FROM chat_message cm
        JOIN chat_thread ct ON cm.thread_id = ct.thread_id
        WHERE (ct.seeker_id = ? OR ct.keeper_id = ?)
          AND cm.sender_id != ?
          AND cm.is_read = 0
    ");
    $u_stmt->bind_param("iii", $user_id, $user_id, $user_id);
    $u_stmt->execute();
    $res_u = $u_stmt->get_result()->fetch_assoc();
    $u_stmt->close();

    echo json_encode([
        'unread_total'  => (int) ($res_u['unread_total'] ?? 0),
        'latest_msg_id' => (int) ($res_u['latest_msg_id'] ?? 0)
    ]);
    exit();
}

// 2. AJAX POLLING ENDPOINT: Fetch new messages in active thread
if (isset($_GET['ajax']) && $_GET['ajax'] === 'poll') {
    header('Content-Type: application/json; charset=utf-8');
    $thread_id = (int) ($_GET['thread_id'] ?? 0);
    $after_id  = (int) ($_GET['after_id'] ?? 0);

    $thread = getAuthorizedThread($conn, $thread_id, $user_id);
    if (!$thread) {
        http_response_code(403);
        echo json_encode(['error' => 'Unauthorized thread']);
        exit();
    }

    // Mark incoming unread messages as read
    $read_stmt = $conn->prepare("
        UPDATE chat_message 
        SET is_read = 1 
        WHERE thread_id = ? AND sender_id != ? AND is_read = 0
    ");
    $read_stmt->bind_param("ii", $thread_id, $user_id);
    $read_stmt->execute();
    $read_stmt->close();

    // Fetch messages newer than after_id
    $m_stmt = $conn->prepare("
        SELECT message_id, sender_id, message_text, sent_at, is_read
        FROM chat_message
        WHERE thread_id = ? AND message_id > ?
        ORDER BY message_id ASC
    ");
    $m_stmt->bind_param("ii", $thread_id, $after_id);
    $m_stmt->execute();
    $new_msgs = $m_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $m_stmt->close();

    // Return latest read status of user's own messages so "Seen" updates live
    $seen_stmt = $conn->prepare("
        SELECT MAX(message_id) AS last_seen_id
        FROM chat_message
        WHERE thread_id = ? AND sender_id = ? AND is_read = 1
    ");
    $seen_stmt->bind_param("ii", $thread_id, $user_id);
    $seen_stmt->execute();
    $last_seen_id = (int) ($seen_stmt->get_result()->fetch_assoc()['last_seen_id'] ?? 0);
    $seen_stmt->close();

    $formatted = [];
    foreach ($new_msgs as $m) {
        $formatted[] = [
            'message_id'   => (int) $m['message_id'],
            'sender_id'    => (int) $m['sender_id'],
            'is_mine'      => ((int) $m['sender_id'] === $user_id),
            'message_text' => $m['message_text'],
            'sent_at'      => date('M j, g:i A', strtotime($m['sent_at'])),
            'is_read'      => (int) $m['is_read']
        ];
    }

    echo json_encode([
        'messages'     => $formatted,
        'last_seen_id' => $last_seen_id
    ]);
    exit();
}

// 3. HANDLE MESSAGE SUBMISSION (Supports both AJAX JSON & Standard Form POST)
$error   = "";
$is_ajax = (isset($_POST['ajax']) && $_POST['ajax'] === '1');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'send_message') {
    $thread_id    = (int) ($_POST['thread_id'] ?? 0);
    $message_text = trim($_POST['message_text'] ?? '');

    if (!$is_verified_user) {
        $err_msg = "Your ID / PUP COR must be verified before you can send messages.";
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(403);
            echo json_encode(['error' => $err_msg]);
            exit();
        }
        $error = $err_msg;
    } elseif ($message_text === '') {
        $err_msg = "Message cannot be empty.";
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode(['error' => $err_msg]);
            exit();
        }
        $error = $err_msg;
    } elseif (mb_strlen($message_text, 'UTF-8') > 2000) {
        $err_msg = "Message is too long (maximum 2,000 characters).";
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            http_response_code(400);
            echo json_encode(['error' => $err_msg]);
            exit();
        }
        $error = $err_msg;
    } else {
        $thread = getAuthorizedThread($conn, $thread_id, $user_id);
        if (!$thread) {
            $err_msg = "Conversation not found or access denied.";
            if ($is_ajax) {
                header('Content-Type: application/json; charset=utf-8');
                http_response_code(403);
                echo json_encode(['error' => $err_msg]);
                exit();
            }
            $error = $err_msg;
        } else {
            $ins = $conn->prepare("
                INSERT INTO chat_message (thread_id, sender_id, message_text, is_read)
                VALUES (?, ?, ?, 0)
            ");
            $ins->bind_param("iis", $thread_id, $user_id, $message_text);

            if ($ins->execute()) {
                $new_id = (int) $ins->insert_id;
                $ins->close();

                // Check if recipient is offline (> 2 mins inactive) and thread hasn't notified in last 15 mins
                $sender_is_seeker  = ((int)$thread['seeker_id'] === $user_id);
                $recipient_email   = $sender_is_seeker ? $thread['keeper_email'] : $thread['seeker_email'];
                $recipient_name    = $sender_is_seeker
                    ? ($thread['keeper_first_name'] . ' ' . $thread['keeper_last_name'])
                    : ($thread['seeker_first_name'] . ' ' . $thread['seeker_last_name']);
                $sender_name       = $sender_is_seeker
                    ? ($thread['seeker_first_name'] . ' ' . $thread['seeker_last_name'])
                    : ($thread['keeper_first_name'] . ' ' . $thread['keeper_last_name']);
                $recipient_active  = $sender_is_seeker ? $thread['keeper_last_active'] : $thread['seeker_last_active'];
                $last_notified     = $thread['last_notified_at'];
                $email_subject_ctx = !empty($thread['listing_id'])
                    ? (string)$thread['listing_title']
                    : 'Beestie Roommate Match';

                $is_offline  = ($recipient_active === null) || (strtotime($recipient_active) < (time() - 120));
                $cooldown_ok = ($last_notified === null) || (strtotime($last_notified) < (time() - 900));

                if ($is_offline && $cooldown_ok && !empty($recipient_email)) {
                    if (sendNewMessageNotification(
                        $recipient_email,
                        $recipient_name,
                        $sender_name,
                        $email_subject_ctx,
                        $message_text,
                        $thread_id
                    )) {
                        $upd_n = $conn->prepare("UPDATE chat_thread SET last_notified_at = NOW() WHERE thread_id = ?");
                        $upd_n->bind_param("i", $thread_id);
                        $upd_n->execute();
                        $upd_n->close();
                    }
                }

                if ($is_ajax) {
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode([
                        'status'  => 'ok',
                        'message' => [
                            'message_id'   => $new_id,
                            'sender_id'    => $user_id,
                            'is_mine'      => true,
                            'message_text' => $message_text,
                            'sent_at'      => date('M j, g:i A'),
                            'is_read'      => 0
                        ]
                    ]);
                    exit();
                }

                header("Location: chat.php?thread_id=" . $thread_id);
                exit();
            } else {
                $ins->close();
                $err_msg = "Database error while sending your message.";
                if ($is_ajax) {
                    header('Content-Type: application/json; charset=utf-8');
                    http_response_code(500);
                    echo json_encode(['error' => $err_msg]);
                    exit();
                }
                $error = $err_msg;
            }
        }
    }
}

// 4. FETCH ALL THREADS FOR LOGGED-IN USER (Ordered by latest activity)
$t_stmt = $conn->prepare("
    SELECT 
        ct.thread_id,
        ct.listing_id,
        ct.seeker_id,
        ct.keeper_id,
        ct.created_at,
        l.title AS listing_title,
        l.monthly_rent,
        p.name AS property_name,
        (SELECT lp.image_url FROM listing_photo lp WHERE lp.listing_id = l.listing_id ORDER BY lp.is_primary DESC, lp.photo_id ASC LIMIT 1) AS cover_photo,
        s.first_name AS seeker_first_name,
        s.last_name AS seeker_last_name,
        srp.avatar_id AS seeker_avatar,
        k.first_name AS keeper_first_name,
        k.last_name AS keeper_last_name,
        krp.avatar_id AS keeper_avatar,
        (SELECT cm.message_text FROM chat_message cm WHERE cm.thread_id = ct.thread_id ORDER BY cm.message_id DESC LIMIT 1) AS last_message,
        (SELECT cm.sent_at FROM chat_message cm WHERE cm.thread_id = ct.thread_id ORDER BY cm.message_id DESC LIMIT 1) AS last_message_at,
        (SELECT COUNT(*) FROM chat_message cm WHERE cm.thread_id = ct.thread_id AND cm.sender_id != ? AND cm.is_read = 0) AS unread_count
    FROM chat_thread ct
    LEFT JOIN listing l ON ct.listing_id = l.listing_id
    LEFT JOIN property p ON l.property_id = p.property_id
    JOIN user s ON ct.seeker_id = s.user_id
    JOIN user k ON ct.keeper_id = k.user_id
    LEFT JOIN roommate_profile srp ON s.user_id = srp.user_id
    LEFT JOIN roommate_profile krp ON k.user_id = krp.user_id
    WHERE ct.seeker_id = ? OR ct.keeper_id = ?
    ORDER BY COALESCE(last_message_at, ct.created_at) DESC
");
$t_stmt->bind_param("iii", $user_id, $user_id, $user_id);
$t_stmt->execute();
$threads = $t_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$t_stmt->close();

// 5. DETERMINE ACTIVE THREAD (From ?thread_id= or default to top thread)
$active_thread_id = isset($_GET['thread_id']) ? (int) $_GET['thread_id'] : 0;
if ($active_thread_id <= 0 && !empty($threads)) {
    $active_thread_id = (int) $threads[0]['thread_id'];
}

$active_thread   = null;
$active_messages = [];

if ($active_thread_id > 0) {
    $active_thread = getAuthorizedThread($conn, $active_thread_id, $user_id);

    if ($active_thread) {
        // Mark incoming unread messages as read
        $mark_stmt = $conn->prepare("
            UPDATE chat_message 
            SET is_read = 1 
            WHERE thread_id = ? AND sender_id != ? AND is_read = 0
        ");
        $mark_stmt->bind_param("ii", $active_thread_id, $user_id);
        $mark_stmt->execute();
        $mark_stmt->close();

        // Sync unread count to 0 in sidebar list for active thread
        foreach ($threads as &$t_item) {
            if ((int)$t_item['thread_id'] === $active_thread_id) {
                $t_item['unread_count'] = 0;
                break;
            }
        }
        unset($t_item);

        // Fetch full message history
        $msg_stmt = $conn->prepare("
            SELECT message_id, sender_id, message_text, sent_at, is_read
            FROM chat_message
            WHERE thread_id = ?
            ORDER BY message_id ASC
        ");
        $msg_stmt->bind_param("i", $active_thread_id);
        $msg_stmt->execute();
        $active_messages = $msg_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $msg_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hive - Messages</title>
    <style>
        * { box-sizing: border-box; }
        body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #FFF6DE; color: #1f2937; }
        .hub-shell { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }
        .hub-fixed-top { flex-shrink: 0; }
        .hub-workspace { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .chat-page-main { flex: 1 1 0%; min-width: 0; min-height: 0; overflow-y: auto; }
        .container { max-width: 1120px; margin: 0 auto; padding: 20px; }
        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .hub-shell { height: 100vh; height: 100dvh; overflow: hidden; }
            .hub-workspace { overflow: hidden; }
            .chat-page-main { overflow: hidden; display: flex; flex-direction: column; }
            .chat-page-main .container { flex: 1; min-height: 0; width: 100%; padding: 16px 24px 76px; display: flex; flex-direction: column; }
            .chat-shell { flex: 1; min-height: 0; height: auto; }
        }

        .alert-warn { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 12px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }

        /* Chat Shell */
        .chat-shell { display: grid; grid-template-columns: 330px 1fr; background: #fff; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden; height: 74vh; min-height: 520px; }

        /* Left Sidebar: Threads */
        .thread-sidebar { border-right: 1px solid #e5e7eb; display: flex; flex-direction: column; background: #fafafa; overflow: hidden; }
        .sidebar-header { padding: 14px 16px; border-bottom: 1px solid #e5e7eb; background: #fff; font-weight: bold; font-size: 15px; display: flex; justify-content: space-between; align-items: center; }
        .thread-list { flex: 1; overflow-y: auto; }
        .thread-item { display: flex; gap: 10px; padding: 12px 14px; border-bottom: 1px solid #f3f4f6; text-decoration: none; color: inherit; align-items: center; transition: background 0.15s; }
        .thread-item:hover { background: #f3f4f6; }
        .thread-item.active { background: #fffbeb; border-left: 4px solid #f59e0b; }
        .thread-thumb { width: 48px; height: 48px; border-radius: 6px; object-fit: cover; background: #e5e7eb; flex-shrink: 0; }
        .beestie-thumb { width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; }
        .thread-meta { flex: 1; min-width: 0; }
        .thread-top { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
        .thread-name { font-weight: bold; font-size: 14px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
        .thread-time { font-size: 11px; color: #9ca3af; flex-shrink: 0; }
        .thread-listing { font-size: 12px; color: #d97706; font-weight: bold; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
        .thread-listing.beestie-tag { color: #3730a3; }
        .thread-preview { font-size: 12.5px; color: #6b7280; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; margin-top: 2px; }
        .unread-pill { background: #f59e0b; color: #fff; font-size: 11px; font-weight: bold; padding: 2px 7px; border-radius: 999px; flex-shrink: 0; }

        /* Right Pane: Active Conversation */
        .chat-main { display: flex; flex-direction: column; overflow: hidden; background: #fff; }
        .chat-header { padding: 12px 18px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; gap: 12px; background: #fff; }
        .chat-partner { display: flex; align-items: center; gap: 12px; min-width: 0; }
        .chat-partner img { width: 44px; height: 44px; border-radius: 6px; object-fit: cover; background: #e5e7eb; }
        .chat-partner .beestie-header-avatar { width: 44px; height: 44px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 21px; flex-shrink: 0; }
        .badge-verified { background: #d1fae5; color: #065f46; font-size: 11px; padding: 2px 7px; border-radius: 10px; font-weight: bold; margin-left: 6px; }
        .btn-listing-link {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 24px;
            background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
            color: #1C1917;
            text-decoration: none;
            border-radius: 9999px;
            font-size: 13.5px;
            font-weight: 700;
            white-space: nowrap;
            border: 1px solid #B8750D;
            box-shadow: 0 2px 10px rgba(229, 147, 18, 0.28);
            transition: transform 0.15s ease, filter 0.15s ease;
        }
        .btn-listing-link:hover { filter: brightness(1.05); transform: translateY(-1px); }

        .messages-feed { flex: 1; overflow-y: auto; padding: 18px; background: #f9fafb; display: flex; flex-direction: column; gap: 10px; }

        /* Community Conduct & Anti-Profanity Reminder at Start of Thread */
        .chat-safety-banner {
            align-self: center;
            max-width: 88%;
            background: #fffbeb;
            border: 1px solid #fde68a;
            border-radius: 10px;
            padding: 11px 15px;
            margin-bottom: 6px;
            text-align: center;
            font-size: 12.5px;
            color: #78350f;
            line-height: 1.45;
        }
        .chat-safety-banner strong { color: #92400e; }
        .chat-safety-banner a { color: #b45309; font-weight: bold; text-decoration: underline; }

        .new-thread-prompt {
            align-self: center;
            max-width: 80%;
            background: #ffffff;
            border: 1px dashed #d1d5db;
            border-radius: 10px;
            padding: 14px 18px;
            margin: auto 0;
            text-align: center;
            color: #4b5563;
            font-size: 13.5px;
            line-height: 1.5;
        }

        .msg-row { display: flex; flex-direction: column; max-width: 72%; }
        .msg-row.mine { align-self: flex-end; align-items: flex-end; }
        .msg-row.theirs { align-self: flex-start; align-items: flex-start; }
        .msg-bubble { padding: 10px 14px; border-radius: 14px; font-size: 14px; line-height: 1.45; white-space: pre-wrap; word-wrap: break-word; }
        .msg-row.mine .msg-bubble { background: #f59e0b; color: #fff; border-bottom-right-radius: 4px; }
        .msg-row.theirs .msg-bubble { background: #fff; color: #1f2937; border: 1px solid #e5e7eb; border-bottom-left-radius: 4px; }
        .msg-stamp { font-size: 11px; color: #9ca3af; margin-top: 3px; }

        .chat-composer { padding: 12px 16px; border-top: 1px solid #e5e7eb; background: #fff; display: flex; gap: 10px; align-items: flex-end; }
        .chat-composer textarea { flex: 1; resize: none; border: 1px solid #d1d5db; border-radius: 8px; padding: 10px 12px; font-family: inherit; font-size: 14px; max-height: 110px; outline: none; }
        .chat-composer textarea:focus { border-color: #f59e0b; }
        .btn-send { background: #f59e0b; color: #fff; border: none; border-radius: 8px; padding: 10px 18px; font-weight: bold; font-size: 14px; cursor: pointer; }
        .btn-send:hover { background: #d97706; }
        .btn-send:disabled { background: #9ca3af; cursor: not-allowed; }

        .empty-state { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; padding: 30px; color: #6b7280; }
        .btn-hub { display: inline-block; margin-top: 12px; padding: 9px 16px; background: #f59e0b; color: #fff; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; }

        @media (max-width: 768px) {
            .chat-shell { grid-template-columns: 1fr; height: auto; }
            .thread-sidebar { max-height: 240px; border-right: none; border-bottom: 1px solid #e5e7eb; }
            .messages-feed { min-height: 340px; max-height: 420px; }
            .chat-safety-banner { max-width: 100%; }
        }
    </style>
</head>
<body>

<div class="hub-shell">
<header class="hub-fixed-top">
<?php include 'navbar.php'; ?>
</header>

<div class="hub-workspace">
<div class="chat-page-main">
<div class="container">

    <?php if (!$is_verified_user): ?>
        <div class="alert-warn">
            <strong>Verification Pending:</strong> Your <?= $user_code === 1 ? 'PUP Certificate of Registration' : 'Keeper ID' ?> is awaiting administrator approval. Sending messages will unlock once your account is verified.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="chat-shell">
        <!-- LEFT SIDEBAR: CONVERSATION THREADS -->
        <aside class="thread-sidebar">
            <div class="sidebar-header">
                <span>Conversations (<?= count($threads) ?>)</span>
            </div>

            <div class="thread-list">
                <?php if (empty($threads)): ?>
                    <div style="padding: 24px 16px; text-align: center; color: #6b7280; font-size: 13.5px;">
                        No conversations yet.<br>
                        <?php if ($user_code === 1): ?>
                            Browse <a href="hives_hub.php" style="color:#d97706; font-weight:bold;">Hives Hub</a> to message a Keeper, or find a roommate in <a href="beestie.php" style="color:#d97706; font-weight:bold;">Beestie Finder</a>.
                        <?php else: ?>
                            Inquiries from verified PUP Seekers on your listings will appear here.
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <?php foreach ($threads as $t): ?>
                        <?php
                            $is_beestie     = empty($t['listing_id']);
                            $is_seeker_side = ((int)$t['seeker_id'] === $user_id);
                            $other_name     = $is_seeker_side
                                ? ($t['keeper_first_name'] . ' ' . $t['keeper_last_name'])
                                : ($t['seeker_first_name'] . ' ' . $t['seeker_last_name']);
                            $other_role     = $is_beestie ? 'Beestie' : ($is_seeker_side ? 'Keeper' : 'Seeker');

                            $is_active = ((int)$t['thread_id'] === $active_thread_id);
                            $stamp     = $t['last_message_at'] ? date('M j', strtotime($t['last_message_at'])) : date('M j', strtotime($t['created_at']));
                        ?>
                        <a href="chat.php?thread_id=<?= (int)$t['thread_id'] ?>" class="thread-item <?= $is_active ? 'active' : '' ?>">
                            <?php if ($is_beestie): ?>
                                <?php
                                    $other_avatar_key = $is_seeker_side ? ($t['keeper_avatar'] ?? 'bee_classic') : ($t['seeker_avatar'] ?? 'bee_classic');
                                    $av = getChatBeestieAvatar($other_avatar_key);
                                ?>
                                <div class="beestie-thumb" style="background:<?= htmlspecialchars($av['bg']) ?>; border:2px solid <?= htmlspecialchars($av['accent']) ?>;">
                                    <?= $av['emoji'] ?>
                                </div>
                            <?php else: ?>
                                <?php
                                    $signed_thumb = !empty($t['cover_photo']) ? getR2SignedUrl($t['cover_photo'], '+60 minutes') : null;
                                    $thumb_src    = !empty($signed_thumb) ? $signed_thumb : 'https://via.placeholder.com/96x96?text=Hive';
                                ?>
                                <img src="<?= htmlspecialchars($thumb_src) ?>" alt="Listing" class="thread-thumb">
                            <?php endif; ?>

                            <div class="thread-meta">
                                <div class="thread-top">
                                    <span class="thread-name"><?= htmlspecialchars($other_name) ?> <span style="font-weight:normal; font-size:11px; color:#6b7280;">(<?= $other_role ?>)</span></span>
                                    <span class="thread-time"><?= $stamp ?></span>
                                </div>
                                <?php if ($is_beestie): ?>
                                    <div class="thread-listing beestie-tag">🐝 Beestie Roommate Match</div>
                                <?php else: ?>
                                    <div class="thread-listing"><?= htmlspecialchars($t['listing_title']) ?></div>
                                <?php endif; ?>
                                <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
                                    <div class="thread-preview">
                                        <?= $t['last_message'] !== null ? htmlspecialchars($t['last_message']) : '<em>No messages yet — say hi!</em>' ?>
                                    </div>
                                    <?php if ((int)$t['unread_count'] > 0): ?>
                                        <span class="unread-pill"><?= (int)$t['unread_count'] ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </aside>

        <!-- RIGHT PANE: ACTIVE CHAT WINDOW -->
        <section class="chat-main">
            <?php if (!$active_thread): ?>
                <div class="empty-state">
                    <h3 style="margin:0 0 6px; color:#1f2937;">Select a Conversation</h3>
                    <p style="margin:0; font-size:14px; max-width:360px;">
                        Choose an existing thread on the left, explore rooms in Hives Hub, or connect with a roommate in Beestie Finder.
                    </p>
                    <a href="hives_hub.php" class="btn-hub">Browse Hives Hub</a>
                </div>
            <?php else: ?>
                <?php
                    $is_beestie_active = empty($active_thread['listing_id']);
                    $is_seeker_side    = ((int)$active_thread['seeker_id'] === $user_id);
                    $partner_name      = $is_seeker_side
                        ? ($active_thread['keeper_first_name'] . ' ' . $active_thread['keeper_last_name'])
                        : ($active_thread['seeker_first_name'] . ' ' . $active_thread['seeker_last_name']);
                    $partner_role      = $is_beestie_active ? 'Beestie • PUP Seeker' : ($is_seeker_side ? 'Keeper' : 'PUP Seeker');
                    $partner_verified  = $is_seeker_side ? (int)$active_thread['keeper_verified'] : (int)$active_thread['seeker_verified'];
                ?>
                <div class="chat-header">
                    <div class="chat-partner">
                        <?php if ($is_beestie_active): ?>
                            <?php
                                $partner_avatar_key = $is_seeker_side
                                    ? ($active_thread['keeper_avatar'] ?? 'bee_classic')
                                    : ($active_thread['seeker_avatar'] ?? 'bee_classic');
                                $pav = getChatBeestieAvatar($partner_avatar_key);
                            ?>
                            <div class="beestie-header-avatar" style="background:<?= htmlspecialchars($pav['bg']) ?>; border:2px solid <?= htmlspecialchars($pav['accent']) ?>;">
                                <?= $pav['emoji'] ?>
                            </div>
                            <div style="min-width:0;">
                                <div style="font-weight:bold; font-size:15px;">
                                    <?= htmlspecialchars($partner_name) ?>
                                    <span style="font-weight:normal; font-size:12px; color:#6b7280;">• <?= $partner_role ?></span>
                                    <?php if ($partner_verified): ?>
                                        <span class="badge-verified">✓ Verified</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:12.5px; color:#3730a3; font-weight:bold;">
                                    🐝 Beestie Roommate Match
                                </div>
                            </div>
                        <?php else: ?>
                            <?php
                                $signed_header = !empty($active_thread['cover_photo']) ? getR2SignedUrl($active_thread['cover_photo'], '+60 minutes') : null;
                                $header_img    = !empty($signed_header) ? $signed_header : 'https://via.placeholder.com/88x88?text=Hive';
                            ?>
                            <img src="<?= htmlspecialchars($header_img) ?>" alt="Listing">
                            <div style="min-width:0;">
                                <div style="font-weight:bold; font-size:15px;">
                                    <?= htmlspecialchars($partner_name) ?>
                                    <span style="font-weight:normal; font-size:12px; color:#6b7280;">• <?= $partner_role ?></span>
                                    <?php if ($partner_verified): ?>
                                        <span class="badge-verified">✓ Verified</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:12.5px; color:#4b5563; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;">
                                    Inquiry for: <strong><?= htmlspecialchars($active_thread['listing_title']) ?></strong> (₱<?= number_format((float)$active_thread['monthly_rent'], 2) ?>/mo)
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($is_beestie_active): ?>
                        <a href="beestie.php" class="btn-listing-link">Beestie Finder →</a>
                    <?php else: ?>
                        <a href="room_details.php?id=<?= (int)$active_thread['listing_id'] ?>" class="btn-listing-link">View Room →</a>
                    <?php endif; ?>
                </div>

                <div class="messages-feed" id="messagesFeed">
                    <!-- Community Guidelines & Anti-Profanity Reminder (Pinned at start of thread) -->
                    <div class="chat-safety-banner">
                        <strong>Hive Community Reminder:</strong> Please keep conversations respectful and courteous. Profanity, harassment, hate speech, and scam solicitations are strictly prohibited under Hive's <a href="terms.php#terms" target="_blank">Terms &amp; Conditions</a> and may result in account suspension. Avoid sharing sensitive personal IDs or sending advance payments without viewing the unit first.
                    </div>

                    <?php if (empty($active_messages)): ?>
                        <div id="noMessagesPlaceholder" class="new-thread-prompt">
                            <div style="font-weight:bold; color:#111827; margin-bottom:4px;">
                                This is the start of your conversation with <?= htmlspecialchars($partner_name) ?>
                            </div>
                            <?php if ($is_beestie_active): ?>
                                Say hello and introduce yourself! Discuss your preferred listings, monthly budget share, study habits, and room-hunting plans.
                            <?php else: ?>
                                Ask about <strong><?= htmlspecialchars($active_thread['listing_title']) ?></strong>—such as unit availability, ocular viewing schedules, utility details, or house rules.
                            <?php endif; ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($active_messages as $msg): ?>
                            <?php $is_mine = ((int)$msg['sender_id'] === $user_id); ?>
                            <div class="msg-row <?= $is_mine ? 'mine' : 'theirs' ?>" data-msg-id="<?= (int)$msg['message_id'] ?>">
                                <div class="msg-bubble"><?= htmlspecialchars($msg['message_text']) ?></div>
                                <div class="msg-stamp">
                                    <?= date('M j, g:i A', strtotime($msg['sent_at'])) ?>
                                    <?php if ($is_mine): ?>
                                        • <span class="read-status"><?= (int)$msg['is_read'] === 1 ? 'Seen' : 'Sent' ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <?php if ($is_verified_user): ?>
                    <form class="chat-composer" id="chatForm" method="POST" action="chat.php?thread_id=<?= (int)$active_thread['thread_id'] ?>">
                        <input type="hidden" name="action" value="send_message">
                        <input type="hidden" name="thread_id" value="<?= (int)$active_thread['thread_id'] ?>">
                        <textarea name="message_text" id="messageInput" rows="1" placeholder="Type a respectful message..." maxlength="2000" required></textarea>
                        <button type="submit" class="btn-send" id="sendBtn">Send</button>
                    </form>
                <?php else: ?>
                    <div style="padding:14px; background:#f3f4f6; border-top:1px solid #e5e7eb; text-align:center; font-size:13px; color:#4b5563;">
                        Messaging is locked until an administrator verifies your ID / PUP COR.
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</div>

<?php if ($active_thread): ?>
<script>
(function() {
    'use strict';

    var THREAD_ID = <?= (int)$active_thread['thread_id'] ?>;
    var feed      = document.getElementById('messagesFeed');
    var form      = document.getElementById('chatForm');
    var input     = document.getElementById('messageInput');
    var sendBtn   = document.getElementById('sendBtn');

    function scrollToBottom() {
        if (feed) {
            feed.scrollTop = feed.scrollHeight;
        }
    }
    scrollToBottom();

    function getLastMessageId() {
        var rows = feed.querySelectorAll('.msg-row[data-msg-id]');
        if (!rows.length) return 0;
        return parseInt(rows[rows.length - 1].getAttribute('data-msg-id'), 10) || 0;
    }

    function appendMessageRow(msg) {
        if (feed.querySelector('.msg-row[data-msg-id="' + msg.message_id + '"]')) {
            return;
        }
        var placeholder = document.getElementById('noMessagesPlaceholder');
        if (placeholder) placeholder.remove();

        var row = document.createElement('div');
        row.className = 'msg-row ' + (msg.is_mine ? 'mine' : 'theirs');
        row.setAttribute('data-msg-id', msg.message_id);

        var bubble = document.createElement('div');
        bubble.className = 'msg-bubble';
        bubble.textContent = msg.message_text;

        var stamp = document.createElement('div');
        stamp.className = 'msg-stamp';
        if (msg.is_mine) {
            stamp.innerHTML = msg.sent_at + ' • <span class="read-status">' + (msg.is_read ? 'Seen' : 'Sent') + '</span>';
        } else {
            stamp.textContent = msg.sent_at;
        }

        row.appendChild(bubble);
        row.appendChild(stamp);
        feed.appendChild(row);
        scrollToBottom();
    }

    if (form && input) {
        input.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                form.dispatchEvent(new Event('submit', { cancelable: true }));
            }
        });

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            var text = input.value.trim();
            if (!text || sendBtn.disabled) return;

            sendBtn.disabled = true;
            try {
                var body = new URLSearchParams();
                body.append('ajax', '1');
                body.append('action', 'send_message');
                body.append('thread_id', String(THREAD_ID));
                body.append('message_text', text);

                var res = await fetch('chat.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: body.toString()
                });
                var data = await res.json();

                if (res.ok && data.status === 'ok' && data.message) {
                    appendMessageRow(data.message);
                    input.value = '';
                } else {
                    alert(data.error || 'Failed to send message.');
                }
            } catch (err) {
                form.submit();
            } finally {
                sendBtn.disabled = false;
                input.focus();
            }
        });
    }

    setInterval(async function() {
        try {
            var afterId = getLastMessageId();
            var res = await fetch('chat.php?ajax=poll&thread_id=' + THREAD_ID + '&after_id=' + afterId);
            if (!res.ok) return;
            var data = await res.json();

            if (Array.isArray(data.messages) && data.messages.length > 0) {
                var hasIncoming = false;
                data.messages.forEach(function(m) {
                    if (!m.is_mine) hasIncoming = true;
                    appendMessageRow(m);
                });
                if (hasIncoming && typeof window.playHiveChatSound === 'function') {
                    window.playHiveChatSound();
                }
            }

            if (data.last_seen_id) {
                var myRows = feed.querySelectorAll('.msg-row.mine');
                myRows.forEach(function(r) {
                    var id = parseInt(r.getAttribute('data-msg-id'), 10) || 0;
                    if (id <= data.last_seen_id) {
                        var statusSpan = r.querySelector('.read-status');
                        if (statusSpan) statusSpan.textContent = 'Seen';
                    }
                });
            }
        } catch (e) {}
    }, 3000);
})();
</script>
<?php endif; ?>

</div>

<?php $buzzbot_docked = true; include 'chatbot_widget.php'; ?>
</div>
</div>
</body>
</html>