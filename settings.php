<?php
session_start();
require_once 'db_connect.php';
require_once 'r2_storage.php';
require_once 'beestie_access.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

$user_id   = (int) $_SESSION['user_id'];
$user_code = (int) $_SESSION['user_code']; // 1 = Seeker, 2 = Keeper, 3 = Admin
$message   = "";
$error     = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (isset($_POST['reupload_verification'])) {
        // Handle COR / Valid ID Re-Upload for Rejected Users
        $chk = $conn->prepare("SELECT is_id_verified, id_document_url FROM user WHERE user_id = ? LIMIT 1");
        $chk->bind_param("i", $user_id);
        $chk->execute();
        $curr = $chk->get_result()->fetch_assoc();
        $chk->close();

        if (!$curr || (int)$curr['is_id_verified'] === 1) {
            $error = "Your account is already verified.";
        } elseif ($user_code === 2 && empty(trim($_POST['id_type'] ?? ''))) {
            $error = "Please select a valid ID type.";
        } elseif (!isset($_FILES['id_document']) || $_FILES['id_document']['error'] !== UPLOAD_ERR_OK) {
            $error = ($user_code === 1)
                ? "Please select a valid PUP Certificate of Registration (COR) file to upload."
                : "Please select a valid ID document to upload.";
        } else {
            $allowed_ext = ['jpg', 'jpeg', 'png', 'pdf'];
            $allowed_mimes = [
                'image/jpeg',
                'image/png',
                'application/pdf'
            ];

            $ext = strtolower(pathinfo($_FILES['id_document']['name'], PATHINFO_EXTENSION));
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime_type = finfo_file($finfo, $_FILES['id_document']['tmp_name']);
            finfo_close($finfo);

            if (!in_array($ext, $allowed_ext, true) || !in_array($mime_type, $allowed_mimes, true)) {
                $error = "Invalid file format. Please upload a valid JPG, PNG, or PDF.";
            } elseif ($_FILES['id_document']['size'] > 5 * 1024 * 1024) {
                $error = "Uploaded document exceeds the 5MB limit.";
            } else {
                // Upload new document to Cloudflare R2 under 'ids/'
                $new_r2_key = uploadToR2($_FILES['id_document']['tmp_name'], 'ids', $ext, $mime_type);

                if ($new_r2_key !== false) {
                    $new_id_type = ($user_code === 1)
                        ? 'PUP Certificate of Registration (COR)'
                        : trim($_POST['id_type']);

                    // Reset is_id_verified back to 0 (Pending) so Admin can review again
                    $upd = $conn->prepare("
                        UPDATE user 
                        SET id_type = ?, id_document_url = ?, is_id_verified = 0 
                        WHERE user_id = ?
                    ");
                    $upd->bind_param("ssi", $new_id_type, $new_r2_key, $user_id);

                    if ($upd->execute()) {
                        // Delete old rejected file from R2 (or legacy local uploads/)
                        if (!empty($curr['id_document_url']) && $curr['id_document_url'] !== $new_r2_key) {
                            deleteFromR2($curr['id_document_url']);
                        }
                        $message = "Document re-uploaded! Your verification is now Pending Admin Review.";
                    } else {
                        // Clean up the newly uploaded R2 object if DB update failed
                        deleteFromR2($new_r2_key);
                        $error = "Database error while updating verification document.";
                    }
                    $upd->close();
                } else {
                    $error = "Failed to upload document to cloud storage. Please try again.";
                }
            }
        }
    } else {
        // Handle Profile Update
        $first_name = trim($_POST['first_name']);
        $last_name  = trim($_POST['last_name']);
        $contact_no = trim($_POST['contact_no']);
        $sex        = $_POST['sex'];

        $stmt = $conn->prepare("UPDATE user SET first_name = ?, last_name = ?, contact_no = ?, sex = ? WHERE user_id = ?");
        $stmt->bind_param("ssssi", $first_name, $last_name, $contact_no, $sex, $user_id);

        if ($stmt->execute()) {
            $_SESSION['first_name'] = $first_name;
            $message = "Profile updated successfully.";
        } else {
            $error = "Failed to update profile.";
        }
        $stmt->close();
    }
}

// Fetch current user details (including id_type and id_document_url)
$stmt = $conn->prepare("
    SELECT u.username, u.email, u.first_name, u.last_name, u.contact_no, u.sex, 
           u.id_type, u.id_document_url, u.is_id_verified, ut.user_type
    FROM user u
    JOIN user_type ut ON u.user_code = ut.user_code
    WHERE u.user_id = ?
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$user = $stmt->get_result()->fetch_assoc();
$stmt->close();

$verif_status = (int) $user['is_id_verified']; // 1 = Verified, 0 = Pending, 2/-1 = Rejected
$signed_doc_url = !empty($user['id_document_url']) ? getR2SignedUrl($user['id_document_url'], '+15 minutes') : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hive - Account Settings</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { font-family: Arial, sans-serif; background: #FFF6DE; margin: 0; padding: 0; color: #1A141A; }
        .hub-shell { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }
        .hub-fixed-top { flex-shrink: 0; }
        .hub-workspace { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .settings-workspace {
            flex: 1;
            min-height: 0;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .settings-card {
            width: 92%;
            max-width: 1060px;
            background: #FFFDF7;
            border: 1px solid rgba(58, 37, 16, 0.14);
            border-radius: 18px;
            padding: 28px 36px;
            box-shadow: 0 10px 28px rgba(66, 55, 56, 0.08);
            display: grid;
            grid-template-columns: 0.9fr 1.2fr;
            gap: 32px;
            align-items: stretch;
        }
        .settings-left {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            min-width: 0;
        }
        .settings-right {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 18px;
            min-width: 0;
            border-left: 1px solid rgba(211, 175, 133, 0.45);
            padding-left: 32px;
        }
        .settings-title { margin: 0; font-size: 26px; font-weight: 800; color: #1A141A; }
        .badges-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin: 10px 0 0; font-size: 13.5px; color: #423738; }
        .badge { display: inline-block; padding: 4px 11px; border-radius: 9999px; font-size: 12px; font-weight: bold; background: #fef3c7; color: #92400e; }
        .verif-card { background: #FFF3D0; border: 1px solid rgba(244, 179, 21, 0.6); border-radius: 12px; padding: 12px 14px; margin-top: 14px; }
        .verif-card.rejected { background: #fef2f2; border-color: #fecaca; }
        .verif-card.verified { background: rgba(75, 181, 67, 0.12); border-color: rgba(75, 181, 67, 0.4); }
        .readonly-group {
            border-top: 1px solid rgba(211, 175, 133, 0.4);
            padding-top: 14px;
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .right-section-head {
            border-bottom: 1px solid rgba(211, 175, 133, 0.4);
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .right-section-head h2 { margin: 0; font-size: 19px; font-weight: 800; color: #8E5915; }
        .right-section-head p { margin: 3px 0 0; font-size: 12.5px; color: #5A5248; }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        label { display: block; font-weight: bold; margin-bottom: 5px; font-size: 13px; color: #423738; }
        input[type="text"], input[type="email"], input[type="file"], select {
            width: 100%; padding: 9px 12px; border: 1px solid rgba(211, 175, 133, 0.6); border-radius: 10px; font-size: 13.5px; background: #fff; font-family: inherit;
        }
        input[disabled] { background: rgba(66, 55, 56, 0.05); color: #5A5248; cursor: not-allowed; }
        .field-wrap { margin-bottom: 12px; }
        .hint { font-size: 12px; color: #5A5248; margin: 4px 0 0; line-height: 1.4; }
        .success { color: #1F6B1A; background: rgba(75, 181, 67, 0.14); border: 1px solid rgba(75, 181, 67, 0.35); padding: 9px 12px; border-radius: 10px; font-size: 13.5px; margin: 0 0 12px; font-weight: bold; }
        .error { color: #991b1b; background: #fee2e2; border: 1px solid #fecaca; padding: 9px 12px; border-radius: 10px; font-size: 13.5px; margin: 0 0 12px; }
        .actions-row {
            border-top: 1px solid rgba(211, 175, 133, 0.4);
            padding-top: 16px;
            display: flex;
            gap: 14px;
            justify-content: flex-end;
            align-items: center;
        }
        .btn-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 10px 26px;
            min-width: 145px;
            border-radius: 9999px;
            font-weight: 700;
            font-size: 14px;
            text-decoration: none;
            cursor: pointer;
            transition: filter 0.2s ease;
        }
        .btn-pill-primary {
            background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
            color: #1A141A;
            border: 1px solid #B8750D;
            box-shadow: 0 2px 10px rgba(229, 147, 18, 0.28);
        }
        .btn-pill-danger {
            background: linear-gradient(to bottom, #EF4444, #DC2626, #B91C1C);
            color: #fff;
            border: 1px solid #991B1B;
        }
        .btn-pill:hover { filter: brightness(1.05); }

        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .hub-shell { height: 100vh; height: 100dvh; overflow: hidden; }
            .hub-workspace { overflow: hidden; }
            .settings-workspace { overflow: hidden; }
        }
        @media (max-width: 1023px) {
            .settings-workspace { align-items: flex-start; padding: 18px 14px 40px; }
            .settings-card { width: 100%; grid-template-columns: 1fr; gap: 22px; padding: 22px 20px; }
            .settings-right { border-left: none; border-top: 1px solid rgba(211, 175, 133, 0.45); padding-left: 0; padding-top: 20px; }
        }
        @media (max-width: 600px) {
            .grid-2 { grid-template-columns: 1fr; }
            .actions-row { flex-direction: column; align-items: stretch; }
            .btn-pill { width: 100%; }
        }
    </style>
</head>
<body>

<div class="hub-shell">
<header class="hub-fixed-top">
<?php include 'navbar.php'; ?>
</header>

<div class="hub-workspace">
<main class="settings-workspace">
<div class="settings-card">
    <!-- Left Column: Account Identity, Role, Verification Status & Read-Only Fields -->
    <div class="settings-left">
        <div>
            <h1 class="settings-title">Account Settings</h1>

            <div class="badges-row">
                <span>Role:</span>
                <span class="badge"><?= htmlspecialchars($user['user_type']) ?></span>
                <?php if (in_array($user_code, [1, 2], true)): ?>
                    <?php
                        $doc_short = ($user_code === 1) ? 'COR' : 'ID';
                        $has_document = !empty($user['id_document_url']);

                        if ($verif_status === 1) {
                            $badge_bg = '#d1fae5'; $badge_col = '#065f46'; $badge_txt = "$doc_short Verified";
                        } elseif ($verif_status === 0 && $has_document) {
                            $badge_bg = '#fef3c7'; $badge_col = '#92400e'; $badge_txt = "$doc_short Pending Review";
                        } else {
                            $badge_bg = '#fee2e2'; $badge_col = '#991b1b'; $badge_txt = "$doc_short Rejected";
                        }
                    ?>
                    <span class="badge" style="background: <?= $badge_bg ?>; color: <?= $badge_col ?>;">
                        <?= htmlspecialchars($badge_txt) ?>
                    </span>
                <?php endif; ?>
            </div>

            <?php if (in_array($user_code, [1, 2], true)): ?>
                <?php
                    $is_seeker    = ($user_code === 1);
                    $doc_label    = $is_seeker ? 'PUP Certificate of Registration (COR)' : 'Valid ID Document';
                    $has_document = !empty($user['id_document_url']);
                    $card_cls     = ($verif_status === 1) ? 'verified' : (($verif_status === 0 && $has_document) ? '' : 'rejected');
                ?>
                <div class="verif-card <?= $card_cls ?>">
                    <?php if ($verif_status === 1): ?>
                        <strong style="color: #1F6B1A; font-size: 13.5px;">✓ <?= htmlspecialchars($doc_label) ?> Verified</strong>
                        <p style="font-size: 12.5px; color: #1F6B1A; margin: 4px 0 0; line-height: 1.4;">
                            Your identity is confirmed. All Hive features are unlocked.
                        </p>

                    <?php elseif ($verif_status === 0 && $has_document): ?>
                        <strong style="color: #70420F; font-size: 13.5px;">⏳ <?= htmlspecialchars($doc_label) ?> Under Review</strong>
                        <p style="font-size: 12.5px; color: #70420F; margin: 4px 0 0; line-height: 1.4;">
                            Your submitted document is waiting for administrator approval.
                            <?php if ($signed_doc_url): ?>
                                <a href="<?= htmlspecialchars($signed_doc_url) ?>" target="_blank" style="color: #b45309; font-weight: bold;">View file</a>
                            <?php endif; ?>
                        </p>

                    <?php else: ?>
                        <strong style="color: #991b1b; font-size: 13.5px;">✕ <?= htmlspecialchars($doc_label) ?> Rejected</strong>
                        <p style="font-size: 12px; color: #7f1d1d; margin: 4px 0 8px;">
                            Your previous submission could not be verified. Please upload a clear copy below.
                        </p>
                        <form method="POST" enctype="multipart/form-data">
                            <?php if (!$is_seeker): ?>
                                <label>Valid ID Type *</label>
                                <select name="id_type" required style="margin-bottom:8px;">
                                    <option value="">-- Select ID Type --</option>
                                    <option value="PUP Student ID">PUP Student ID</option>
                                    <option value="National ID">Philippine National ID</option>
                                    <option value="Driver License">Driver's License</option>
                                    <option value="Passport">Passport</option>
                                </select>
                            <?php endif; ?>

                            <label>Re-Upload <?= htmlspecialchars($doc_label) ?> *</label>
                            <input type="file" name="id_document" accept=".jpg,.jpeg,.png,.pdf" required>
                            <div class="hint">Accepted: JPG, PNG, or PDF (max 5MB).</div>

                            <button type="submit" name="reupload_verification" class="btn-pill btn-pill-primary" style="margin-top: 10px; width: 100%;">
                                Submit New Document
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="readonly-group">
            <div>
                <label>Username</label>
                <input type="text" value="<?= htmlspecialchars($user['username']) ?>" disabled>
            </div>
            <div>
                <label>Email</label>
                <input type="email" value="<?= htmlspecialchars($user['email']) ?>" disabled>
            </div>
            <div>
                <label>Contact Number</label>
                <input type="text" value="<?= htmlspecialchars($user['contact_no']) ?>" disabled>
            </div>
            <p class="hint">Username, email, and contact number cannot be changed here.</p>
        </div>
    </div>

    <!-- Right Column: Editable Personal Details & Side-by-Side Action Buttons -->
    <form method="POST" class="settings-right">
        <div>
            <div class="right-section-head">
                <h2>Personal Details</h2>
                <p>Update your profile display details below.</p>
            </div>

            <?php if ($message): ?>
                <p class="success"><?= htmlspecialchars($message) ?></p>
            <?php endif; ?>
            <?php if ($error): ?>
                <p class="error"><?= htmlspecialchars($error) ?></p>
            <?php endif; ?>

            <div class="grid-2 field-wrap">
                <div>
                    <label>First Name</label>
                    <input type="text" name="first_name" value="<?= htmlspecialchars($user['first_name']) ?>" required>
                </div>
                <div>
                    <label>Last Name</label>
                    <input type="text" name="last_name" value="<?= htmlspecialchars($user['last_name']) ?>" required>
                </div>
            </div>

            <div class="field-wrap">
                <label>Sex</label>
                <select name="sex">
                    <option value="Female" <?= ($user['sex'] === 'Female') ? 'selected' : '' ?>>Female</option>
                    <option value="Male" <?= ($user['sex'] === 'Male') ? 'selected' : '' ?>>Male</option>
                    <option value="Prefer not to say" <?= ($user['sex'] === 'Prefer not to say') ? 'selected' : '' ?>>Non-binary/Other</option>
                </select>
            </div>
        </div>

        <div class="actions-row">
            <button type="submit" class="btn-pill btn-pill-primary">Save Changes</button>
            <a href="logout.php" class="btn-pill btn-pill-danger">Log Out</a>
        </div>
    </form>
</div>
</main>

<?php $buzzbot_docked = true; include 'chatbot_widget.php'; ?>
</div>
</div>

</body>
</html>