<?php
session_start();
require_once 'db_connect.php';
require_once 'beestie_access.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$viewer_id   = (int) $_SESSION['user_id'];
$viewer_code = (int) $_SESSION['user_code'];

// 1. Allow Seekers (1) OR Keepers with an active 'Sharer' listing (2)
if (!canAccessBeestie($conn, $viewer_id, $viewer_code)) {
    header("Location: hives_hub.php?beestie_locked=1");
    exit();
}

$act_stmt = $conn->prepare("UPDATE user SET last_active_at = NOW() WHERE user_id = ?");
$act_stmt->bind_param("i", $viewer_id);
$act_stmt->execute();
$act_stmt->close();

$message = (($_GET['setup'] ?? '') === 'done') ? "Welcome to Beestie Finder! Your public roommate profile is now live." : "";
$error   = "";

// Fetch current user info
$user_stmt = $conn->prepare("SELECT first_name, last_name, username, sex, is_id_verified, account_status FROM user WHERE user_id = ?");
$user_stmt->bind_param("i", $viewer_id);
$user_stmt->execute();
$current_user = $user_stmt->get_result()->fetch_assoc();
$user_stmt->close();

function getBeestieAvatars(): array {
    return [
        'bee_classic' => ['label' => 'Honey Bee',      'bg' => '#FEF3C7', 'accent' => '#D97706', 'emoji' => '🐝'],
        'iskolar'     => ['label' => 'PUP Iskolar',    'bg' => '#FEE2E2', 'accent' => '#991B1B', 'emoji' => '🎓'],
        'night_owl'   => ['label' => 'Night Owl',      'bg' => '#E0E7FF', 'accent' => '#3730A3', 'emoji' => '🦉'],
        'early_bird'  => ['label' => 'Early Bird',     'bg' => '#D1FAE5', 'accent' => '#065F46', 'emoji' => '🐥'],
        'coffee_fuel' => ['label' => 'Coffee Fueled',  'bg' => '#FFEDD5', 'accent' => '#9A3412', 'emoji' => '☕'],
        'bookworm'    => ['label' => 'Study Buddy',    'bg' => '#FCE7F3', 'accent' => '#9D174D', 'emoji' => '📚'],
        'chill_cat'   => ['label' => 'Chill Roomie',   'bg' => '#F3E8FF', 'accent' => '#6B21A8', 'emoji' => '🐱'],
        'sunflower'   => ['label' => 'Good Vibes',     'bg' => '#ECFCCB', 'accent' => '#3F6212', 'emoji' => '🌻'],
    ];
}

$preset_avatars   = getBeestieAvatars();
$allowed_pref_sex = ['Any', 'Male', 'Female', 'Non-binary/Other'];

// 2A. HANDLE PROFILE CREATE / UPDATE
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'save_profile') {
    $avatar_id     = trim($_POST['avatar_id'] ?? 'bee_classic');
    $budget_min    = (float) ($_POST['budget_min'] ?? 0);
    $budget_max    = (float) ($_POST['budget_max'] ?? 0);
    $preferred_sex = trim($_POST['preferred_sex'] ?? 'Any');
    $bio           = trim($_POST['bio'] ?? '');
    $is_active     = isset($_POST['is_active']) ? 1 : 0;

    if (!array_key_exists($avatar_id, $preset_avatars)) {
        $error = "Please select one of the available profile avatars.";
    } elseif ($budget_min < 500 || $budget_max < $budget_min) {
        $error = "Please enter a valid budget range (Max Budget must be greater than or equal to Min Budget, minimum ₱500).";
    } elseif (!in_array($preferred_sex, $allowed_pref_sex, true)) {
        $error = "Invalid preferred roommate sex selected.";
    } elseif (mb_strlen($bio) > 1000) {
        $error = "Bio must be 1,000 characters or fewer.";
    } else {
        $upsert_stmt = $conn->prepare("
            INSERT INTO roommate_profile (user_id, avatar_id, budget_min, budget_max, preferred_sex, bio, is_active)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                avatar_id     = VALUES(avatar_id),
                budget_min    = VALUES(budget_min),
                budget_max    = VALUES(budget_max),
                preferred_sex = VALUES(preferred_sex),
                bio           = VALUES(bio),
                is_active     = VALUES(is_active)
        ");
        $upsert_stmt->bind_param("isddssi", $viewer_id, $avatar_id, $budget_min, $budget_max, $preferred_sex, $bio, $is_active);
        if ($upsert_stmt->execute()) {
            $upsert_stmt->close();
            header("Location: beestie.php?setup=done");
            exit();
        } else {
            $error = "Failed to save your roommate profile.";
        }
        $upsert_stmt->close();
    }
}

// 2B. HANDLE "MESSAGE BEESTIE" (CREATE OR REUSE INTERNAL CHAT THREAD)
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST['action'] ?? '') === 'start_beestie_chat') {
    $target_user_id = (int) ($_POST['target_user_id'] ?? 0);

    if ($target_user_id <= 0 || $target_user_id === $viewer_id) {
        $error = "Invalid roommate recipient.";
    } else {
        // Verify target user is an active Seeker OR Sharer Keeper with an active roommate profile
        $t_stmt = $conn->prepare("
            SELECT u.user_id, u.user_code
            FROM user u
            JOIN roommate_profile rp ON u.user_id = rp.user_id
            WHERE u.user_id = ?
              AND u.account_status = 'Active'
              AND rp.is_active = 1
              AND (
                  u.user_code = 1
                  OR (
                      u.user_code = 2
                      AND EXISTS (
                          SELECT 1 FROM listing l
                          WHERE l.keeper_id = u.user_id
                            AND l.purpose = 'Sharer'
                            AND l.status = 'Available'
                      )
                  )
              )
            LIMIT 1
        ");
        $t_stmt->bind_param("i", $target_user_id);
        $t_stmt->execute();
        $valid_target = $t_stmt->get_result()->fetch_assoc();
        $t_stmt->close();

        if (!$valid_target) {
            $error = "This roommate profile is no longer available.";
        } else {
            // Find existing Beestie thread (listing_id IS NULL) in either participant order
            $find_t = $conn->prepare("
                SELECT thread_id FROM chat_thread
                WHERE listing_id IS NULL
                  AND (
                      (seeker_id = ? AND keeper_id = ?)
                      OR (seeker_id = ? AND keeper_id = ?)
                  )
                LIMIT 1
            ");
            $find_t->bind_param("iiii", $viewer_id, $target_user_id, $target_user_id, $viewer_id);
            $find_t->execute();
            $existing_thread = $find_t->get_result()->fetch_assoc();
            $find_t->close();

            if ($existing_thread) {
                $thread_id = (int) $existing_thread['thread_id'];
            } else {
                $ins_t = $conn->prepare("
                    INSERT INTO chat_thread (listing_id, seeker_id, keeper_id)
                    VALUES (NULL, ?, ?)
                ");
                $ins_t->bind_param("ii", $viewer_id, $target_user_id);
                $ins_t->execute();
                $thread_id = (int) $ins_t->insert_id;
                $ins_t->close();
            }

            header("Location: chat.php?thread_id=" . $thread_id);
            exit();
        }
    }
}

// 3. FETCH CURRENT USER'S ROOMMATE PROFILE
$my_prof_stmt = $conn->prepare("SELECT * FROM roommate_profile WHERE user_id = ? LIMIT 1");
$my_prof_stmt->bind_param("i", $viewer_id);
$my_prof_stmt->execute();
$my_profile = $my_prof_stmt->get_result()->fetch_assoc();
$my_prof_stmt->close();

$is_setup_mode = (!$my_profile || isset($_GET['edit_profile']));

// 4. QUERY DIRECTORY IF PROFILE IS SET UP
$matches = [];
$filter_min_budget = isset($_GET['min_budget']) && $_GET['min_budget'] !== '' ? (float) $_GET['min_budget'] : null;
$filter_max_budget = isset($_GET['max_budget']) && $_GET['max_budget'] !== '' ? (float) $_GET['max_budget'] : null;
$filter_sex        = isset($_GET['sex']) && in_array($_GET['sex'], ['Male', 'Female', 'Non-binary/Other'], true) ? $_GET['sex'] : null;
$filter_role       = isset($_GET['role']) && in_array($_GET['role'], ['seeker', 'sharer'], true) ? $_GET['role'] : null;
$only_verified     = isset($_GET['verified_only']) && $_GET['verified_only'] === '1';
$mutual_only       = isset($_GET['mutual_only']) && $_GET['mutual_only'] === '1';
$keyword           = trim($_GET['q'] ?? '');

if (!$is_setup_mode) {
    $sql = "
        SELECT
            rp.profile_id,
            rp.user_id,
            rp.avatar_id,
            rp.budget_min,
            rp.budget_max,
            rp.preferred_sex,
            rp.bio,
            u.user_code,
            u.first_name,
            u.last_name,
            u.username,
            u.sex AS user_sex,
            u.is_id_verified,
            (
                SELECT l.listing_id FROM listing l
                WHERE l.keeper_id = u.user_id
                  AND l.purpose = 'Sharer'
                  AND l.status = 'Available'
                ORDER BY l.listing_id DESC
                LIMIT 1
            ) AS sharer_listing_id
        FROM roommate_profile rp
        JOIN user u ON rp.user_id = u.user_id
        WHERE rp.is_active = 1
          AND u.account_status = 'Active'
          AND rp.user_id != ?
          AND (
              u.user_code = 1
              OR (
                  u.user_code = 2
                  AND EXISTS (
                      SELECT 1 FROM listing l2
                      WHERE l2.keeper_id = u.user_id
                        AND l2.purpose = 'Sharer'
                        AND l2.status = 'Available'
                  )
              )
          )
    ";

    $params = [$viewer_id];
    $types  = "i";

    if ($filter_role === 'seeker') {
        $sql .= " AND u.user_code = 1";
    } elseif ($filter_role === 'sharer') {
        $sql .= " AND u.user_code = 2";
    }
    if ($filter_min_budget !== null) {
        $sql .= " AND rp.budget_max >= ?";
        $params[] = $filter_min_budget;
        $types .= "d";
    }
    if ($filter_max_budget !== null) {
        $sql .= " AND rp.budget_min <= ?";
        $params[] = $filter_max_budget;
        $types .= "d";
    }
    if ($filter_sex !== null) {
        $sql .= " AND u.sex = ?";
        $params[] = $filter_sex;
        $types .= "s";
    }
    if ($only_verified) {
        $sql .= " AND u.is_id_verified = 1";
    }
    if ($mutual_only && $my_profile) {
        if ($my_profile['preferred_sex'] !== 'Any') {
            $sql .= " AND u.sex = ?";
            $params[] = $my_profile['preferred_sex'];
            $types .= "s";
        }
        $my_sex = $current_user['sex'] ?? '';
        if (in_array($my_sex, ['Male', 'Female', 'Non-binary/Other'], true)) {
            $sql .= " AND (rp.preferred_sex = 'Any' OR rp.preferred_sex = ?)";
            $params[] = $my_sex;
            $types .= "s";
        } else {
            $sql .= " AND rp.preferred_sex = 'Any'";
        }
    }
    if ($keyword !== '') {
        $sql .= " AND (rp.bio LIKE ? OR u.first_name LIKE ? OR u.username LIKE ?)";
        $like = '%' . $keyword . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $types .= "sss";
    }

    $sql .= " ORDER BY u.is_id_verified DESC, rp.profile_id DESC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $matches = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hive - Find a Beestie!</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #FFF6DE; color: #1f2937; }
        .hub-shell { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; padding: 0; gap: 0; }
        .hub-fixed-top { flex-shrink: 0; }
        .beestie-shell-layout { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .beestie-main-pane { flex: 1 1 0%; min-width: 0; min-height: 0; padding: 18px 48px 24px 24px; }
        .beestie-page-head { margin-bottom: 12px; }
        .beestie-page-head h1 { margin: 0; font-size: 26px; font-weight: 800; color: #1A141A; line-height: 1.2; }
        .beestie-page-head p { margin: 4px 0 0; font-size: 13.5px; color: #5A5248; }
        .container { max-width: 1120px; margin: 0 auto; }
        .setup-container { width: 100%; max-width: 1140px; margin: 0 auto; background: #FFFCF5; padding: 20px 24px; border-radius: 16px; border: 1px solid rgba(211, 175, 133, 0.55); box-shadow: 0 8px 24px rgba(66, 55, 56, 0.08); }
        .setup-grid { display: grid; grid-template-columns: 1fr 1.1fr; gap: 28px; align-items: stretch; margin-top: 14px; }
        .setup-left { background: rgba(255, 249, 232, 0.65); border: 1px solid rgba(211, 175, 133, 0.45); border-radius: 14px; padding: 16px; display: flex; flex-direction: column; justify-content: center; }
        .setup-right { display: flex; flex-direction: column; justify-content: space-between; gap: 10px; }
        .setup-actions { display: flex; justify-content: flex-end; align-items: center; gap: 10px; border-top: 1px solid rgba(211, 175, 133, 0.35); padding-top: 12px; margin-top: 4px; }
        .setup-pill-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            border-radius: 9999px; border: 1px solid #B8750D;
            background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
            color: #1A141A; font-weight: 700; font-size: 14px; padding: 10px 22px; cursor: pointer;
            box-shadow: 0 2px 10px rgba(229, 147, 18, 0.25);
        }
        .setup-pill-btn:hover { filter: brightness(1.05); }
        .setup-error-msg { color: #b91c1c; font-size: 12px; font-weight: 600; margin: 4px 0 0; display: none; }
        dialog.confirm-modal {
            margin: auto;
            width: min(460px, calc(100vw - 32px));
            border-radius: 16px;
            border: 1px solid rgba(211, 175, 133, 0.75);
            background: #FFFDF7;
            color: #1A141A;
            padding: 22px 24px;
            box-shadow: 0 20px 50px rgba(42, 26, 14, 0.28);
        }
        dialog.confirm-modal:modal { overscroll-behavior: contain; }
        dialog.confirm-modal::backdrop { background: rgba(0, 0, 0, 0.5); overflow: hidden; overscroll-behavior: contain; }
        .confirm-modal-head { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .confirm-modal-badge { width: 34px; height: 34px; border-radius: 9999px; background: #FFF3D0; color: #8E5915; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
        .confirm-modal-title { margin: 0; font-size: 20px; font-weight: 800; color: #2B1B0E; }
        .confirm-modal-sub { margin: 0 0 14px; font-size: 13.5px; color: #5A5248; line-height: 1.45; }
        .confirm-modal-preview { background: #FFF6DE; border: 1px solid rgba(211, 175, 133, 0.6); border-radius: 12px; padding: 14px; font-size: 13.5px; }
        .confirm-modal-row + .confirm-modal-row { border-top: 1px solid rgba(211, 175, 133, 0.45); margin-top: 10px; padding-top: 10px; }
        .confirm-modal-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #8E5915; }
        .confirm-modal-val { margin-top: 3px; color: #2B1B0E; word-break: break-word; white-space: pre-wrap; }
        .confirm-modal-actions { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 18px; }
        .confirm-btn-edit { border-radius: 9999px; border: 1px solid #D3AF85; background: #FFFDF7; color: #2B1B0E; font-weight: 700; font-size: 14px; padding: 9px 20px; cursor: pointer; }
        .confirm-btn-edit:hover { background: #FFF3D0; }
        .confirm-btn-submit { border-radius: 9999px; border: 1px solid #B8750D; background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312); color: #1A141A; font-weight: 700; font-size: 14px; padding: 9px 22px; cursor: pointer; }
        .confirm-btn-submit:hover { filter: brightness(1.05); }
        .confirm-btn-edit:disabled, .confirm-btn-submit:disabled { opacity: 0.65; cursor: not-allowed; }
        .layout { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .beestie-sidebar { width: 260px; flex-shrink: 0; background: #FFFCF5; border-right: 1px solid #d6cbbd; display: flex; flex-direction: column; min-height: 0; }
        .sidebar-header { position: sticky; top: 0; z-index: 10; flex-shrink: 0; border-bottom: 1px solid #d6cbbd; }
        .sidebar-title-block { background: #382314; padding: 16px 20px 14px; }
        .sidebar-title-block h1 { margin: 0; font-size: 22px; line-height: 1.2; color: #FFF9E8; }
        .sidebar-title-block p { margin: 4px 0 0; font-size: 12.5px; color: #EAD7B7; }
        .sidebar-filter-bar { background: #FFF3D0; border-top: 1px solid #B8750D; padding: 10px 20px; text-align: center; }
        .sidebar-filter-bar h3 { margin: 0; font-size: 16px; color: #70420F; }
        .sidebar-form { flex: 1; min-height: 0; display: flex; flex-direction: column; overflow: hidden; padding: 0; }
        .sidebar-fields { flex: 1; min-height: 0; padding: 8px 20px 16px; }
        .sidebar-actions { flex-shrink: 0; display: flex; gap: 8px; padding: 12px 20px; border-top: 1px solid #d6cbbd; background: #FFFCF5; }
        .beestie-results { flex: 1 1 0%; min-width: 0; min-height: 0; display: flex; flex-direction: column; padding: 20px 36px 28px 24px; }
        .beestie-pinned-top { flex-shrink: 0; }
        .beestie-grid-scroll { flex: 1; min-height: 0; }
        .card-box { background: #fff; padding: 18px; border-radius: 8px; border: 1px solid #e5e7eb; margin-bottom: 18px; }
        h2, h3 { margin-top: 0; color: #111827; }
        label { display: block; font-size: 13px; font-weight: bold; margin-top: 12px; margin-bottom: 5px; }
        input[type="text"], input[type="number"], select, textarea {
            width: 100%; padding: 9px; border: 1px solid #d1d5db; border-radius: 6px; box-sizing: border-box; font-size: 14px;
        }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        .btn { display: inline-block; padding: 10px 16px; background: #d97706; color: #fff; text-decoration: none; border: none; border-radius: 6px; font-weight: bold; font-size: 14px; cursor: pointer; text-align: center; }
        .btn:hover { background: #b45309; }
        .btn-dark { background: #111827; color: #fff; }
        .btn-dark:hover { background: #1f2937; }
        .btn-secondary { background: #6b7280; }
        .btn-outline { background: #fff; color: #1f2937; border: 1px solid #d1d5db; }
        .btn-outline:hover { background: #f3f4f6; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .alert-warn { background: #fef3c7; color: #92400e; padding: 12px; border-radius: 6px; margin-bottom: 16px; font-size: 13px; }

        .avatar-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-top: 8px; }
        .avatar-option { cursor: pointer; text-align: center; }
        .avatar-option input[type="radio"] { display: none; }
        .avatar-tile {
            border: 2px solid #e5e7eb; border-radius: 10px; padding: 12px 6px;
            transition: transform 0.12s ease, border-color 0.12s ease, box-shadow 0.12s ease;
            background: #fff;
        }
        .avatar-option:hover .avatar-tile { transform: translateY(-2px); border-color: #fbbf24; }
        .avatar-option input[type="radio"]:checked + .avatar-tile {
            border-color: #d97706; box-shadow: 0 0 0 3px rgba(217, 119, 6, 0.2); background: #fffbeb;
        }
        .avatar-circle {
            width: 56px; height: 56px; border-radius: 50%; margin: 0 auto 6px;
            display: flex; align-items: center; justify-content: center; font-size: 28px;
        }
        .avatar-label { font-size: 12px; font-weight: bold; color: #374151; }

        .beestie-profile-band {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            align-items: center;
            gap: 16px;
            background-color: #FFF0CF;
            border-bottom: 1px solid rgba(58, 37, 16, 0.12);
            padding: 16px 44px 16px 24px;
            overflow: hidden;
        }
        .beestie-profile-plate-shadow { filter: drop-shadow(0 6px 18px rgba(142, 89, 21, 0.14)); }
        .beestie-profile-plate-frame {
            padding: 1.5px;
            background: linear-gradient(135deg, #F4B315, #E59312, #B8750D);
            clip-path: polygon(18px 0, calc(100% - 18px) 0, 100% 18px, 100% calc(100% - 18px), calc(100% - 18px) 100%, 18px 100%, 0 calc(100% - 18px), 0 18px);
        }
        .beestie-profile-strip {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 24px;
            background-color: #FFFFFF;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='97' viewBox='0 0 56 97'%3E%3Cpath fill='none' stroke='%23E5A93C' stroke-opacity='0.18' stroke-width='1.2' d='M28 0 L56 16.17 L56 48.5 L28 64.67 L0 48.5 L0 16.17 Z M28 64.67 L28 97'/%3E%3C/svg%3E");
            background-repeat: repeat;
            background-size: 56px 97px;
            padding: 14px 30px;
            clip-path: polygon(15.9px 0, calc(100% - 15.9px) 0, 100% 15.9px, 100% calc(100% - 15.9px), calc(100% - 15.9px) 100%, 15.9px 100%, 0 calc(100% - 15.9px), 0 15.9px);
        }
        .beestie-edit-pill { border-radius: 9999px; border: 1px solid rgba(211, 175, 133, 0.85); background: #FFFCF5; color: #423738; padding: 10px 18px; font-size: 13.5px; font-weight: 700; text-decoration: none; white-space: nowrap; justify-self: end; box-shadow: 0 2px 6px rgba(58, 37, 16, 0.06); }
        .beestie-edit-pill:hover { border-color: #E59312; background: #FFF3D0; color: #8E5915; }
        .match-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(235px, 1fr)); gap: 14px; }
        .match-card { background: #FFFCF5; border: 1px solid #d6cbbd; border-radius: 14px; padding: 12px; display: flex; flex-direction: column; justify-content: space-between; box-shadow: 0 2px 8px rgba(31, 41, 55, 0.05); transition: border-color 0.18s ease, box-shadow 0.18s ease; }
        .match-card:hover { border-color: #E59312; box-shadow: 0 8px 20px rgba(142, 89, 21, 0.12); }
        .match-card .btn { padding: 8px 12px; font-size: 13px; border-radius: 10px; }
        .badge { display: inline-block; font-size: 11px; padding: 3px 8px; border-radius: 999px; font-weight: bold; background: #fef3c7; color: #92400e; }
        .badge-verified { background: #d1fae5; color: #065f46; }
        .badge-sex { background: #e0e7ff; color: #3730a3; }
        .badge-sharer { background: #ffedd5; color: #9a3412; }
        .budget-tag { font-size: 15px; font-weight: bold; color: #d97706; margin: 8px 0 3px; }
        .bio-text { font-size: 12.5px; color: #4b5563; line-height: 1.45; background: #FFF9E8; border: 1px solid rgba(211, 175, 133, 0.35); padding: 8px 10px; border-radius: 8px; margin: 6px 0 10px; white-space: pre-line; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
        .card-actions { display: flex; flex-direction: column; gap: 8px; }
        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .hub-shell { height: 100vh; height: 100dvh; overflow: hidden; }
            .beestie-shell-layout { overflow: hidden; }
            .beestie-main-pane.is-setup { display: flex; flex-direction: column; justify-content: center; height: 100%; overflow: hidden; padding-top: 12px; padding-bottom: 14px; }
            .beestie-main-pane.is-hub { display: flex; align-items: stretch; height: 100%; overflow: hidden; padding: 0; }
            .beestie-main-pane.is-hub .layout { height: 100%; overflow: hidden; }
            .beestie-sidebar { height: 100%; }
            .sidebar-fields { overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable; }
            .beestie-results { height: 100%; overflow: hidden; padding: 0; }
            .beestie-pinned-top { flex-shrink: 0; padding: 0; background: transparent; }
            .beestie-sub-bar { padding: 12px 44px 4px 20px; }
            .beestie-grid-scroll { flex: 1; min-height: 0; overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable; padding: 14px 44px 24px 20px; }
        }
        @media (max-width: 1023px) {
            .beestie-main-pane { padding: 16px; }
            .setup-grid { grid-template-columns: 1fr; gap: 18px; }
            .layout { flex-direction: column; }
            .beestie-sidebar { width: 100%; border-right: none; border-bottom: 1px solid #d6cbbd; }
            .beestie-results { padding: 16px 0; }
            .beestie-profile-band { grid-template-columns: 1fr; justify-items: start; gap: 12px; padding: 14px 16px; border-radius: 14px; border: 1px solid rgba(58, 37, 16, 0.12); }
            .beestie-band-spacer { display: none; }
            .beestie-sub-bar { padding: 10px 0 4px; }
            .beestie-edit-pill { justify-self: start; }
        }
    </style>
</head>
<body>

<div class="hub-shell">
<header class="hub-fixed-top">
<?php include 'navbar.php'; ?>
</header>

<div class="beestie-shell-layout">
<div class="beestie-main-pane <?= $is_setup_mode ? 'is-setup' : 'is-hub' ?>">

<?php if ($is_setup_mode): ?>
    <div style="width:100%; max-width:1140px; margin:0 auto;">
        <div class="beestie-page-head">
            <h1>Find a Beestie!</h1>
            <p>Discover roommates who match your preferences.</p>
        </div>

        <div class="setup-container">
            <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid rgba(211,175,133,0.45); padding-bottom:10px; margin-bottom:4px;">
                <div>
                    <h2 style="margin:0; font-size:20px;">
                        <?= $my_profile ? 'Edit Your Public Beestie Profile' : 'Set Up Your Public Beestie Profile' ?>
                    </h2>
                    <p style="font-size:13px; color:#5A5248; margin:3px 0 0;">
                        <?= $viewer_code === 2
                            ? 'As a Sharer Keeper, set up your roommate profile so Seekers and fellow roommates can match with you for your shared unit.'
                            : 'Choose an avatar and set your budget & roommate preferences so others can match with you.' ?>
                    </p>
                </div>
                <?php if ($my_profile): ?>
                    <a href="beestie.php" style="font-size:13px; color:#8E5915; font-weight:bold; text-decoration:none; white-space:nowrap;">← Back to Hub</a>
                <?php endif; ?>
            </div>

            <?php if ($error): ?>
                <div class="alert-error" style="margin-top:10px; margin-bottom:0;"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="beestie.php<?= $my_profile ? '?edit_profile=1' : '' ?>" id="beestieSetupForm" novalidate class="setup-grid">
                <input type="hidden" name="action" value="save_profile">

                <div class="setup-left">
                    <label style="margin-top:0; font-size:14px;">Choose Your Beestie Avatar *</label>
                    <p style="margin:0 0 10px; font-size:12px; color:#5A5248;">Pick one of 8 Hive personas to represent your roommate card.</p>
                    <?php $selected_avatar = $_POST['avatar_id'] ?? ($my_profile['avatar_id'] ?? 'bee_classic'); ?>
                    <div class="avatar-grid">
                        <?php foreach ($preset_avatars as $key => $av): ?>
                            <label class="avatar-option" style="margin:0; font-weight:normal;">
                                <input type="radio" name="avatar_id" value="<?= htmlspecialchars($key) ?>" data-label="<?= htmlspecialchars($av['label']) ?>" <?= ($selected_avatar === $key) ? 'checked' : '' ?>>
                                <div class="avatar-tile" style="padding:10px 6px;">
                                    <div class="avatar-circle" style="width:48px; height:48px; font-size:24px; background: <?= htmlspecialchars($av['bg']) ?>; border: 2px solid <?= htmlspecialchars($av['accent']) ?>;">
                                        <?= $av['emoji'] ?>
                                    </div>
                                    <div class="avatar-label"><?= htmlspecialchars($av['label']) ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <p id="beestieAvatarError" class="setup-error-msg" role="alert">Please choose a Beestie avatar.</p>
                </div>

                <div class="setup-right">
                    <div>
                        <div class="grid-2">
                            <div>
                                <label for="beestieMinInput" style="margin-top:0;">Target Rent Share Min (₱ / mo) *</label>
                                <input type="number" id="beestieMinInput" name="budget_min" min="500" step="100" required
                                       value="<?= htmlspecialchars($_POST['budget_min'] ?? ($my_profile['budget_min'] ?? '2500')) ?>">
                                <p id="beestieMinError" class="setup-error-msg" role="alert"></p>
                            </div>
                            <div>
                                <label for="beestieMaxInput" style="margin-top:0;">Target Rent Share Max (₱ / mo) *</label>
                                <input type="number" id="beestieMaxInput" name="budget_max" min="500" step="100" required
                                       value="<?= htmlspecialchars($_POST['budget_max'] ?? ($my_profile['budget_max'] ?? '4500')) ?>">
                                <p id="beestieMaxError" class="setup-error-msg" role="alert"></p>
                            </div>
                        </div>

                        <label for="beestieSexSelect">Preferred Roommate Sex *</label>
                        <?php $cur_pref = $_POST['preferred_sex'] ?? ($my_profile['preferred_sex'] ?? 'Any'); ?>
                        <select id="beestieSexSelect" name="preferred_sex" required>
                            <option value="Any" <?= $cur_pref === 'Any' ? 'selected' : '' ?>>Any (Open to All)</option>
                            <option value="Female" <?= $cur_pref === 'Female' ? 'selected' : '' ?>>Female Only</option>
                            <option value="Male" <?= $cur_pref === 'Male' ? 'selected' : '' ?>>Male Only</option>
                            <option value="Non-binary/Other" <?= $cur_pref === 'Non-binary/Other' ? 'selected' : '' ?>>Non-binary/Other Only</option>
                        </select>

                        <label for="beestieBioInput">About Me (Description) <span style="font-weight:normal; color:#6b7280;">(Optional)</span></label>
                        <textarea id="beestieBioInput" name="bio" rows="3" maxlength="1000" style="resize:none;" placeholder="Introduce yourself! Mention your college/year, condo or street location, study habits, sleep schedule, and house rules..."><?= htmlspecialchars($_POST['bio'] ?? ($my_profile['bio'] ?? '')) ?></textarea>

                        <label style="font-weight:normal; display:flex; align-items:center; gap:8px; margin-top:10px; margin-bottom:0;">
                            <input type="checkbox" id="beestiePublicCheck" name="is_active" value="1" <?= ($_SERVER['REQUEST_METHOD'] === 'POST' ? isset($_POST['is_active']) : (!$my_profile || (int)$my_profile['is_active'] === 1)) ? 'checked' : '' ?>>
                            List my profile publicly in the Active Beesties Hub
                        </label>
                    </div>

                    <div class="setup-actions">
                        <button type="submit" class="setup-pill-btn">
                            <?= $my_profile ? 'Save Profile & Return to Hub' : 'Complete Setup & Enter Beestie Hub →' ?>
                        </button>
                    </div>
                </div>
            </form>

            <dialog id="beestieConfirmDialog" class="confirm-modal" closedby="any" aria-labelledby="beestieConfirmTitle">
                <div class="confirm-modal-head">
                    <span class="confirm-modal-badge" aria-hidden="true">&#128029;</span>
                    <h1 id="beestieConfirmTitle" class="confirm-modal-title">Confirm Your Public Beestie Profile</h1>
                </div>
                <p class="confirm-modal-sub">Please review your roommate profile summary before entering the Active Beesties Hub.</p>
                <div class="confirm-modal-preview">
                    <div class="confirm-modal-row">
                        <div class="confirm-modal-label">Avatar</div>
                        <div class="confirm-modal-val"><strong id="confirmBeestieAvatar"></strong></div>
                    </div>
                    <div class="confirm-modal-row">
                        <div class="confirm-modal-label">Target Rent Share Range</div>
                        <div class="confirm-modal-val" id="confirmBeestieRange"></div>
                    </div>
                    <div class="confirm-modal-row">
                        <div class="confirm-modal-label">Preferred Roommate Sex</div>
                        <div class="confirm-modal-val" id="confirmBeestieSex"></div>
                    </div>
                    <div class="confirm-modal-row">
                        <div class="confirm-modal-label">About Me</div>
                        <div class="confirm-modal-val" id="confirmBeestieBio"></div>
                    </div>
                    <div class="confirm-modal-row">
                        <div class="confirm-modal-label">Public Listing Status</div>
                        <div class="confirm-modal-val" id="confirmBeestieStatus"></div>
                    </div>
                </div>
                <div class="confirm-modal-actions">
                    <button type="button" id="beestieEditBtn" class="confirm-btn-edit" autofocus>Edit</button>
                    <button type="button" id="beestieConfirmBtn" class="confirm-btn-submit">Confirm &amp; Enter Hub</button>
                </div>
            </dialog>
        </div>
    </div>

<?php else: ?>
    <div class="layout">
        <aside class="beestie-sidebar">
            <div class="sidebar-header">
                <div class="sidebar-title-block">
                    <h1>Find a Beestie!</h1>
                    <p>Discover roommates who match your preferences.</p>
                </div>
                <div class="sidebar-filter-bar">
                    <h3>Filter Beesties</h3>
                </div>
            </div>

            <form method="GET" action="beestie.php" class="sidebar-form">
                <div class="sidebar-fields">
                <label style="margin-top:8px;">Keyword (Condo, College, Habits)</label>
                <input type="text" name="q" placeholder="e.g., El Pueblo, night owl, CCIS" value="<?= htmlspecialchars($keyword) ?>">

                <label>Beestie Status</label>
                <select name="role">
                    <option value="">All (Seekers &amp; Sharers)</option>
                    <option value="sharer" <?= $filter_role === 'sharer' ? 'selected' : '' ?>>Has Sharer Room Already</option>
                    <option value="seeker" <?= $filter_role === 'seeker' ? 'selected' : '' ?>>Looking for a Room Together</option>
                </select>

                <label>Budget Range (₱)</label>
                <div class="grid-2">
                    <input type="number" name="min_budget" placeholder="Min" value="<?= htmlspecialchars($_GET['min_budget'] ?? '') ?>">
                    <input type="number" name="max_budget" placeholder="Max" value="<?= htmlspecialchars($_GET['max_budget'] ?? '') ?>">
                </div>

                <label>Roommate Sex</label>
                <select name="sex">
                    <option value="">Any</option>
                    <option value="Female" <?= $filter_sex === 'Female' ? 'selected' : '' ?>>Female</option>
                    <option value="Male" <?= $filter_sex === 'Male' ? 'selected' : '' ?>>Male</option>
                    <option value="Non-binary/Other" <?= $filter_sex === 'Non-binary/Other' ? 'selected' : '' ?>>Non-binary/Other</option>
                </select>

                <label style="font-weight:normal; display:flex; align-items:center; gap:6px; margin-top:10px;">
                    <input type="checkbox" name="verified_only" value="1" <?= $only_verified ? 'checked' : '' ?>>
                    ID / COR Verified Only
                </label>

                <label style="font-weight:normal; display:flex; align-items:center; gap:6px; margin-top:6px;">
                    <input type="checkbox" name="mutual_only" value="1" <?= $mutual_only ? 'checked' : '' ?>>
                    Mutual Sex Preference Match Only
                </label>

                </div>

                <div class="sidebar-actions">
                    <button type="submit" class="btn" style="flex:1;">Filter</button>
                    <a href="beestie.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </aside>

        <main class="beestie-results">
            <div class="beestie-pinned-top">
            <?php $my_av = $preset_avatars[$my_profile['avatar_id']] ?? $preset_avatars['bee_classic']; ?>
            <div class="beestie-profile-band">
                <div aria-hidden="true" class="beestie-band-spacer"></div>
                <div class="beestie-profile-plate-shadow">
                    <div class="beestie-profile-plate-frame">
                        <div class="beestie-profile-strip">
                            <div class="avatar-circle" style="margin:0; width:100px; height:100px; font-size:44px; flex-shrink:0; background:<?= htmlspecialchars($my_av['bg']) ?>; border:2px solid #E5A93C; box-shadow:0 2px 10px rgba(229,169,60,0.18);">
                                <?= $my_av['emoji'] ?>
                            </div>
                            <div>
                                <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                    <strong style="font-size:23px; color:#1A141A; line-height:1.15;"><?= htmlspecialchars($current_user['first_name'] . ' ' . mb_substr($current_user['last_name'], 0, 1) . '.') ?></strong>
                                    <span class="badge" style="border:1px solid rgba(211,175,133,0.55); font-size:12px;">You</span>
                                    <?php if ($viewer_code === 2): ?>
                                        <span class="badge badge-sharer">🏠 Sharer Keeper</span>
                                    <?php endif; ?>
                                </div>
                                <div style="font-size:16.5px; font-weight:800; color:#C46F00; margin-top:4px;">
                                    ₱<?= number_format((float)$my_profile['budget_min'], 0) ?> – ₱<?= number_format((float)$my_profile['budget_max'], 0) ?> <span style="font-weight:500; color:#5A5248; font-size:13.5px;">/ mo share</span>
                                </div>
                                <div style="font-size:15px; color:#5A5248; margin-top:2px;">
                                    Prefers: <strong><?= htmlspecialchars($my_profile['preferred_sex']) ?></strong> roommate
                                </div>
                                <div style="margin-top:6px;">
                                    <span class="badge <?= (int)$my_profile['is_active'] === 1 ? 'badge-verified' : '' ?>">
                                        <?= (int)$my_profile['is_active'] === 1 ? 'Public' : 'Hidden' ?>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <a href="beestie.php?edit_profile=1" class="beestie-edit-pill">✎ Edit My Beestie Profile</a>
            </div>

            <div class="beestie-sub-bar">
                <?php if ($message): ?>
                    <div class="alert-success" style="margin-bottom:10px;"><?= htmlspecialchars($message) ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert-error" style="margin-bottom:10px;"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if ((int)$my_profile['is_active'] !== 1): ?>
                    <div class="alert-warn" style="margin-bottom:10px;">
                        <strong>Your profile is currently hidden:</strong> Other users cannot see your card right now. <a href="beestie.php?edit_profile=1">Edit your profile</a> and check "List my profile publicly" to appear in the directory.
                    </div>
                <?php endif; ?>

                <p style="margin:0; font-size:13.5px; font-weight:600; color:#423738;">
                    Showing <strong><?= count($matches) ?></strong> active roommate(s)
                </p>
            </div>
            </div>

            <div class="beestie-grid-scroll">

                <?php if (empty($matches)): ?>
                    <div class="card-box" style="text-align:center; padding:32px;">
                        <p style="color:#4b5563; margin:0;">No active Beestie profiles matched your filters. Try widening your budget or resetting filters.</p>
                    </div>
                <?php else: ?>
                    <div class="match-grid">
                        <?php foreach ($matches as $m): ?>
                            <?php $av = $preset_avatars[$m['avatar_id']] ?? $preset_avatars['bee_classic']; ?>
                            <div class="match-card">
                                <div>
                                    <div style="display:flex; align-items:center; gap:12px;">
                                        <div class="avatar-circle" style="margin:0; width:48px; height:48px; font-size:24px; flex-shrink:0; background:<?= htmlspecialchars($av['bg']) ?>; border:2px solid <?= htmlspecialchars($av['accent']) ?>;">
                                            <?= $av['emoji'] ?>
                                        </div>
                                        <div style="flex:1; min-width:0;">
                                            <div style="display:flex; justify-content:space-between; align-items:center; gap:4px; flex-wrap:wrap;">
                                                <strong style="font-size:16px;">
                                                    <?= htmlspecialchars($m['first_name'] . ' ' . mb_substr($m['last_name'], 0, 1) . '.') ?>
                                                </strong>
                                                <div>
                                                    <?php if ((int)$m['user_code'] === 2): ?>
                                                        <span class="badge badge-sharer">🏠 Has Sharer Room</span>
                                                    <?php endif; ?>
                                                    <?php if (!empty($m['user_sex'])): ?>
                                                        <span class="badge badge-sex"><?= htmlspecialchars($m['user_sex']) ?></span>
                                                    <?php endif; ?>
                                                    <?php if ((int)$m['is_id_verified'] === 1): ?>
                                                        <span class="badge badge-verified">Verified</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                            <div style="font-size:12px; color:#6b7280;">@<?= htmlspecialchars($m['username']) ?></div>
                                        </div>
                                    </div>

                                    <div class="budget-tag">
                                        ₱<?= number_format((float)$m['budget_min'], 0) ?> – ₱<?= number_format((float)$m['budget_max'], 0) ?>
                                        <span style="font-size:12px; font-weight:normal; color:#6b7280;">/ mo share</span>
                                    </div>

                                    <div style="font-size:12px; color:#374151;">
                                        Prefers: <strong><?= htmlspecialchars($m['preferred_sex']) ?></strong> roommate
                                    </div>

                                    <div class="bio-text">
                                        <?= $m['bio'] !== '' ? htmlspecialchars($m['bio']) : 'No bio provided yet.' ?>
                                    </div>
                                </div>

                                <div class="card-actions">
                                    <form method="POST" action="beestie.php" style="margin:0;">
                                        <input type="hidden" name="action" value="start_beestie_chat">
                                        <input type="hidden" name="target_user_id" value="<?= (int)$m['user_id'] ?>">
                                        <button type="submit" class="btn btn-dark" style="width:100%;">
                                            Message Beestie
                                        </button>
                                    </form>

                                    <?php if ((int)$m['user_code'] === 2 && !empty($m['sharer_listing_id'])): ?>
                                        <a href="room_details.php?id=<?= (int)$m['sharer_listing_id'] ?>"
                                           class="btn btn-outline" style="width:100%; box-sizing:border-box;">
                                            View Their Sharer Room
                                        </a>
                                    <?php else: ?>
                                        <a href="hives_hub.php?purpose=Sharer&min_price=<?= (int)$m['budget_min'] ?>&max_price=<?= (int)$m['budget_max'] ?>"
                                           class="btn btn-outline" style="width:100%; box-sizing:border-box;">
                                            Browse Sharer Rooms in Budget
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
<?php endif; ?>
</div>

<?php $buzzbot_docked = true; include 'chatbot_widget.php'; ?>
</div>
</div>

<?php if ($is_setup_mode): ?>
<script>
(function() {
    var form = document.getElementById('beestieSetupForm');
    var dialog = document.getElementById('beestieConfirmDialog');
    var minInput = document.getElementById('beestieMinInput');
    var maxInput = document.getElementById('beestieMaxInput');
    var sexSelect = document.getElementById('beestieSexSelect');
    var bioInput = document.getElementById('beestieBioInput');
    var publicCheck = document.getElementById('beestiePublicCheck');
    var minError = document.getElementById('beestieMinError');
    var maxError = document.getElementById('beestieMaxError');
    var avatarError = document.getElementById('beestieAvatarError');
    var editBtn = document.getElementById('beestieEditBtn');
    var confirmBtn = document.getElementById('beestieConfirmBtn');
    if (!form || !dialog || !minInput || !maxInput) return;

    var isSubmitting = false;
    var pressedOutside = false;

    function isOutside(e) {
        var r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
    }

    function clearErr(el) { if (el) { el.style.display = 'none'; el.textContent = ''; } }
    function showErr(el, msg) { if (el) { el.textContent = msg; el.style.display = 'block'; } }

    minInput.addEventListener('input', function() { clearErr(minError); clearErr(maxError); });
    maxInput.addEventListener('input', function() { clearErr(maxError); });

    form.addEventListener('submit', function(e) {
        if (isSubmitting) return;
        e.preventDefault();

        clearErr(avatarError);
        clearErr(minError);
        clearErr(maxError);

        var avatarRadio = form.querySelector('input[name="avatar_id"]:checked');
        var minVal = parseFloat(minInput.value);
        var maxVal = parseFloat(maxInput.value);
        var valid = true;

        if (!avatarRadio) {
            showErr(avatarError, 'Please choose a Beestie avatar.');
            valid = false;
        }
        if (isNaN(minVal) || minVal < 500) {
            showErr(minError, 'Minimum rent share must be at least ₱500.');
            valid = false;
        }
        if (isNaN(maxVal) || maxVal < 500) {
            showErr(maxError, 'Maximum rent share must be at least ₱500.');
            valid = false;
        } else if (!isNaN(minVal) && maxVal < minVal) {
            showErr(maxError, 'Maximum cannot be lower than the minimum.');
            valid = false;
        }
        if (!valid) return;

        var avatarText = avatarRadio.getAttribute('data-label') || avatarRadio.value;
        var sexText = sexSelect && sexSelect.options[sexSelect.selectedIndex]
            ? sexSelect.options[sexSelect.selectedIndex].text
            : '';
        var bioText = bioInput ? bioInput.value.trim() : '';
        var isPublic = publicCheck ? publicCheck.checked : false;

        document.getElementById('confirmBeestieAvatar').textContent = avatarText;
        document.getElementById('confirmBeestieRange').textContent =
            '₱' + Math.round(minVal).toLocaleString() + ' – ₱' + Math.round(maxVal).toLocaleString() + ' / mo';
        document.getElementById('confirmBeestieSex').textContent = sexText;
        document.getElementById('confirmBeestieBio').textContent = bioText || 'None provided';
        document.getElementById('confirmBeestieStatus').textContent =
            isPublic ? 'Public (Visible in Active Beesties Hub)' : 'Hidden (Not listed publicly)';

        dialog.showModal();
    });

    if (editBtn) editBtn.addEventListener('click', function() { if (!isSubmitting) dialog.close(); });
    dialog.addEventListener('cancel', function(e) { if (isSubmitting) e.preventDefault(); });

    if (!('closedBy' in HTMLDialogElement.prototype)) {
        dialog.addEventListener('pointerdown', function(e) { if (!isSubmitting) pressedOutside = isOutside(e); });
        dialog.addEventListener('pointerup', function(e) {
            if (!isSubmitting && pressedOutside && isOutside(e)) dialog.close();
            pressedOutside = false;
        });
    }

    if (confirmBtn) {
        confirmBtn.addEventListener('click', function() {
            if (isSubmitting) return;
            isSubmitting = true;
            confirmBtn.disabled = true;
            confirmBtn.textContent = 'Saving...';
            if (editBtn) editBtn.disabled = true;
            dialog.setAttribute('closedby', 'none');
            form.submit();
        });
    }
})();
</script>
<?php endif; ?>
</body>
</html>