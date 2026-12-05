<?php
session_start();
require_once 'db_connect.php';
require_once 'r2_storage.php';
require_once 'beestie_access.php';

// Enforce login (Guests are restricted to Hives Hub preview)
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id    = (int) $_SESSION['user_id'];
$user_code  = (int) $_SESSION['user_code'];
$listing_id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

$act_stmt = $conn->prepare("UPDATE user SET last_active_at = NOW() WHERE user_id = ?");
$act_stmt->bind_param("i", $user_id);
$act_stmt->execute();
$act_stmt->close();

// Fetch live verification status
$v_stmt = $conn->prepare("SELECT is_id_verified FROM user WHERE user_id = ?");
$v_stmt->bind_param("i", $user_id);
$v_stmt->execute();
$v_row = $v_stmt->get_result()->fetch_assoc();
$v_stmt->close();
$is_verified_user = ($v_row && (int)$v_row['is_id_verified'] === 1);

$message = "";
$error   = "";

// 1. FETCH LISTING DETAILS (Joined with Property, Housing Type, and Keeper)
$stmt = $conn->prepare("
    SELECT 
        l.*,
        p.name AS property_name,
        p.address AS property_address,
        ht.housing_name,
        u.user_id AS keeper_id,
        u.first_name AS keeper_first_name,
        u.last_name AS keeper_last_name,
        u.contact_no AS keeper_contact,
        u.is_id_verified,
        u.account_status AS keeper_status
    FROM listing l
    JOIN property p ON l.property_id = p.property_id
    JOIN housing_type ht ON p.type_id = ht.type_id
    JOIN user u ON l.keeper_id = u.user_id
    WHERE l.listing_id = ?
");
$stmt->bind_param("i", $listing_id);
$stmt->execute();
$listing = $stmt->get_result()->fetch_assoc();
$stmt->close();

// Redirect if listing doesn't exist or was taken down (unless viewed by Admin or the Keeper who owns it)
if (!$listing || ($listing['status'] === 'Taken Down' && $user_code !== 3 && (int)$listing['keeper_id'] !== $user_id)) {
    header("Location: hives_hub.php");
    exit();
}

// 2. HANDLE POST ACTIONS (Review, Report, or Start Chat Inquiry)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['action'])) {
    $action = $_POST['action'];

    if (!$is_verified_user) {
        $error = "Your PUP Certificate of Registration is still pending verification. You can browse listings, but reviewing, reporting, and messaging are locked until verified.";
    }
    // A. Start Chat Inquiry (Redirects to chat.php)
    elseif ($action === 'inquire') {
        $keeper_id = (int) $listing['keeper_id'];
        if ($keeper_id === $user_id) {
            $error = "You cannot send an inquiry to your own listing.";
        } else {
            $stmt = $conn->prepare("INSERT IGNORE INTO chat_thread (listing_id, seeker_id, keeper_id) VALUES (?, ?, ?)");
            $stmt->bind_param("iii", $listing_id, $user_id, $keeper_id);
            $stmt->execute();
            $stmt->close();

            $stmt2 = $conn->prepare("SELECT thread_id FROM chat_thread WHERE listing_id = ? AND seeker_id = ? AND keeper_id = ?");
            $stmt2->bind_param("iii", $listing_id, $user_id, $keeper_id);
            $stmt2->execute();
            $thread = $stmt2->get_result()->fetch_assoc();
            $stmt2->close();

            if ($thread) {
                header("Location: chat.php?thread_id=" . $thread['thread_id']);
                exit();
            }
        }
    }
    // B. Submit a Review with Proof of Tenancy
    elseif ($action === 'submit_review') {
        $rating        = (int) ($_POST['rating'] ?? 0);
        $tenant_status = $_POST['tenant_status'] ?? 'Current';
        $comment       = trim($_POST['comment'] ?? '');

        if ((int)$listing['keeper_id'] === $user_id) {
            $error = "Keepers cannot review their own listing.";
        } elseif ($rating < 1 || $rating > 5) {
            $error = "Please select a rating between 1 and 5 stars.";
        } elseif (!in_array($tenant_status, ['Current', 'Past'], true)) {
            $error = "Invalid tenant status selected.";
        } elseif (!isset($_FILES['proof_photo']) || $_FILES['proof_photo']['error'] !== UPLOAD_ERR_OK) {
            $error = "Please upload a valid photo proving your tenancy.";
        } else {
            $allowed_ext   = ['jpg', 'jpeg', 'png', 'webp', 'pdf'];
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'];
            $file_ext      = strtolower(pathinfo($_FILES['proof_photo']['name'], PATHINFO_EXTENSION));

            $finfo     = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['proof_photo']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($file_ext, $allowed_ext, true) || !in_array($mime_type, $allowed_mimes, true)) {
                $error = "Invalid file type. Only valid JPG, PNG, WEBP, or PDF files are allowed.";
            } elseif ($_FILES['proof_photo']['size'] > 5 * 1024 * 1024) {
                $error = "Proof file must be under 5MB.";
            } else {
                // Upload tenancy proof to Cloudflare R2 under 'review_proofs/'
                $r2_proof_key = uploadToR2($_FILES['proof_photo']['tmp_name'], 'review_proofs', $file_ext, $mime_type);

                if ($r2_proof_key !== false) {
                    $stmt = $conn->prepare("
                        INSERT INTO review (listing_id, reviewer_id, rating, comment, proof_document_url, tenant_status, is_verified_tenant, verification_status)
                        VALUES (?, ?, ?, ?, ?, ?, 0, 'Pending')
                    ");
                    $stmt->bind_param("iiisss", $listing_id, $user_id, $rating, $comment, $r2_proof_key, $tenant_status);

                    if ($stmt->execute()) {
                        $message = "Review submitted! It will appear once an administrator verifies your proof of tenancy.";
                    } else {
                        deleteFromR2($r2_proof_key);
                        $error = "Database error while saving your review.";
                    }
                    $stmt->close();
                } else {
                    $error = "Failed to upload proof file to cloud storage. Please try again.";
                }
            }
        }
    }
    // C. Submit a Fraud / Issue Report
    elseif ($action === 'submit_report') {
        $reason_category = trim($_POST['reason'] ?? '');
        $extra_details   = trim($_POST['details'] ?? '');

        if ((int)$listing['keeper_id'] === $user_id) {
            $error = "You cannot report your own listing.";
        } elseif (empty($reason_category)) {
            $error = "Please select a reason for reporting this listing.";
        } else {
            $full_reason = ($extra_details !== '')
                ? "{$reason_category}: {$extra_details}"
                : $reason_category;

            $stmt = $conn->prepare("
                INSERT INTO report (listing_id, reporter_id, reason, status)
                VALUES (?, ?, ?, 'Pending')
            ");
            $stmt->bind_param("iis", $listing_id, $user_id, $full_reason);
            if ($stmt->execute()) {
                $message = "Report submitted. Our administrators will review this listing shortly.";
            } else {
                $error = "Failed to submit report.";
            }
            $stmt->close();
        }
    }
}

// 3. FETCH PHOTOS, INCLUSIONS, HOUSE RULES & REVIEWS
$stmt = $conn->prepare("SELECT image_url, is_primary FROM listing_photo WHERE listing_id = ? ORDER BY is_primary DESC, photo_id ASC");
$stmt->bind_param("i", $listing_id);
$stmt->execute();
$photos = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT i.inclusion_name 
    FROM listing_inclusion li 
    JOIN inclusion i ON li.inclusion_id = i.inclusion_id 
    WHERE li.listing_id = ? 
    ORDER BY i.inclusion_name ASC
");
$stmt->bind_param("i", $listing_id);
$stmt->execute();
$inclusions = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT hr.rule_name 
    FROM listing_rule lr 
    JOIN house_rule hr ON lr.rule_id = hr.rule_id 
    WHERE lr.listing_id = ? AND lr.rule_value = 'Allowed'
    ORDER BY hr.rule_name ASC
");
$stmt->bind_param("i", $listing_id);
$stmt->execute();
$rules = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$stmt = $conn->prepare("
    SELECT r.*, u.first_name, u.last_name, u.username
    FROM review r
    JOIN user u ON r.reviewer_id = u.user_id
    WHERE r.listing_id = ? AND r.verification_status != 'Pending'
    ORDER BY r.is_verified_tenant DESC, r.review_id DESC
");
$stmt->bind_param("i", $listing_id);
$stmt->execute();
$reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

$avg_rating = 0;
if (!empty($reviews)) {
    $sum = array_sum(array_column($reviews, 'rating'));
    $avg_rating = $sum / count($reviews);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hive - <?= htmlspecialchars($listing['title']) ?></title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #FFF6DE; color: #1f2937; }
        .hub-shell { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; padding: 0; gap: 0; }
        .hub-fixed-top { flex-shrink: 0; }
        .layout { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .details-scroll { flex: 1 1 0%; min-width: 0; min-height: 0; }
        .dorm-subheader {
            position: sticky;
            top: var(--topbar-h, 81px);
            z-index: 30;
            width: 100%;
            background: #FFF6DE;
            border-bottom: 1px solid rgba(58, 37, 16, 0.15);
            box-shadow: 0 2px 10px rgba(58, 37, 16, 0.06);
            padding: 12px 26px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 14px;
        }
        .dorm-subheader-divider {
            width: 1px;
            height: 20px;
            background: rgba(58, 37, 16, 0.2);
            flex-shrink: 0;
        }
        .dorm-subheader-title {
            margin: 0;
            font-size: 22px;
            font-weight: 800;
            color: #2B1B0E;
            letter-spacing: -0.01em;
            line-height: 1.2;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 9999px;
            border: 1px solid rgba(184, 117, 13, 0.55);
            background: #FFFDF7;
            color: #2B1B0E;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            white-space: nowrap;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(58, 37, 16, 0.08);
            transition: transform 0.18s ease, background-color 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease;
        }
        .back-btn:hover {
            transform: translateY(-1px);
            border-color: #B8750D;
            background: #FFF0A6;
            box-shadow: 0 4px 12px rgba(229, 147, 18, 0.22);
        }
        .back-btn:active {
            transform: translateY(0);
        }
        .container { width: 100%; max-width: none; margin: 0; padding: 14px 26px 20px; }
        .grid { display: grid; grid-template-columns: 0.85fr 1.4fr 0.9fr; gap: 20px; align-items: start; width: 100%; }
        .left-col, .center-col, .right-col { display: flex; flex-direction: column; gap: 14px; min-width: 0; width: 100%; }
        .left-col, .right-col { position: static; }
        .box { width: 100%; background: #FFFCF5; padding: 15px; border-radius: 14px; border: 1px solid rgba(211, 175, 133, 0.65); box-shadow: 0 6px 20px rgba(66, 55, 56, 0.06); margin: 0; }
        .carousel { position: relative; overflow: hidden; border-radius: 12px; border: 1px solid rgba(211, 175, 133, 0.55); background: #FFF3D0; height: 196px; margin-bottom: 14px; }
        .carousel-track { display: flex; height: 100%; transition: transform 0.3s ease; }
        .carousel-slide { width: 100%; height: 100%; flex-shrink: 0; }
        .carousel-slide img { width: 100%; height: 100%; object-fit: cover; display: block; background: #e5e7eb; }
        .carousel-counter { position: absolute; top: 10px; right: 10px; z-index: 5; background: rgba(42, 26, 14, 0.78); color: #FFF9E8; font-size: 12px; font-weight: 700; padding: 4px 10px; border-radius: 999px; pointer-events: none; }
        .carousel-btn { position: absolute; top: 50%; transform: translateY(-50%); z-index: 5; width: 34px; height: 34px; border-radius: 50%; border: none; background: rgba(42, 26, 14, 0.72); color: #FFF9E8; font-size: 20px; line-height: 1; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; transition: background-color 0.18s ease, color 0.18s ease; }
        .carousel-btn:hover { background: #E59312; color: #1A141A; }
        .carousel-prev { left: 10px; }
        .carousel-next { right: 10px; }
        .carousel-dots { position: absolute; bottom: 10px; left: 50%; transform: translateX(-50%); z-index: 5; display: flex; align-items: center; gap: 6px; background: rgba(42, 26, 14, 0.55); padding: 5px 10px; border-radius: 999px; }
        .carousel-dot { width: 8px; height: 8px; border-radius: 999px; border: none; padding: 0; background: rgba(255, 249, 232, 0.7); cursor: pointer; transition: width 0.2s ease, background-color 0.2s ease; }
        .carousel-dot.active { width: 20px; background: #F4B315; }
        .badge { display: inline-block; padding: 4px 10px; border-radius: 12px; font-size: 12px; font-weight: bold; margin-right: 4px; margin-bottom: 4px; }
        .bg-amber { background: #fef3c7; color: #92400e; }
        .bg-green { background: #d1fae5; color: #065f46; }
        .bg-blue { background: #e0e7ff; color: #3730a3; }
        .bg-gray { background: #f3f4f6; color: #3730a3; }
        .price { font-size: 26px; font-weight: bold; color: #C46F00; margin: 0 0 6px; }
        .specs-table { width: 100%; border-collapse: collapse; margin: 12px 0; font-size: 14px; }
        .specs-table td { padding: 8px 4px; border-bottom: 1px solid rgba(211, 175, 133, 0.35); }
        .tag { display: inline-block; background: #fff; border: 1px solid rgba(211, 175, 133, 0.55); padding: 5px 11px; border-radius: 999px; font-size: 13px; margin: 3px; }
        .btn { display: block; width: 100%; padding: 11px; background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312); color: #1A141A; border: 1px solid #B8750D; border-radius: 10px; font-weight: bold; cursor: pointer; text-align: center; text-decoration: none; box-sizing: border-box; font-size: 14px; }
        .btn:hover { filter: brightness(1.04); }
        .btn-danger { background: #ef4444; border-color: #b91c1c; color: #fff; margin-top: 10px; }
        .btn-secondary { background: #4b5563; border-color: #374151; color: #fff; }
        .btn-locked { background: #9ca3af; border-color: #6b7280; color: #fff; cursor: not-allowed; opacity: 0.85; }
        .locked-notice { background: #f3f4f6; border: 1px dashed #d1d5db; color: #4b5563; padding: 12px; border-radius: 6px; font-size: 13px; line-height: 1.5; }
        input, select, textarea { width: 100%; padding: 8px; margin-top: 4px; margin-bottom: 10px; box-sizing: border-box; border: 1px solid #d1d5db; border-radius: 6px; font-family: inherit; }
        .review-item { border-bottom: 1px solid #e5e7eb; padding: 12px 0; }
        .review-item:last-child { border-bottom: none; }
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 12px; border-radius: 6px; margin-bottom: 16px; }
        .alert-warn { background: #fef3c7; color: #92400e; border: 1px solid #fde68a; padding: 12px; border-radius: 6px; margin-bottom: 16px; font-size: 14px; }
        .report-error-msg { color: #b91c1c; font-size: 12px; font-weight: 600; margin: -4px 0 8px; display: none; }
        dialog.report-modal {
            margin: auto;
            width: min(440px, calc(100vw - 32px));
            border-radius: 16px;
            border: 1px solid rgba(211, 175, 133, 0.75);
            background: #FFFDF7;
            color: #1A141A;
            padding: 22px 24px;
            box-shadow: 0 20px 50px rgba(42, 26, 14, 0.28);
        }
        dialog.report-modal:modal {
            overscroll-behavior: contain;
        }
        dialog.report-modal::backdrop {
            background: rgba(0, 0, 0, 0.5);
            overflow: hidden;
            overscroll-behavior: contain;
        }
        .report-modal-head { display: flex; align-items: center; gap: 10px; margin-bottom: 8px; }
        .report-modal-badge { width: 34px; height: 34px; border-radius: 9999px; background: #fee2e2; color: #b91c1c; display: inline-flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
        .report-modal-title { margin: 0; font-size: 20px; font-weight: 800; color: #2B1B0E; }
        .report-modal-sub { margin: 0 0 14px; font-size: 13.5px; color: #5A5248; line-height: 1.45; }
        .report-modal-preview { background: #FFF6DE; border: 1px solid rgba(211, 175, 133, 0.6); border-radius: 12px; padding: 14px; font-size: 13.5px; }
        .report-modal-row + .report-modal-row { border-top: 1px solid rgba(211, 175, 133, 0.45); margin-top: 10px; padding-top: 10px; }
        .report-modal-label { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #8E5915; }
        .report-modal-val { margin-top: 3px; color: #2B1B0E; word-break: break-word; white-space: pre-wrap; }
        .report-modal-actions { display: flex; justify-content: flex-end; align-items: center; gap: 10px; margin-top: 18px; }
        .report-btn-edit { border-radius: 9999px; border: 1px solid #D3AF85; background: #FFFDF7; color: #2B1B0E; font-weight: 700; font-size: 14px; padding: 9px 20px; cursor: pointer; }
        .report-btn-edit:hover { background: #FFF3D0; }
        .report-btn-submit { border-radius: 9999px; border: none; background: #dc2626; color: #fff; font-weight: 700; font-size: 14px; padding: 9px 22px; cursor: pointer; }
        .report-btn-submit:hover { background: #b91c1c; }
        .report-btn-edit:disabled, .report-btn-submit:disabled { opacity: 0.65; cursor: not-allowed; }
        .confirm-modal-badge-amber { background: #FFF3D0; color: #8E5915; }
        .confirm-btn-amber { border-radius: 9999px; border: 1px solid #B8750D; background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312); color: #1A141A; font-weight: 700; font-size: 14px; padding: 9px 22px; cursor: pointer; }
        .confirm-btn-amber:hover { filter: brightness(1.05); }
        .confirm-btn-amber:disabled { opacity: 0.65; cursor: not-allowed; }
        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .hub-shell { height: 100vh; height: 100dvh; overflow: hidden; }
            .layout { overflow: hidden; }
            .details-scroll { display: flex; flex-direction: column; height: 100%; overflow: hidden; }
            .dorm-subheader { position: static; flex-shrink: 0; }
            .container { flex: 1; min-height: 0; overflow: hidden; padding: 14px 48px 16px 26px; }
            .grid { height: 100%; min-height: 0; }
            .center-col { height: 100%; min-height: 0; overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable; padding-right: 4px; padding-bottom: 12px; }
        }
        @media (max-width: 1023px) {
            body .topbar { position: sticky; top: 0; z-index: 40; }
            .dorm-subheader { padding: 10px 16px; gap: 10px; }
            .dorm-subheader-title { font-size: 19px; }
            .container { padding: 16px; }
            .grid { grid-template-columns: 1fr; }
            .left-col, .right-col { position: static; max-height: none; overflow-y: visible; }
        }
    </style>
</head>
<body>

<div class="hub-shell">
<header class="hub-fixed-top">
<?php include 'navbar.php'; ?>
</header>

<div class="layout">
<main class="details-scroll">
<div class="dorm-subheader">
    <a href="hives_hub.php" class="back-btn">&larr; Back to Hives Hub</a>
    <span class="dorm-subheader-divider" aria-hidden="true"></span>
    <h2 class="dorm-subheader-title">Dorm Details</h2>
</div>

<div class="container">

    <?php if (!$is_verified_user && $user_code !== 3): ?>
        <div class="alert-warn">
            <strong>Verification Pending:</strong> Your <?= $user_code === 1 ? 'PUP Certificate of Registration' : 'Keeper ID' ?> is awaiting administrator approval. You can browse all rooms freely, while <strong>messaging Keepers, submitting reviews, and reporting listings</strong> will unlock once verified.
        </div>
    <?php endif; ?>

    <?php if ($message): ?><div class="alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="grid">
        <!-- SECTION 1 (FAR LEFT, STICKY): COMPACT MAIN LISTING CARD -->
        <aside class="left-col">
            <div class="box">
                <?php $photo_count = count($photos); ?>
                <div class="carousel" id="roomCarousel" data-count="<?= $photo_count ?>">
                    <div class="carousel-track" id="roomCarouselTrack">
                        <?php if ($photo_count > 0): ?>
                            <?php foreach ($photos as $idx => $photo): ?>
                                <?php
                                    $signed_photo_url = getR2SignedUrl($photo['image_url'], '+60 minutes');
                                    $img_src = !empty($signed_photo_url) ? $signed_photo_url : 'https://via.placeholder.com/800x350?text=Image+Unavailable';
                                ?>
                                <div class="carousel-slide">
                                    <img src="<?= htmlspecialchars($img_src) ?>" alt="Photo <?= $idx + 1 ?> of <?= $photo_count ?> for <?= htmlspecialchars($listing['title']) ?>">
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="carousel-slide">
                                <img src="https://via.placeholder.com/800x350?text=No+Photos+Uploaded+Yet" alt="No Photo">
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($photo_count > 1): ?>
                        <span class="carousel-counter" id="roomCarouselCounter">1 / <?= $photo_count ?></span>
                        <button type="button" class="carousel-btn carousel-prev" id="roomCarouselPrev" aria-label="Previous photo">&lsaquo;</button>
                        <button type="button" class="carousel-btn carousel-next" id="roomCarouselNext" aria-label="Next photo">&rsaquo;</button>
                        <div class="carousel-dots" id="roomCarouselDots">
                            <?php for ($i = 0; $i < $photo_count; $i++): ?>
                                <button type="button" class="carousel-dot <?= $i === 0 ? 'active' : '' ?>" data-slide="<?= $i ?>" aria-label="Photo <?= $i + 1 ?>"></button>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div>
                    <span class="badge bg-amber"><?= htmlspecialchars($listing['purpose']) ?></span>
                    <span class="badge bg-blue"><?= htmlspecialchars($listing['housing_name']) ?></span>
                    <span class="badge <?= $listing['status'] === 'Available' ? 'bg-green' : 'bg-gray' ?>"><?= htmlspecialchars($listing['status']) ?></span>
                    <?php if ($listing['is_id_verified']): ?>
                        <span class="badge bg-green">Verified Keeper</span>
                    <?php endif; ?>
                </div>

                <h1 style="margin: 10px 0 4px; font-size: 22px;"><?= htmlspecialchars($listing['title']) ?></h1>
                <p style="margin: 0; color: #4b5563; font-size: 13.5px; line-height: 1.45;">
                    <strong><?= htmlspecialchars($listing['property_name']) ?></strong> — <?= htmlspecialchars($listing['property_address']) ?>
                </p>
            </div>
        </aside>

        <!-- SECTION 2 (CENTER): ABOUT THIS HIVE & TENANT REVIEWS -->
        <div class="center-col">
            <div class="box">
                <h3 style="margin-top:0;">About this Hive</h3>
                <p style="line-height: 1.6; white-space: pre-line;"><?= htmlspecialchars($listing['description'] ?? 'No description provided.') ?></p>

                <h4>Unit & Payment Details</h4>
                <table class="specs-table">
                    <tr>
                        <td><strong>Monthly Rent</strong></td>
                        <td>₱<?= number_format($listing['monthly_rent'], 2) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Association Dues</strong></td>
                        <td><?= $listing['assoc_dues'] > 0 ? '₱' . number_format($listing['assoc_dues'], 2) . ' / mo' : 'Included / None' ?></td>
                    </tr>
                    <tr>
                        <td><strong>Payment Terms</strong></td>
                        <td><?= (int)$listing['advance_months'] ?> Month(s) Advance, <?= (int)$listing['deposit_months'] ?> Month(s) Deposit</td>
                    </tr>
                    <tr>
                        <td><strong>Furnishing</strong></td>
                        <td><?= htmlspecialchars($listing['furnish']) ?></td>
                    </tr>
                    <tr>
                        <td><strong>Target Capacity / Tenants</strong></td>
                        <td><?= (int)$listing['no_tenant'] ?> pax</td>
                    </tr>
                    <tr>
                        <td><strong>Utilities Included in Rent</strong></td>
                        <td>
                            Water: <strong><?= $listing['water_included'] ? 'Yes' : 'No' ?></strong> |
                            Electricity: <strong><?= $listing['electricity_included'] ? 'Yes' : 'No' ?></strong> |
                            Wi-Fi: <strong><?= $listing['wifi_included'] ? 'Yes' : 'No' ?></strong>
                        </td>
                    </tr>
                </table>

                <h4>Inclusions & Amenities</h4>
                <?php if (!empty($inclusions)): ?>
                    <?php foreach ($inclusions as $inc): ?>
                        <span class="tag">✓ <?= htmlspecialchars($inc['inclusion_name']) ?></span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color:#6b7280; font-size:14px;">No specific inclusions listed.</p>
                <?php endif; ?>

                <h4>House Rules</h4>
                <?php if (!empty($rules)): ?>
                    <?php foreach ($rules as $rule): ?>
                        <span class="tag">✓ <?= htmlspecialchars($rule['rule_name']) ?></span>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color:#6b7280; font-size:14px;">No specific house rules listed.</p>
                <?php endif; ?>
            </div>

            <!-- REVIEWS SECTION -->
            <div class="box">
                <h3 style="margin-top:0;">
                    Tenant Reviews
                    <span style="font-size:14px; font-weight:normal; color:#6b7280;">
                        (<?= count($reviews) > 0 ? number_format($avg_rating, 1) . " ★ from " . count($reviews) . " review(s)" : "No reviews yet" ?>)
                    </span>
                </h3>

                <!-- Add Review Form (Hidden for the listing's own Keeper; Locked if unverified) -->
                <?php if ((int)$listing['keeper_id'] !== $user_id): ?>
                    <?php if ($is_verified_user): ?>
                        <form method="POST" enctype="multipart/form-data" id="reviewListingForm" novalidate style="background:#f9fafb; padding:14px; border-radius:6px; border:1px solid #e5e7eb; margin-bottom:18px;">
                            <input type="hidden" name="action" value="submit_review">
                            <strong>Leave a Review</strong>
                            <div style="display:grid; grid-template-columns: 1fr 1fr; gap:10px; margin-top:8px;">
                                <div>
                                    <label style="font-size:13px;" for="reviewRatingSelect">Rating</label>
                                    <select name="rating" id="reviewRatingSelect" required>
                                        <option value="5">5 ★ - Excellent</option>
                                        <option value="4">4 ★ - Good</option>
                                        <option value="3">3 ★ - Average</option>
                                        <option value="2">2 ★ - Poor</option>
                                        <option value="1">1 ★ - Terrible</option>
                                    </select>
                                </div>
                                <div>
                                    <label style="font-size:13px;" for="reviewResidencySelect">Your Residency Status</label>
                                    <select name="tenant_status" id="reviewResidencySelect" required>
                                        <option value="Current">Current Tenant</option>
                                        <option value="Past">Past Tenant</option>
                                    </select>
                                </div>
                            </div>

                            <label style="font-size:13px;" for="reviewProofInput">Proof of Tenancy (Required: Photo of Receipt, Lease, or Utility Bill)</label>
                            <input type="file" name="proof_photo" id="reviewProofInput" accept=".jpg,.jpeg,.png,.webp,.pdf" required>
                            <p id="reviewProofError" class="report-error-msg" role="alert">Please upload a valid proof of tenancy file.</p>

                            <label style="font-size:13px;" for="reviewCommentInput">Comment</label>
                            <textarea name="comment" id="reviewCommentInput" rows="3" placeholder="Share your experience with the unit, landlord, or neighborhood..." required></textarea>
                            <p id="reviewCommentError" class="report-error-msg" role="alert">Please enter a short comment about your stay.</p>
                            <button type="submit" class="btn" style="width:auto; padding:8px 16px;">Submit Review for Verification</button>
                        </form>

                        <dialog id="reviewConfirmDialog" class="report-modal" closedby="any" aria-labelledby="reviewConfirmTitle">
                            <div class="report-modal-head">
                                <span class="report-modal-badge confirm-modal-badge-amber" aria-hidden="true">&#9733;</span>
                                <h1 id="reviewConfirmTitle" class="report-modal-title">Confirm Review Submission</h1>
                            </div>
                            <p class="report-modal-sub">Please review your tenant review and proof of tenancy below before submitting for verification.</p>
                            <div class="report-modal-preview">
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Listing Name</div>
                                    <div class="report-modal-val"><strong><?= htmlspecialchars($listing['title']) ?></strong></div>
                                </div>
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Rating</div>
                                    <div class="report-modal-val" id="confirmReviewRating"></div>
                                </div>
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Residency Status</div>
                                    <div class="report-modal-val" id="confirmReviewResidency"></div>
                                </div>
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Proof of Tenancy</div>
                                    <div class="report-modal-val" id="confirmReviewProof"></div>
                                </div>
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Comment</div>
                                    <div class="report-modal-val" id="confirmReviewComment"></div>
                                </div>
                            </div>
                            <div class="report-modal-actions">
                                <button type="button" id="reviewEditBtn" class="report-btn-edit" autofocus>Edit</button>
                                <button type="button" id="reviewConfirmSubmitBtn" class="confirm-btn-amber">Submit</button>
                            </div>
                        </dialog>
                    <?php else: ?>
                        <div class="locked-notice" style="margin-bottom:18px;">
                            <strong>Leave a Review (Locked)</strong><br>
                            Submitting tenant reviews will unlock once an administrator verifies your PUP Certificate of Registration.
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <!-- Reviews List -->
                <?php if (empty($reviews)): ?>
                    <p style="color:#6b7280; font-size:14px;">Be the first to review this listing!</p>
                <?php else: ?>
                    <?php foreach ($reviews as $rev): ?>
                        <div class="review-item">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <div>
                                    <strong><?= htmlspecialchars($rev['first_name'] . ' ' . $rev['last_name']) ?></strong>
                                    <span class="badge <?= $rev['is_verified_tenant'] ? 'bg-green' : 'bg-gray' ?>">
                                        <?= $rev['is_verified_tenant'] ? '✓ Verified Review' : 'Unverified Review' ?>
                                    </span>
                                    <span class="badge bg-blue"><?= htmlspecialchars($rev['tenant_status']) ?> Tenant</span>
                                </div>
                                <strong style="color:#d97706;"><?= str_repeat('★', (int)$rev['rating']) . str_repeat('☆', 5 - (int)$rev['rating']) ?></strong>
                            </div>
                            <p style="margin:8px 0 0; font-size:14px; line-height:1.5;"><?= htmlspecialchars($rev['comment']) ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- SECTION 3 (FAR RIGHT, STICKY): PRICE & INQUIRE, REPORT -->
        <aside class="right-col">
            <div class="box">
                <div class="price">₱<?= number_format($listing['monthly_rent'], 2) ?> <span style="font-size:13px; color:#6b7280; font-weight:normal;">/ month</span></div>
                <?php if ((float)$listing['assoc_dues'] > 0): ?>
                    <p style="margin: 0 0 10px; font-size: 12.5px; color: #5a5248;">
                        + ₱<?= number_format($listing['assoc_dues'], 2) ?> association dues
                    </p>
                <?php endif; ?>

                <hr style="border:none; border-top:1px solid #e5e7eb; margin:14px 0;">

                <h4 style="margin:0 0 6px;">Posted by Keeper</h4>
                <p style="margin:0 0 6px;">
                    <strong><?= htmlspecialchars($listing['keeper_first_name'] . ' ' . $listing['keeper_last_name']) ?></strong>
                </p>
                <?php if ($listing['is_id_verified']): ?>
                    <span class="badge bg-green">✓ ID Verified Keeper</span>
                <?php else: ?>
                    <span class="badge bg-amber">ID Verification Pending</span>
                <?php endif; ?>
                <p style="font-size:13px; color:#4b5563; margin-top:8px;">
                    Contact: <?= htmlspecialchars($listing['keeper_contact']) ?>
                </p>

                <?php if ((int)$listing['keeper_id'] !== $user_id): ?>
                    <?php if ($is_verified_user): ?>
                        <form method="POST" style="margin-top:14px;">
                            <input type="hidden" name="action" value="inquire">
                            <button type="submit" class="btn">Inquire / Message Keeper</button>
                        </form>
                    <?php else: ?>
                        <button type="button" class="btn btn-locked" style="margin-top:14px;" disabled>
                            Messaging Locked Until Verified
                        </button>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="my_listings.php" class="btn btn-secondary" style="margin-top:14px;">Manage My Listing</a>
                <?php endif; ?>
            </div>

            <!-- REPORT FRAUDULENT LISTING BOX -->
            <?php if ((int)$listing['keeper_id'] !== $user_id): ?>
                <div class="box">
                    <h4 style="margin-top:0; color:#991b1b;">Report this Listing</h4>
                    <?php if ($is_verified_user): ?>
                        <p style="font-size:12px; color:#6b7280;">Suspect a scam, fake photos, or misleading rent terms? Let our team know.</p>
                        <form method="POST" id="reportListingForm" novalidate>
                            <input type="hidden" name="action" value="submit_report">
                            <label style="font-size:13px;" for="reportReasonSelect">Reason</label>
                            <select name="reason" id="reportReasonSelect" required>
                                <option value="">Select a reason...</option>
                                <option value="Suspected Scam / Fake Listing">Suspected Scam / Fake Listing</option>
                                <option value="Misleading Rent or Fees">Misleading Rent or Fees</option>
                                <option value="Unit Already Occupied">Unit Already Occupied</option>
                                <option value="Inappropriate Content">Inappropriate Content</option>
                            </select>
                            <p id="reportReasonError" class="report-error-msg" role="alert">Please select a reason for reporting this listing.</p>
                            <label style="font-size:13px;" for="reportDetailsInput">Additional Details (optional)</label>
                            <textarea name="details" id="reportDetailsInput" rows="2" placeholder="Provide extra context..."></textarea>
                            <button type="submit" class="btn btn-danger">Submit Report</button>
                        </form>

                        <dialog id="reportConfirmDialog" class="report-modal" closedby="any" aria-labelledby="reportConfirmTitle">
                            <div class="report-modal-head">
                                <span class="report-modal-badge" aria-hidden="true">&#9873;</span>
                                <h1 id="reportConfirmTitle" class="report-modal-title">Confirm Listing Report</h1>
                            </div>
                            <p class="report-modal-sub">Please review your report details below before submitting to the HIVE team.</p>
                            <div class="report-modal-preview">
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Listing Name</div>
                                    <div class="report-modal-val"><strong><?= htmlspecialchars($listing['title']) ?></strong></div>
                                </div>
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Selected Reason</div>
                                    <div class="report-modal-val" id="confirmReasonText"></div>
                                </div>
                                <div class="report-modal-row">
                                    <div class="report-modal-label">Additional Details</div>
                                    <div class="report-modal-val" id="confirmDetailsText"></div>
                                </div>
                            </div>
                            <div class="report-modal-actions">
                                <button type="button" id="reportEditBtn" class="report-btn-edit" autofocus>Edit</button>
                                <button type="button" id="reportConfirmSubmitBtn" class="report-btn-submit">Submit</button>
                            </div>
                        </dialog>
                    <?php else: ?>
                        <div class="locked-notice">
                            <strong>Reporting Locked</strong><br>
                            Reporting listings is available once your PUP COR / ID is verified by an administrator.
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </aside>
    </div>
</div>
</main>

<?php $buzzbot_docked = true; include 'chatbot_widget.php'; ?>
</div>
</div>
<script>
(function() {
    var topbar = document.querySelector('.topbar');
    function syncTopbarHeight() {
        if (!topbar) return;
        document.documentElement.style.setProperty('--topbar-h', topbar.offsetHeight + 'px');
    }
    syncTopbarHeight();
    window.addEventListener('resize', syncTopbarHeight);
    if (topbar && typeof ResizeObserver !== 'undefined') {
        new ResizeObserver(syncTopbarHeight).observe(topbar);
    }

    var carousel = document.getElementById('roomCarousel');
    var track = document.getElementById('roomCarouselTrack');
    if (!carousel || !track) return;
    var total = parseInt(carousel.getAttribute('data-count') || '0', 10);
    if (total <= 1) return;

    var index = 0;
    var counter = document.getElementById('roomCarouselCounter');
    var prevBtn = document.getElementById('roomCarouselPrev');
    var nextBtn = document.getElementById('roomCarouselNext');
    var dotsWrap = document.getElementById('roomCarouselDots');

    function updateSlide(nextIndex) {
        index = (nextIndex + total) % total;
        track.style.transform = 'translateX(-' + (index * 100) + '%)';
        if (counter) counter.textContent = (index + 1) + ' / ' + total;
        if (dotsWrap) {
            var dots = dotsWrap.querySelectorAll('.carousel-dot');
            dots.forEach(function(dot, idx) {
                dot.classList.toggle('active', idx === index);
            });
        }
    }

    if (prevBtn) prevBtn.addEventListener('click', function() { updateSlide(index - 1); });
    if (nextBtn) nextBtn.addEventListener('click', function() { updateSlide(index + 1); });
    if (dotsWrap) {
        dotsWrap.addEventListener('click', function(e) {
            var btn = e.target.closest('.carousel-dot');
            if (!btn) return;
            var slide = parseInt(btn.getAttribute('data-slide') || '0', 10);
            updateSlide(slide);
        });
    }
})();

(function() {
    function setupConfirmModal(cfg) {
        var form = document.getElementById(cfg.formId);
        var dialog = document.getElementById(cfg.dialogId);
        var editBtn = document.getElementById(cfg.editBtnId);
        var confirmBtn = document.getElementById(cfg.confirmBtnId);
        if (!form || !dialog) return;

        var isSubmitting = false;
        var pressedOutside = false;

        function isOutside(e) {
            var r = dialog.getBoundingClientRect();
            return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
        }

        form.addEventListener('submit', function(e) {
            if (isSubmitting) return;
            e.preventDefault();
            if (!cfg.validateAndPopulate()) return;
            dialog.showModal();
        });

        if (editBtn) {
            editBtn.addEventListener('click', function() {
                if (!isSubmitting) dialog.close();
            });
        }

        dialog.addEventListener('cancel', function(e) {
            if (isSubmitting) e.preventDefault();
        });

        if (!('closedBy' in HTMLDialogElement.prototype)) {
            dialog.addEventListener('pointerdown', function(e) {
                if (!isSubmitting) pressedOutside = isOutside(e);
            });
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
                confirmBtn.textContent = 'Submitting...';
                if (editBtn) editBtn.disabled = true;
                dialog.setAttribute('closedby', 'none');
                form.submit();
            });
        }
    }

    var reasonSelect = document.getElementById('reportReasonSelect');
    var detailsInput = document.getElementById('reportDetailsInput');
    var reasonError = document.getElementById('reportReasonError');
    var reasonPreview = document.getElementById('confirmReasonText');
    var detailsPreview = document.getElementById('confirmDetailsText');
    if (reasonSelect) {
        reasonSelect.addEventListener('change', function() {
            if (reasonError) reasonError.style.display = 'none';
        });
    }
    setupConfirmModal({
        formId: 'reportListingForm',
        dialogId: 'reportConfirmDialog',
        editBtnId: 'reportEditBtn',
        confirmBtnId: 'reportConfirmSubmitBtn',
        validateAndPopulate: function() {
            var reasonVal = reasonSelect ? reasonSelect.value.trim() : '';
            if (!reasonVal) {
                if (reasonError) reasonError.style.display = 'block';
                if (reasonSelect) reasonSelect.focus();
                return false;
            }
            if (reasonError) reasonError.style.display = 'none';
            if (reasonPreview) reasonPreview.textContent = reasonVal;
            if (detailsPreview) {
                var detailsVal = detailsInput ? detailsInput.value.trim() : '';
                detailsPreview.textContent = detailsVal || 'None provided';
            }
            return true;
        }
    });

    var ratingSelect = document.getElementById('reviewRatingSelect');
    var residencySelect = document.getElementById('reviewResidencySelect');
    var proofInput = document.getElementById('reviewProofInput');
    var commentInput = document.getElementById('reviewCommentInput');
    var proofError = document.getElementById('reviewProofError');
    var commentError = document.getElementById('reviewCommentError');
    if (proofInput) {
        proofInput.addEventListener('change', function() {
            if (proofError) proofError.style.display = 'none';
        });
    }
    if (commentInput) {
        commentInput.addEventListener('input', function() {
            if (commentError) commentError.style.display = 'none';
        });
    }
    setupConfirmModal({
        formId: 'reviewListingForm',
        dialogId: 'reviewConfirmDialog',
        editBtnId: 'reviewEditBtn',
        confirmBtnId: 'reviewConfirmSubmitBtn',
        validateAndPopulate: function() {
            var valid = true;
            var hasFile = proofInput && proofInput.files && proofInput.files.length > 0;
            if (!hasFile) {
                if (proofError) proofError.style.display = 'block';
                valid = false;
            } else if (proofError) {
                proofError.style.display = 'none';
            }
            var commentVal = commentInput ? commentInput.value.trim() : '';
            if (!commentVal) {
                if (commentError) commentError.style.display = 'block';
                valid = false;
            } else if (commentError) {
                commentError.style.display = 'none';
            }
            if (!valid) {
                if (!hasFile && proofInput) proofInput.focus();
                else if (commentInput) commentInput.focus();
                return false;
            }
            var ratingText = ratingSelect && ratingSelect.options[ratingSelect.selectedIndex]
                ? ratingSelect.options[ratingSelect.selectedIndex].text
                : '';
            var residencyText = residencySelect && residencySelect.options[residencySelect.selectedIndex]
                ? residencySelect.options[residencySelect.selectedIndex].text
                : '';
            var ratingPreview = document.getElementById('confirmReviewRating');
            var residencyPreview = document.getElementById('confirmReviewResidency');
            var proofPreview = document.getElementById('confirmReviewProof');
            var commentPreview = document.getElementById('confirmReviewComment');
            if (ratingPreview) ratingPreview.textContent = ratingText;
            if (residencyPreview) residencyPreview.textContent = residencyText;
            if (proofPreview) proofPreview.textContent = proofInput.files[0].name;
            if (commentPreview) commentPreview.textContent = commentVal;
            return true;
        }
    });
})();
</script>
</body>
</html>