<?php
session_start();
require_once 'db_connect.php';
require_once 'r2_storage.php';
require_once 'beestie_access.php';

// 1. Restrict access strictly to Keepers (user_code = 2)
if (!isset($_SESSION['user_id']) || (int)$_SESSION['user_code'] !== 2) {
    header("Location: login.php");
    exit();
}

$keeper_id = (int) $_SESSION['user_id'];
$error     = "";

// Fetch Keeper verification & account status
$keeper_stmt = $conn->prepare("SELECT is_id_verified, account_status FROM user WHERE user_id = ?");
$keeper_stmt->bind_param("i", $keeper_id);
$keeper_stmt->execute();
$keeper_info = $keeper_stmt->get_result()->fetch_assoc();
$keeper_stmt->close();

// Fetch lookup tables directly from DB
$housing_types = $conn->query("SELECT type_id, housing_name FROM housing_type ORDER BY type_id ASC")->fetch_all(MYSQLI_ASSOC);
$inclusions    = $conn->query("SELECT inclusion_id, inclusion_name FROM inclusion ORDER BY inclusion_id ASC")->fetch_all(MYSQLI_ASSOC);
$house_rules   = $conn->query("SELECT rule_id, rule_name FROM house_rule ORDER BY rule_id ASC")->fetch_all(MYSQLI_ASSOC);

// Build valid housing type ID list for server-side validation
$valid_type_ids = array_map(static fn($row) => (int) $row['type_id'], $housing_types);

// Standardized Property Locations (5 Condos + 2 Streets)
// 1 = Apartment, 2 = Condominium
$allowed_condos = [
    'El Pueblo Condominium' => ['address' => 'Anonas St., Sta. Mesa, Manila',            'type_id' => 2],
    'Futura Centro'         => ['address' => 'Anonas St., Sta. Mesa, Manila',            'type_id' => 2],
    'Silk Residences'       => ['address' => 'Ramon Magsaysay Blvd., Sta. Mesa, Manila', 'type_id' => 2],
    'Covent Garden'         => ['address' => 'Santol St., Sta. Mesa, Manila',            'type_id' => 2],
    'Maui Oasis'            => ['address' => 'Anonas St., Sta. Mesa, Manila',            'type_id' => 2],
];

$allowed_streets = [
    'Anonas Street' => ['address' => 'Sta. Mesa, Manila', 'type_id' => 1],
    'Teresa Street' => ['address' => 'Sta. Mesa, Manila', 'type_id' => 1],
];

$allowed_locations = array_merge($allowed_condos, $allowed_streets);

// Allowed ENUM values for `listing`
$allowed_purposes = ['Lessor', 'Sharer'];
$allowed_furnish  = ['Unfurnished', 'Semi-furnished', 'Furnished'];

// Track posted selections so checkboxes stay checked on validation error
$posted_inclusions = array_map('intval', $_POST['inclusion_ids'] ?? []);
$posted_rules      = array_map('intval', $_POST['rule_ids'] ?? []);

// 2. HANDLE FORM SUBMISSION
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    if (!$keeper_info || (int)$keeper_info['is_id_verified'] !== 1 || $keeper_info['account_status'] !== 'Active') {
        $error = "Your Keeper ID must be verified and your account Active before you can post listings.";
    } else {
        $property_name = trim($_POST['property_name'] ?? '');
        $location_meta = $allowed_locations[$property_name] ?? null;
        $address       = $location_meta['address'] ?? '';
        $type_id       = (int) ($location_meta['type_id'] ?? 0);

        // Listing fields (matches `listing` columns)
        $title                = trim($_POST['title'] ?? '');
        $purpose              = trim($_POST['purpose'] ?? 'Lessor');
        $description          = trim($_POST['description'] ?? '');
        $monthly_rent         = (float) ($_POST['monthly_rent'] ?? 0);
        $assoc_dues           = (float) ($_POST['assoc_dues'] ?? 0);
        $advance_months       = (int) ($_POST['advance_months'] ?? 1);
        $deposit_months       = (int) ($_POST['deposit_months'] ?? 1);
        $water_included       = isset($_POST['water_included']) ? 1 : 0;
        $electricity_included = isset($_POST['electricity_included']) ? 1 : 0;
        $wifi_included        = isset($_POST['wifi_included']) ? 1 : 0;
        $no_tenant            = (int) ($_POST['no_tenant'] ?? 1);
        $is_long_term         = isset($_POST['is_long_term']) ? 1 : 0;
        $furnish              = trim($_POST['furnish'] ?? 'Semi-furnished');

        // Strict Whitelist & ENUM Validation
        if ($title === '' || $monthly_rent <= 0 || $no_tenant < 1) {
            $error = "Please fill in Title, Monthly Rent, and Number of Tenants.";
        } elseif (!array_key_exists($property_name, $allowed_locations)) {
            $error = "Please select a valid Condo or Street location from the dropdown.";
        } elseif (!in_array($type_id, $valid_type_ids, true)) {
            $error = "Invalid Housing Type mapped to the selected location.";
        } elseif (!in_array($purpose, $allowed_purposes, true)) {
            $error = "Invalid Purpose selected.";
        } elseif (!in_array($furnish, $allowed_furnish, true)) {
            $error = "Invalid Furnishing option selected.";
        } elseif (!isset($_FILES['room_photos']) || empty($_FILES['room_photos']['name'][0])) {
            $error = "Please upload at least one room photo.";
        } else {
            // Validate images & binary MIME types before starting transaction
            $allowed_ext   = ['jpg', 'jpeg', 'png', 'webp'];
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
            $valid_files   = [];
            $total_files   = count($_FILES['room_photos']['name']);
            $finfo         = finfo_open(FILEINFO_MIME_TYPE);

            for ($i = 0; $i < $total_files; $i++) {
                if ($_FILES['room_photos']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                if ($_FILES['room_photos']['error'][$i] !== UPLOAD_ERR_OK) {
                    $error = "Error uploading image #" . ($i + 1) . ".";
                    break;
                }

                $ext       = strtolower(pathinfo($_FILES['room_photos']['name'][$i], PATHINFO_EXTENSION));
                $mime_type = finfo_file($finfo, $_FILES['room_photos']['tmp_name'][$i]);

                if (!in_array($ext, $allowed_ext, true) || !in_array($mime_type, $allowed_mimes, true)) {
                    $error = "Invalid format for '{$_FILES['room_photos']['name'][$i]}'. Use a valid JPG, PNG, or WEBP image.";
                    break;
                }
                if ($_FILES['room_photos']['size'][$i] > 5 * 1024 * 1024) {
                    $error = "Image '{$_FILES['room_photos']['name'][$i]}' exceeds 5MB.";
                    break;
                }

                $valid_files[] = [
                    'tmp_name' => $_FILES['room_photos']['tmp_name'][$i],
                    'ext'      => $ext,
                    'mime'     => $mime_type
                ];
            }
            finfo_close($finfo);

            if ($error === '' && empty($valid_files)) {
                $error = "Please select at least one valid room photo.";
            }

            // Execute Atomic DB Transaction
            if ($error === '') {
                $conn->begin_transaction();
                $saved_paths = [];

                try {
                    // Step A: Reuse existing `property` row if (name, type_id) exists, otherwise insert once
                    $find_prop = $conn->prepare("
                        SELECT property_id FROM property
                        WHERE name = ? AND type_id = ?
                        LIMIT 1
                    ");
                    $find_prop->bind_param("si", $property_name, $type_id);
                    $find_prop->execute();
                    $existing_prop = $find_prop->get_result()->fetch_assoc();
                    $find_prop->close();

                    if ($existing_prop) {
                        $property_id = (int) $existing_prop['property_id'];
                    } else {
                        $stmt_prop = $conn->prepare("
                            INSERT INTO property (type_id, name, address)
                            VALUES (?, ?, ?)
                        ");
                        $stmt_prop->bind_param("iss", $type_id, $property_name, $address);
                        $stmt_prop->execute();
                        $property_id = (int) $conn->insert_id;
                        $stmt_prop->close();
                    }

                    // Step B: Insert into `listing`
                    $stmt_list = $conn->prepare("
                        INSERT INTO listing (
                            property_id, keeper_id, title, purpose, description,
                            monthly_rent, assoc_dues, advance_months, deposit_months,
                            water_included, electricity_included, wifi_included,
                            status, is_featured, no_tenant, is_long_term, furnish
                        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Available', 0, ?, ?, ?)
                    ");
                    $stmt_list->bind_param(
                        "iisssddiiiiiiis",
                        $property_id, $keeper_id, $title, $purpose, $description,
                        $monthly_rent, $assoc_dues, $advance_months, $deposit_months,
                        $water_included, $electricity_included, $wifi_included,
                        $no_tenant, $is_long_term, $furnish
                    );
                    $stmt_list->execute();
                    $listing_id = (int) $conn->insert_id;
                    $stmt_list->close();

                    // Step C: Upload photos to Cloudflare R2 ('listings/') and insert into `listing_photo`
                    $stmt_photo = $conn->prepare("
                        INSERT INTO listing_photo (listing_id, image_url, is_primary)
                        VALUES (?, ?, ?)
                    ");

                    foreach ($valid_files as $idx => $file) {
                        $r2_object_key = uploadToR2($file['tmp_name'], 'listings', $file['ext'], $file['mime']);
                        if ($r2_object_key === false) {
                            throw new Exception("Failed to upload image #" . ($idx + 1) . " to cloud storage.");
                        }

                        $saved_paths[] = $r2_object_key;
                        $is_primary    = ($idx === 0) ? 1 : 0;

                        $stmt_photo->bind_param("isi", $listing_id, $r2_object_key, $is_primary);
                        $stmt_photo->execute();
                    }
                    $stmt_photo->close();

                    // Step D: Insert into junction table `listing_inclusion` (deduplicated)
                    if (!empty($posted_inclusions)) {
                        $stmt_inc = $conn->prepare("INSERT INTO listing_inclusion (listing_id, inclusion_id) VALUES (?, ?)");
                        foreach (array_unique($posted_inclusions) as $inc_id_int) {
                            if ($inc_id_int > 0) {
                                $stmt_inc->bind_param("ii", $listing_id, $inc_id_int);
                                $stmt_inc->execute();
                            }
                        }
                        $stmt_inc->close();
                    }

                    // Step E: Insert into junction table `listing_rule` (deduplicated)
                    if (!empty($posted_rules)) {
                        $stmt_rule = $conn->prepare("INSERT INTO listing_rule (listing_id, rule_id, rule_value) VALUES (?, ?, 'Allowed')");
                        foreach (array_unique($posted_rules) as $r_id_int) {
                            if ($r_id_int > 0) {
                                $stmt_rule->bind_param("ii", $listing_id, $r_id_int);
                                $stmt_rule->execute();
                            }
                        }
                        $stmt_rule->close();
                    }

                    $conn->commit();
                    header("Location: room_details.php?id=" . $listing_id);
                    exit();

                } catch (Exception $e) {
                    $conn->rollback();
                    foreach ($saved_paths as $path) {
                        deleteFromR2($path);
                    }
                    $error = "Failed to publish listing: " . $e->getMessage();
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hive - Post a New Listing</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #FFF6DE; color: #1f2937; }
        .hub-shell { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }
        .hub-fixed-top { flex-shrink: 0; }
        .hub-workspace { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .post-main-pane { flex: 1 1 0%; min-width: 0; min-height: 0; display: flex; flex-direction: column; }
        .post-header-strip {
            width: 100%;
            flex-shrink: 0;
            background: #FFF0CF;
            border-bottom: 1px solid rgba(58, 37, 16, 0.12);
            padding: 10px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .post-header-strip h1 { margin: 0; font-size: 22px; font-weight: 800; color: #1A141A; line-height: 1.2; }
        .post-header-strip p { margin: 2px 0 0; font-size: 13px; color: #5A5248; }
        .post-workspace { flex: 1; min-height: 0; width: 100%; padding: 14px 24px; display: flex; flex-direction: column; }
        .post-form { display: grid; grid-template-columns: 1fr 1.25fr 1fr; gap: 20px; width: 100%; align-items: stretch; flex: 1; min-height: 0; }
        .post-card {
            background: #FFFDF7;
            border: 1px solid rgba(211, 175, 133, 0.65);
            border-radius: 16px;
            padding: 14px 16px;
            box-shadow: 0 6px 20px rgba(66, 55, 56, 0.06);
            display: flex;
            flex-direction: column;
            min-width: 0;
        }
        .post-card-split { justify-content: space-between; gap: 12px; }
        .post-col-stack { display: flex; flex-direction: column; gap: 14px; min-width: 0; min-height: 0; }
        .post-section-title {
            margin: 0 0 10px;
            padding-bottom: 6px;
            border-bottom: 1px solid rgba(211, 175, 133, 0.45);
            font-size: 16px;
            font-weight: 800;
            color: #8E5915;
        }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; }
        label { display: block; font-size: 12.5px; font-weight: bold; margin-bottom: 4px; margin-top: 8px; color: #423738; }
        input[type="text"], input[type="number"], select, textarea {
            width: 100%; padding: 7px 10px; border: 1px solid rgba(211, 175, 133, 0.65); border-radius: 10px; box-sizing: border-box; font-size: 13.5px; background: #fff; font-family: inherit;
        }
        input[readonly], select:disabled { background: #f3efe6; color: #5A5248; cursor: not-allowed; }
        .checkbox-grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 12px; margin-top: 6px; }
        .checkbox-grid-2 label { font-weight: normal; margin: 0; display: flex; align-items: center; gap: 6px; font-size: 12.5px; cursor: pointer; }
        .photo-dropzone {
            flex: 1;
            min-height: 150px;
            border: 2px dashed #D3AF85;
            border-radius: 12px;
            background: #fff;
            padding: 16px;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            cursor: pointer;
            transition: border-color 0.18s ease, background-color 0.18s ease;
        }
        .photo-dropzone:hover { border-color: #E59312; background: #FFF9E8; }
        .photo-thumbs { display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-top: 10px; max-height: 165px; overflow-y: auto; }
        .photo-thumb-item { border: 1px solid rgba(211, 175, 133, 0.55); border-radius: 8px; overflow: hidden; background: #fff; }
        .photo-thumb-item img { width: 100%; height: 64px; object-fit: cover; display: block; }
        .post-actions { margin-top: auto; border-top: 1px solid rgba(211, 175, 133, 0.4); padding-top: 12px; display: flex; justify-content: flex-end; }
        .btn-submit {
            display: inline-flex; align-items: center; justify-content: center;
            border-radius: 9999px; border: 1px solid #B8750D;
            background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
            color: #1A141A; font-size: 14px; font-weight: 700; padding: 10px 24px; cursor: pointer;
            box-shadow: 0 2px 10px rgba(229, 147, 18, 0.28);
        }
        .btn-submit:hover { filter: brightness(1.05); }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 10px 14px; border-radius: 8px; margin-bottom: 10px; font-size: 13px; }
        .alert-warn { background: #fef3c7; color: #92400e; padding: 10px 14px; border-radius: 8px; margin-bottom: 10px; font-size: 13px; }
        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .hub-shell { height: 100vh; height: 100dvh; overflow: hidden; }
            .hub-workspace { overflow: hidden; }
            .post-workspace { overflow: hidden; }
            .post-actions { padding-right: 172px; }
        }
        @media (max-width: 1023px) {
            .post-header-strip { padding: 12px 16px; }
            .post-workspace { padding: 16px 16px 84px; }
            .post-form { grid-template-columns: 1fr; }
            .grid-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="hub-shell">
<header class="hub-fixed-top">
<?php include 'navbar.php'; ?>
</header>

<div class="hub-workspace">
<div class="post-main-pane">
<div class="post-header-strip">
    <div>
        <h1>Post a Room</h1>
        <p>Publish a room or bedspace listing.</p>
    </div>
</div>

<main class="post-workspace">
    <?php if (!$keeper_info || (int)$keeper_info['is_id_verified'] !== 1): ?>
        <div class="alert-warn">
            <strong>Verification Pending:</strong> Your Keeper ID has not been approved by an Admin yet. You will be able to publish listings once verified.
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" class="post-form">
        <!-- COLUMN 1 (LEFT): 1. PROPERTY LOCATION & 2. ADDITIONAL INCLUSIONS & HOUSE RULES -->
        <div class="post-col-stack">
            <div class="post-card">
                <h3 class="post-section-title">1. Property Location</h3>
                <label for="propertySelect" style="margin-top:0;">Property / Street Location *</label>
                <select name="property_name" id="propertySelect" required onchange="syncLocationFields()">
                    <option value="">-- Select Building or Street --</option>
                    <optgroup label="Condominiums">
                        <?php foreach ($allowed_condos as $locName => $locMeta): ?>
                            <option value="<?= htmlspecialchars($locName) ?>"
                                    data-address="<?= htmlspecialchars($locMeta['address']) ?>"
                                    data-type="<?= (int) $locMeta['type_id'] ?>"
                                    <?= (($_POST['property_name'] ?? '') === $locName) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($locName) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                    <optgroup label="Streets">
                        <?php foreach ($allowed_streets as $locName => $locMeta): ?>
                            <option value="<?= htmlspecialchars($locName) ?>"
                                    data-address="<?= htmlspecialchars($locMeta['address']) ?>"
                                    data-type="<?= (int) $locMeta['type_id'] ?>"
                                    <?= (($_POST['property_name'] ?? '') === $locName) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($locName) ?>
                            </option>
                        <?php endforeach; ?>
                    </optgroup>
                </select>

                <label for="housingTypeSelect">Housing Type (Auto-assigned)</label>
                <select id="housingTypeSelect" disabled>
                    <option value="">-- Auto-filled from location --</option>
                    <?php foreach ($housing_types as $ht): ?>
                        <?php $ht_id = (int) $ht['type_id']; ?>
                        <option value="<?= $ht_id ?>">
                            <?= htmlspecialchars($ht['housing_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="addressPreview">Standardized Address</label>
                <input type="text" id="addressPreview" readonly placeholder="Select a building or street above">
            </div>

            <div class="post-card" style="flex:1;">
                <h3 class="post-section-title">2. Additional Inclusions &amp; House Rules</h3>
                <?php if (!empty($inclusions)): ?>
                    <label style="margin-top:0;">Select Included Inclusions</label>
                    <div class="checkbox-grid-2">
                        <?php foreach ($inclusions as $inc): ?>
                            <?php $inc_id = (int) $inc['inclusion_id']; ?>
                            <label>
                                <input type="checkbox" name="inclusion_ids[]" value="<?= $inc_id ?>" <?= in_array($inc_id, $posted_inclusions, true) ? 'checked' : '' ?>>
                                <?= htmlspecialchars($inc['inclusion_name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($house_rules)): ?>
                    <label style="margin-top:12px;">House Rules (allowed)</label>
                    <div class="checkbox-grid-2">
                        <?php foreach ($house_rules as $hr): ?>
                            <?php $hr_id = (int) $hr['rule_id']; ?>
                            <label>
                                <input type="checkbox" name="rule_ids[]" value="<?= $hr_id ?>" <?= in_array($hr_id, $posted_rules, true) ? 'checked' : '' ?>>
                                <?= htmlspecialchars($hr['rule_name']) ?>
                            </label>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- COLUMN 2 (CENTER): 3. LISTING DETAILS & PRICING -->
        <div class="post-card">
            <h3 class="post-section-title">3. Listing Details &amp; Pricing</h3>
            <label style="margin-top:0;">Listing Title *</label>
            <input type="text" name="title" placeholder="e.g., Bedspace near PUP Teresa Gate (With WiFi & Submeter)" value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>

            <div class="grid-3">
                <div>
                    <label>Purpose *</label>
                    <select name="purpose" required>
                        <option value="Lessor" <?= (($_POST['purpose'] ?? 'Lessor') === 'Lessor') ? 'selected' : '' ?>>Lessor (Landlord)</option>
                        <option value="Sharer" <?= (($_POST['purpose'] ?? '') === 'Sharer') ? 'selected' : '' ?>>Sharer (Roommate)</option>
                    </select>
                </div>
                <div>
                    <label>Furnishing *</label>
                    <select name="furnish" required>
                        <option value="Unfurnished" <?= (($_POST['furnish'] ?? '') === 'Unfurnished') ? 'selected' : '' ?>>Unfurnished</option>
                        <option value="Semi-furnished" <?= (($_POST['furnish'] ?? 'Semi-furnished') === 'Semi-furnished') ? 'selected' : '' ?>>Semi-furnished</option>
                        <option value="Furnished" <?= (($_POST['furnish'] ?? '') === 'Furnished') ? 'selected' : '' ?>>Furnished</option>
                    </select>
                </div>
                <div>
                    <label>Max Tenants *</label>
                    <input type="number" name="no_tenant" min="1" value="<?= (int)($_POST['no_tenant'] ?? 1) ?>" required>
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label>Monthly Rent (₱) *</label>
                    <input type="number" name="monthly_rent" min="500" step="50" placeholder="3500" value="<?= htmlspecialchars($_POST['monthly_rent'] ?? '') ?>" required>
                </div>
                <div>
                    <label>Association Dues (₱) <span style="font-weight:normal; color:#6b7280;">(optional)</span></label>
                    <input type="number" name="assoc_dues" min="0" step="50" value="<?= htmlspecialchars($_POST['assoc_dues'] ?? '0') ?>">
                </div>
            </div>

            <div class="grid-2">
                <div>
                    <label>Advance Payment (Months) *</label>
                    <input type="number" name="advance_months" min="0" max="12" value="<?= (int)($_POST['advance_months'] ?? 1) ?>">
                </div>
                <div>
                    <label>Security Deposit (Months) *</label>
                    <input type="number" name="deposit_months" min="0" max="12" value="<?= (int)($_POST['deposit_months'] ?? 1) ?>">
                </div>
            </div>

            <div class="checkbox-grid-2" style="margin-top:10px;">
                <label><input type="checkbox" name="water_included" value="1" <?= isset($_POST['water_included']) ? 'checked' : '' ?>> Water Included in Rent</label>
                <label><input type="checkbox" name="electricity_included" value="1" <?= isset($_POST['electricity_included']) ? 'checked' : '' ?>> Electricity Included in Rent</label>
                <label><input type="checkbox" name="wifi_included" value="1" <?= isset($_POST['wifi_included']) ? 'checked' : '' ?>> Wi-Fi Included in Rent</label>
                <label><input type="checkbox" name="is_long_term" value="1" <?= ($_SERVER['REQUEST_METHOD'] !== 'POST' || isset($_POST['is_long_term'])) ? 'checked' : '' ?>> Long-Term Stay Allowed</label>
            </div>

            <label>Description <span style="font-weight:normal; color:#6b7280;">(optional)</span></label>
            <textarea name="description" rows="3" style="resize:none;" placeholder="Describe ventilation, bed setup, study area, flood-free access, etc."><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <!-- COLUMN 3 (RIGHT): 4. ROOM PHOTOS & SUBMIT ACTION -->
        <div class="post-card post-card-split">
            <div style="display:flex; flex-direction:column; flex:1; min-height:0;">
                <h3 class="post-section-title">4. Room Photos</h3>
                <label for="phpRoomPhotos" style="margin-top:0;">Upload Room Photos *</label>
                <p style="margin:0 0 8px; font-size:12px; color:#6b7280;">First photo becomes the primary cover photo. Up to 8 photos.</p>

                <label for="phpRoomPhotos" class="photo-dropzone" style="margin:0;">
                    <span style="font-weight:700; font-size:13.5px; color:#8E5915;">Choose JPG, PNG, or WEBP photos to upload</span>
                    <span style="font-size:12px; color:#8A7C76; margin-top:4px;">Maximum file size per photo: 5MB</span>
                    <span id="phpPhotoCount" style="font-size:12px; color:#8A7C76; margin-top:4px;">0 of 8 selected</span>
                    <input type="file" id="phpRoomPhotos" name="room_photos[]" accept=".jpg,.jpeg,.png,.webp" multiple required style="position:absolute; width:1px; height:1px; opacity:0; overflow:hidden;">
                </label>

                <div id="phpPhotoThumbs" class="photo-thumbs"></div>
            </div>

            <div class="post-actions">
                <button type="submit" class="btn-submit">Publish Listing</button>
            </div>
        </div>
    </form>
</main>
</div>

<?php $buzzbot_docked = true; include 'chatbot_widget.php'; ?>
</div>
</div>

<script>
function syncLocationFields() {
    var select = document.getElementById('propertySelect');
    var preview = document.getElementById('addressPreview');
    var housingSelect = document.getElementById('housingTypeSelect');
    if (!select) return;
    var selectedOption = select.options[select.selectedIndex];

    if (preview) preview.value = selectedOption ? (selectedOption.getAttribute('data-address') || '') : '';
    if (housingSelect) housingSelect.value = selectedOption ? (selectedOption.getAttribute('data-type') || '') : '';
}
syncLocationFields();

(function() {
    var photoInput = document.getElementById('phpRoomPhotos');
    var countEl = document.getElementById('phpPhotoCount');
    var thumbsEl = document.getElementById('phpPhotoThumbs');
    if (!photoInput) return;

    photoInput.addEventListener('change', function() {
        var files = Array.from(photoInput.files || []).slice(0, 8);
        if (countEl) countEl.textContent = files.length + ' of 8 selected';
        if (!thumbsEl) return;
        thumbsEl.innerHTML = '';
        files.forEach(function(file) {
            var item = document.createElement('div');
            item.className = 'photo-thumb-item';
            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.alt = file.name;
            item.appendChild(img);
            thumbsEl.appendChild(item);
        });
    });
})();
</script>
</body>
</html>