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
$act_stmt = $conn->prepare("UPDATE user SET last_active_at = NOW() WHERE user_id = ?");
$act_stmt->bind_param("i", $keeper_id);
$act_stmt->execute();
$act_stmt->close();

$message = "";
$error   = "";

// Fetch housing types for auto-assigned UI display
$housing_types = $conn->query("SELECT type_id, housing_name FROM housing_type ORDER BY type_id ASC")->fetch_all(MYSQLI_ASSOC);

// Standardized Property Locations (5 Condos + 2 Streets) — synced with post_listing.php & DB ENUM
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

// 2. HANDLE POST ACTIONS (Quick Status Toggle, Edit Listing + Photo Upload, Photo Delete, Set Primary)
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action     = $_POST['action'] ?? '';
    $listing_id = (int) ($_POST['listing_id'] ?? 0);

    // Verify ownership before making any changes
    $own_stmt = $conn->prepare("SELECT status, property_id FROM listing WHERE listing_id = ? AND keeper_id = ?");
    $own_stmt->bind_param("ii", $listing_id, $keeper_id);
    $own_stmt->execute();
    $owned_listing = $own_stmt->get_result()->fetch_assoc();
    $own_stmt->close();

    if (!$owned_listing) {
        $error = "Listing not found or you do not have permission to modify it.";
    } elseif ($owned_listing['status'] === 'Taken Down') {
        $error = "This listing was taken down by an Admin and cannot be modified.";
    } else {
        // ACTION A: Quick Status Update ('Available', 'Occupied', 'Removed')
        if ($action === 'update_status') {
            $new_status       = trim($_POST['new_status'] ?? '');
            $allowed_statuses = ['Available', 'Occupied', 'Removed'];

            if (!in_array($new_status, $allowed_statuses, true)) {
                $error = "Invalid listing status selected.";
            } else {
                $upd_stmt = $conn->prepare("UPDATE listing SET status = ? WHERE listing_id = ? AND keeper_id = ?");
                $upd_stmt->bind_param("sii", $new_status, $listing_id, $keeper_id);
                if ($upd_stmt->execute()) {
                    $message = "Listing status updated to '{$new_status}'.";
                } else {
                    $error = "Failed to update listing status.";
                }
                $upd_stmt->close();
            }
        }

        // ACTION B: Edit Listing Details, Standardized Location & Upload Additional R2 Photos
        if ($action === 'edit_listing') {
            $property_name        = trim($_POST['property_name'] ?? '');
            $location_meta        = $allowed_locations[$property_name] ?? null;
            $address              = $location_meta['address'] ?? '';
            $type_id              = (int) ($location_meta['type_id'] ?? 0);

            $title                = trim($_POST['title'] ?? '');
            $purpose              = trim($_POST['purpose'] ?? 'Lessor');
            $furnish              = trim($_POST['furnish'] ?? 'Semi-furnished');
            $monthly_rent         = (float) ($_POST['monthly_rent'] ?? 0);
            $assoc_dues           = (float) ($_POST['assoc_dues'] ?? 0);
            $advance_months       = (int) ($_POST['advance_months'] ?? 1);
            $deposit_months       = (int) ($_POST['deposit_months'] ?? 1);
            $no_tenant            = (int) ($_POST['no_tenant'] ?? 1);
            $water_included       = isset($_POST['water_included']) ? 1 : 0;
            $electricity_included = isset($_POST['electricity_included']) ? 1 : 0;
            $wifi_included        = isset($_POST['wifi_included']) ? 1 : 0;
            $is_long_term         = isset($_POST['is_long_term']) ? 1 : 0;
            $description          = trim($_POST['description'] ?? '');

            $valid_purposes = ['Lessor', 'Sharer'];
            $valid_furnish  = ['Unfurnished', 'Semi-furnished', 'Furnished'];

            if ($title === '' || $monthly_rent <= 0 || $no_tenant < 1) {
                $error = "Title, Monthly Rent, and Max Tenants are required.";
            } elseif (!array_key_exists($property_name, $allowed_locations) || $type_id <= 0) {
                $error = "Please select a valid Condo or Street location from the dropdown.";
            } elseif (!in_array($purpose, $valid_purposes, true) || !in_array($furnish, $valid_furnish, true)) {
                $error = "Invalid purpose or furnishing value.";
            } else {
                // Validate any newly attached photos before touching DB
                $valid_new_files = [];
                if (isset($_FILES['new_photos']) && !empty($_FILES['new_photos']['name'][0])) {
                    $allowed_ext   = ['jpg', 'jpeg', 'png', 'webp'];
                    $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
                    $total_files   = count($_FILES['new_photos']['name']);
                    $finfo         = finfo_open(FILEINFO_MIME_TYPE);

                    for ($i = 0; $i < $total_files; $i++) {
                        if ($_FILES['new_photos']['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                        if ($_FILES['new_photos']['error'][$i] !== UPLOAD_ERR_OK) {
                            $error = "Error uploading new photo #" . ($i + 1) . ".";
                            break;
                        }

                        $ext       = strtolower(pathinfo($_FILES['new_photos']['name'][$i], PATHINFO_EXTENSION));
                        $mime_type = finfo_file($finfo, $_FILES['new_photos']['tmp_name'][$i]);

                        if (!in_array($ext, $allowed_ext, true) || !in_array($mime_type, $allowed_mimes, true)) {
                            $error = "Invalid format for '{$_FILES['new_photos']['name'][$i]}'. Use JPG, PNG, or WEBP.";
                            break;
                        }
                        if ($_FILES['new_photos']['size'][$i] > 5 * 1024 * 1024) {
                            $error = "Image '{$_FILES['new_photos']['name'][$i]}' exceeds 5MB.";
                            break;
                        }

                        $valid_new_files[] = [
                            'tmp_name' => $_FILES['new_photos']['tmp_name'][$i],
                            'ext'      => $ext,
                            'mime'     => $mime_type
                        ];
                    }
                    finfo_close($finfo);
                }

                if ($error === '') {
                    $conn->begin_transaction();
                    $uploaded_keys = [];

                    try {
                        // Resolve canonical `property_id` for the selected (name, type_id)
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
                            $target_property_id = (int) $existing_prop['property_id'];
                        } else {
                            $stmt_prop = $conn->prepare("
                                INSERT INTO property (type_id, name, address)
                                VALUES (?, ?, ?)
                            ");
                            $stmt_prop->bind_param("iss", $type_id, $property_name, $address);
                            $stmt_prop->execute();
                            $target_property_id = (int) $conn->insert_id;
                            $stmt_prop->close();
                        }

                        $edit_stmt = $conn->prepare("
                            UPDATE listing SET
                                property_id = ?,
                                title = ?,
                                purpose = ?,
                                furnish = ?,
                                monthly_rent = ?,
                                assoc_dues = ?,
                                advance_months = ?,
                                deposit_months = ?,
                                no_tenant = ?,
                                water_included = ?,
                                electricity_included = ?,
                                wifi_included = ?,
                                is_long_term = ?,
                                description = ?
                            WHERE listing_id = ? AND keeper_id = ?
                        ");
                        $edit_stmt->bind_param(
                            "isssddiiiiiiisii",
                            $target_property_id,
                            $title, $purpose, $furnish,
                            $monthly_rent, $assoc_dues,
                            $advance_months, $deposit_months, $no_tenant,
                            $water_included, $electricity_included, $wifi_included, $is_long_term,
                            $description, $listing_id, $keeper_id
                        );
                        $edit_stmt->execute();
                        $edit_stmt->close();

                        if (!empty($valid_new_files)) {
                            // Check if listing currently has any primary photo
                            $chk_stmt = $conn->prepare("SELECT COUNT(*) AS cnt FROM listing_photo WHERE listing_id = ? AND is_primary = 1");
                            $chk_stmt->bind_param("i", $listing_id);
                            $chk_stmt->execute();
                            $has_primary = ((int)$chk_stmt->get_result()->fetch_assoc()['cnt']) > 0;
                            $chk_stmt->close();

                            $stmt_photo = $conn->prepare("
                                INSERT INTO listing_photo (listing_id, image_url, is_primary)
                                VALUES (?, ?, ?)
                            ");

                            foreach ($valid_new_files as $idx => $file) {
                                $r2_key = uploadToR2($file['tmp_name'], 'listings', $file['ext'], $file['mime']);
                                if ($r2_key === false) {
                                    throw new Exception("Failed to upload new photo #" . ($idx + 1) . " to cloud storage.");
                                }
                                $uploaded_keys[] = $r2_key;

                                $is_primary = (!$has_primary && $idx === 0) ? 1 : 0;
                                $stmt_photo->bind_param("isi", $listing_id, $r2_key, $is_primary);
                                $stmt_photo->execute();
                            }
                            $stmt_photo->close();
                        }

                        $conn->commit();
                        $added_note = !empty($uploaded_keys) ? " (" . count($uploaded_keys) . " new photo(s) uploaded)" : "";
                        $message = "Listing #{$listing_id} updated successfully{$added_note}.";
                    } catch (Exception $e) {
                        $conn->rollback();
                        foreach ($uploaded_keys as $key) {
                            deleteFromR2($key);
                        }
                        $error = "Failed to save listing changes: " . $e->getMessage();
                    }
                }
            }
        }

        // ACTION C: Set a Photo as Primary Cover
        if ($action === 'set_primary_photo') {
            $photo_id = (int) ($_POST['photo_id'] ?? 0);

            $p_stmt = $conn->prepare("SELECT photo_id FROM listing_photo WHERE photo_id = ? AND listing_id = ?");
            $p_stmt->bind_param("ii", $photo_id, $listing_id);
            $p_stmt->execute();
            $target_photo = $p_stmt->get_result()->fetch_assoc();
            $p_stmt->close();

            if (!$target_photo) {
                $error = "Photo not found for this listing.";
            } else {
                $conn->begin_transaction();
                try {
                    $reset_stmt = $conn->prepare("UPDATE listing_photo SET is_primary = 0 WHERE listing_id = ?");
                    $reset_stmt->bind_param("i", $listing_id);
                    $reset_stmt->execute();
                    $reset_stmt->close();

                    $set_stmt = $conn->prepare("UPDATE listing_photo SET is_primary = 1 WHERE photo_id = ? AND listing_id = ?");
                    $set_stmt->bind_param("ii", $photo_id, $listing_id);
                    $set_stmt->execute();
                    $set_stmt->close();

                    $conn->commit();
                    $message = "Cover photo updated.";
                } catch (Exception $e) {
                    $conn->rollback();
                    $error = "Failed to update cover photo.";
                }
            }
        }

        // ACTION D: Delete a Photo (DB + Cloudflare R2 Cleanup)
        if ($action === 'delete_photo') {
            $photo_id = (int) ($_POST['photo_id'] ?? 0);

            $cnt_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM listing_photo WHERE listing_id = ?");
            $cnt_stmt->bind_param("i", $listing_id);
            $cnt_stmt->execute();
            $photo_count = (int) $cnt_stmt->get_result()->fetch_assoc()['total'];
            $cnt_stmt->close();

            if ($photo_count <= 1) {
                $error = "A listing must keep at least one photo. Upload a new photo before deleting this one.";
            } else {
                $p_stmt = $conn->prepare("SELECT image_url, is_primary FROM listing_photo WHERE photo_id = ? AND listing_id = ?");
                $p_stmt->bind_param("ii", $photo_id, $listing_id);
                $p_stmt->execute();
                $target_photo = $p_stmt->get_result()->fetch_assoc();
                $p_stmt->close();

                if (!$target_photo) {
                    $error = "Photo not found for this listing.";
                } else {
                    $del_stmt = $conn->prepare("DELETE FROM listing_photo WHERE photo_id = ? AND listing_id = ?");
                    $del_stmt->bind_param("ii", $photo_id, $listing_id);

                    if ($del_stmt->execute()) {
                        $del_stmt->close();
                        // Remove object from Cloudflare R2 (or local fallback if legacy)
                        deleteFromR2($target_photo['image_url']);

                        // If deleted photo was primary, promote the earliest remaining photo
                        if ((int)$target_photo['is_primary'] === 1) {
                            $promo_stmt = $conn->prepare("
                                UPDATE listing_photo 
                                SET is_primary = 1 
                                WHERE listing_id = ? 
                                ORDER BY photo_id ASC 
                                LIMIT 1
                            ");
                            $promo_stmt->bind_param("i", $listing_id);
                            $promo_stmt->execute();
                            $promo_stmt->close();
                        }
                        $message = "Photo deleted.";
                    } else {
                        $del_stmt->close();
                        $error = "Failed to delete photo.";
                    }
                }
            }
        }
    }
}

// 3. FETCH ALL LISTINGS OWNED BY THIS KEEPER (with Property, Primary Photo, & Review Stats)
$sql = "
    SELECT 
        l.*,
        p.name AS property_name,
        p.address AS property_address,
        ht.housing_name,
        (SELECT lp.image_url FROM listing_photo lp WHERE lp.listing_id = l.listing_id ORDER BY lp.is_primary DESC, lp.photo_id ASC LIMIT 1) AS cover_photo,
        (SELECT COUNT(*) FROM review r WHERE r.listing_id = l.listing_id AND r.verification_status = 'Verified') AS verified_review_count,
        (SELECT ROUND(AVG(r.rating), 1) FROM review r WHERE r.listing_id = l.listing_id AND r.verification_status = 'Verified') AS avg_rating
    FROM listing l
    JOIN property p ON l.property_id = p.property_id
    JOIN housing_type ht ON p.type_id = ht.type_id
    WHERE l.keeper_id = ?
    ORDER BY l.created_at DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $keeper_id);
$stmt->execute();
$my_listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();

// Check if Keeper clicked "Edit" on a specific listing (?edit=ID)
$edit_id        = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
$editing_item   = null;
$editing_photos = [];

if ($edit_id > 0) {
    foreach ($my_listings as $item) {
        if ((int)$item['listing_id'] === $edit_id && $item['status'] !== 'Taken Down') {
            $editing_item = $item;
            break;
        }
    }

    if ($editing_item) {
        $ep_stmt = $conn->prepare("
            SELECT photo_id, image_url, is_primary 
            FROM listing_photo 
            WHERE listing_id = ? 
            ORDER BY is_primary DESC, photo_id ASC
        ");
        $ep_stmt->bind_param("i", $edit_id);
        $ep_stmt->execute();
        $editing_photos = $ep_stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $ep_stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hive - My Property Listings</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { font-family: Arial, sans-serif; margin: 0; padding: 0; background: #FFF6DE; color: #1A141A; }
        .hub-shell { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; }
        .hub-fixed-top { flex-shrink: 0; }
        .hub-workspace { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .listings-pane { flex: 1 1 0%; min-width: 0; min-height: 0; display: flex; flex-direction: column; }

        /* Full-width crisp white hexagonal header band */
        .listings-header-band {
            width: 100%;
            flex-shrink: 0;
            background-color: #ffffff;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='56' height='97' viewBox='0 0 56 97'%3E%3Cpath fill='none' stroke='%23E5A93C' stroke-opacity='0.18' stroke-width='1.2' d='M28 0 L56 16.17 L56 48.5 L28 64.67 L0 48.5 L0 16.17 Z M28 64.67 L28 97'/%3E%3C/svg%3E");
            background-repeat: repeat;
            background-size: 56px 97px;
            border-bottom: 1px solid rgba(58, 37, 16, 0.12);
            padding: 16px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 14px;
        }
        .listings-header-band h1 { margin: 0; font-size: 26px; font-weight: 800; color: #1A141A; line-height: 1.2; }
        .listings-header-band p { margin: 3px 0 0; font-size: 13.5px; color: #5A5248; }

        .btn-post-pill {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 9999px;
            border: 1px solid #B8750D;
            background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
            color: #1A141A;
            text-decoration: none;
            padding: 10px 24px;
            font-weight: 700;
            font-size: 14px;
            box-shadow: 0 2px 10px rgba(229, 147, 18, 0.28);
            transition: filter 0.2s ease;
            white-space: nowrap;
        }
        .btn-post-pill:hover { filter: brightness(1.05); }

        .listings-scroll { flex: 1; min-height: 0; padding: 20px 24px 96px; }
        .btn-primary {
            display: inline-flex; align-items: center; justify-content: center;
            background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
            color: #1A141A; text-decoration: none; padding: 10px 18px; border-radius: 10px;
            font-weight: bold; font-size: 14px; border: 1px solid #B8750D; cursor: pointer;
        }
        .btn-primary:hover { filter: brightness(1.05); }
        .alert-success { background: #d1fae5; color: #065f46; padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; border: 1px solid #a7f3d0; font-size: 13.5px; }
        .alert-error { background: #fee2e2; color: #991b1b; padding: 12px 14px; border-radius: 10px; margin-bottom: 16px; border: 1px solid #fecaca; font-size: 13.5px; }

        /* Listing Cards */
        .listing-card {
            width: 100%;
            display: flex;
            align-items: stretch;
            justify-content: space-between;
            background: #FFFDF7;
            border: 1px solid rgba(58, 37, 16, 0.14);
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 16px;
            box-shadow: 0 6px 20px rgba(66, 55, 56, 0.06);
        }
        .listing-thumb-wrap {
            width: 260px;
            min-height: 185px;
            flex-shrink: 0;
            background: #FCEEC7;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
        }
        .listing-thumb-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        .listing-details-col {
            flex: 1;
            min-width: 0;
            padding: 18px 24px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: bold; }
        .status-Available { background: #d1fae5; color: #065f46; }
        .status-Occupied { background: #fef3c7; color: #92400e; }
        .status-Removed { background: #e5e7eb; color: #374151; }
        .status-Taken { background: #fee2e2; color: #991b1b; }
        .meta { font-size: 13px; color: #5A5248; margin: 6px 0; }
        .actions-col {
            width: 250px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 8px;
            border-left: 1px solid rgba(58, 37, 16, 0.1);
            padding: 16px 20px;
            background: rgba(255, 249, 232, 0.35);
        }
        .actions-col select, .actions-col button, .actions-col a {
            width: 100%;
            padding: 9px 16px;
            border-radius: 9999px;
            font-size: 13px;
            text-align: center;
            box-sizing: border-box;
        }
        .btn-outline { border: 1px solid #D3AF85; background: #fff; color: #423738; text-decoration: none; font-weight: bold; }
        .btn-outline:hover { background: #FFF3D0; color: #8E5915; }
        .btn-dark { background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312); color: #1A141A; border: 1px solid #B8750D; cursor: pointer; font-weight: bold; }
        .btn-dark:hover { filter: brightness(1.05); }

        /* Edit Panel */
        .edit-panel { background: #FFFDF7; border: 2px solid #E59312; border-radius: 16px; padding: 20px; margin-bottom: 24px; box-shadow: 0 8px 24px rgba(66, 55, 56, 0.08); }
        .grid-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .grid-3 { display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 14px; }
        label { display: block; font-size: 13px; font-weight: bold; margin-top: 10px; margin-bottom: 4px; color: #423738; }
        input[type="text"], input[type="number"], select, textarea { width: 100%; padding: 8px 10px; border: 1px solid rgba(211, 175, 133, 0.65); border-radius: 10px; box-sizing: border-box; background: #fff; font-family: inherit; }
        input[readonly], select:disabled { background: #f3efe6; color: #5A5248; cursor: not-allowed; }
        .checkbox-row { display: flex; gap: 18px; flex-wrap: wrap; margin-top: 12px; }
        .checkbox-row label { font-weight: normal; display: flex; align-items: center; gap: 6px; margin: 0; }

        /* Photo Manager Grid inside Edit Panel */
        .photo-manager { margin-top: 18px; padding-top: 16px; border-top: 1px solid rgba(211, 175, 133, 0.45); }
        .photo-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 12px; margin-top: 10px; }
        .photo-tile { border: 1px solid #D3AF85; border-radius: 10px; padding: 8px; background: #fff; display: flex; flex-direction: column; gap: 6px; }
        .photo-tile img { width: 100%; height: 115px; object-fit: cover; border-radius: 6px; background: #e5e7eb; }
        .photo-badge { font-size: 11px; font-weight: bold; color: #065f46; background: #d1fae5; padding: 2px 6px; border-radius: 4px; text-align: center; }
        .btn-mini { width: 100%; padding: 5px; font-size: 12px; border-radius: 6px; border: 1px solid #D3AF85; background: #fff; cursor: pointer; font-weight: bold; }
        .btn-mini:hover { background: #FFF3D0; }
        .btn-mini-danger { border-color: #fca5a5; background: #fef2f2; color: #991b1b; }
        .btn-mini-danger:hover { background: #fee2e2; }
        .btn-mini-danger:disabled { opacity: 0.45; cursor: not-allowed; }

        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .hub-shell { height: 100vh; height: 100dvh; overflow: hidden; }
            .hub-workspace { overflow: hidden; }
            .listings-scroll { overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable; }
        }
        @media (max-width: 1023px) {
            .listings-header-band { padding: 14px 16px; }
            .listings-scroll { padding: 16px 16px 88px; }
            .listing-card { flex-direction: column; }
            .listing-thumb-wrap { width: 100%; height: 200px; min-height: 200px; }
            .listing-details-col { padding: 16px 18px; }
            .actions-col { width: 100%; border-left: none; border-top: 1px solid rgba(58, 37, 16, 0.1); padding: 14px 18px; }
            .grid-2, .grid-3 { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>

<div class="hub-shell">
<header class="hub-fixed-top">
<?php include 'navbar.php'; ?>
</header>

<div class="hub-workspace">
<main class="listings-pane">
    <div class="listings-header-band">
        <div>
            <h1>My Property Listings (<?= count($my_listings) ?>)</h1>
            <p>Review and manage the rooms you posted.</p>
        </div>
        <a href="post_listing.php" class="btn-post-pill">+ Post a New Room</a>
    </div>

    <div class="listings-scroll">

    <?php if ($message): ?>
        <div class="alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- EDIT FORM (Appears when ?edit=listing_id is clicked) -->
    <?php if ($editing_item): ?>
        <?php $selected_prop_name = $_POST['property_name'] ?? $editing_item['property_name']; ?>
        <div class="edit-panel">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3 style="margin:0;">Editing: <?= htmlspecialchars($editing_item['title']) ?></h3>
                <a href="my_listings.php" style="color:#6b7280; font-size:13px;">Cancel Edit ✕</a>
            </div>

            <form id="editListingForm" method="POST" action="my_listings.php?edit=<?= (int)$editing_item['listing_id'] ?>" enctype="multipart/form-data">
                <input type="hidden" name="action" value="edit_listing">
                <input type="hidden" name="listing_id" value="<?= (int)$editing_item['listing_id'] ?>">

                <div class="grid-2">
                    <div>
                        <label>Property / Street Location *</label>
                        <select name="property_name" id="editPropertySelect" required onchange="syncEditLocationFields()">
                            <option value="">-- Select Building or Street --</option>
                            <optgroup label="Condominiums">
                                <?php foreach ($allowed_condos as $locName => $locMeta): ?>
                                    <option value="<?= htmlspecialchars($locName) ?>"
                                            data-address="<?= htmlspecialchars($locMeta['address']) ?>"
                                            data-type="<?= (int) $locMeta['type_id'] ?>"
                                            <?= ($selected_prop_name === $locName) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($locName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                            <optgroup label="Streets">
                                <?php foreach ($allowed_streets as $locName => $locMeta): ?>
                                    <option value="<?= htmlspecialchars($locName) ?>"
                                            data-address="<?= htmlspecialchars($locMeta['address']) ?>"
                                            data-type="<?= (int) $locMeta['type_id'] ?>"
                                            <?= ($selected_prop_name === $locName) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($locName) ?>
                                    </option>
                                <?php endforeach; ?>
                            </optgroup>
                        </select>
                    </div>
                    <div>
                        <label>Housing Type (Auto-assigned)</label>
                        <select id="editHousingTypeSelect" disabled>
                            <option value="">-- Auto-filled from location --</option>
                            <?php foreach ($housing_types as $ht): ?>
                                <?php $ht_id = (int) $ht['type_id']; ?>
                                <option value="<?= $ht_id ?>">
                                    <?= htmlspecialchars($ht['housing_name']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <label>Standardized Address</label>
                <input type="text" id="editAddressPreview" readonly value="<?= htmlspecialchars($editing_item['property_address']) ?>">

                <label>Listing Title *</label>
                <input type="text" name="title" value="<?= htmlspecialchars($editing_item['title']) ?>" required>

                <div class="grid-3">
                    <div>
                        <label>Purpose *</label>
                        <select name="purpose">
                            <option value="Lessor" <?= $editing_item['purpose'] === 'Lessor' ? 'selected' : '' ?>>Lessor</option>
                            <option value="Sharer" <?= $editing_item['purpose'] === 'Sharer' ? 'selected' : '' ?>>Sharer</option>
                        </select>
                    </div>
                    <div>
                        <label>Furnishing *</label>
                        <select name="furnish">
                            <option value="Unfurnished" <?= $editing_item['furnish'] === 'Unfurnished' ? 'selected' : '' ?>>Unfurnished</option>
                            <option value="Semi-furnished" <?= $editing_item['furnish'] === 'Semi-furnished' ? 'selected' : '' ?>>Semi-furnished</option>
                            <option value="Furnished" <?= $editing_item['furnish'] === 'Furnished' ? 'selected' : '' ?>>Furnished</option>
                        </select>
                    </div>
                    <div>
                        <label>Max Tenants *</label>
                        <input type="number" name="no_tenant" min="1" value="<?= (int)$editing_item['no_tenant'] ?>" required>
                    </div>
                </div>

                <div class="grid-2">
                    <div>
                        <label>Monthly Rent (₱) *</label>
                        <input type="number" name="monthly_rent" min="500" step="50" value="<?= htmlspecialchars($editing_item['monthly_rent']) ?>" required>
                    </div>
                    <div>
                        <label>Association Dues (₱)</label>
                        <input type="number" name="assoc_dues" min="0" step="50" value="<?= htmlspecialchars($editing_item['assoc_dues']) ?>">
                    </div>
                </div>

                <div class="grid-2">
                    <div>
                        <label>Advance Payment (Months)</label>
                        <input type="number" name="advance_months" min="0" max="12" value="<?= (int)$editing_item['advance_months'] ?>">
                    </div>
                    <div>
                        <label>Security Deposit (Months)</label>
                        <input type="number" name="deposit_months" min="0" max="12" value="<?= (int)$editing_item['deposit_months'] ?>">
                    </div>
                </div>

                <div class="checkbox-row">
                    <label><input type="checkbox" name="water_included" value="1" <?= $editing_item['water_included'] ? 'checked' : '' ?>> Water Included</label>
                    <label><input type="checkbox" name="electricity_included" value="1" <?= $editing_item['electricity_included'] ? 'checked' : '' ?>> Electricity Included</label>
                    <label><input type="checkbox" name="wifi_included" value="1" <?= $editing_item['wifi_included'] ? 'checked' : '' ?>> Wi-Fi Included</label>
                    <label><input type="checkbox" name="is_long_term" value="1" <?= $editing_item['is_long_term'] ? 'checked' : '' ?>> Long-Term Stay</label>
                </div>

                <label>Description</label>
                <textarea name="description" rows="3"><?= htmlspecialchars($editing_item['description']) ?></textarea>

                <label style="margin-top:14px;">Add More Room Photos (Optional — JPG, PNG, WEBP, max 5MB each)</label>
                <input type="file" name="new_photos[]" accept=".jpg,.jpeg,.png,.webp" multiple>
            </form>

            <!-- EXISTING PHOTOS MANAGER -->
            <div class="photo-manager">
                <strong style="font-size:14px;">Current Room Photos (<?= count($editing_photos) ?>)</strong>
                <?php if (empty($editing_photos)): ?>
                    <p style="font-size:13px; color:#6b7280; margin:6px 0 0;">No photos uploaded yet. Use the file picker above to add photos.</p>
                <?php else: ?>
                    <div class="photo-grid">
                        <?php foreach ($editing_photos as $ep): ?>
                            <?php
                                $signed_ep = getR2SignedUrl($ep['image_url'], '+60 minutes');
                                $ep_src    = !empty($signed_ep) ? $signed_ep : 'https://via.placeholder.com/170x115?text=Unavailable';
                            ?>
                            <div class="photo-tile">
                                <img src="<?= htmlspecialchars($ep_src) ?>" alt="Room Photo">

                                <?php if ((int)$ep['is_primary'] === 1): ?>
                                    <span class="photo-badge">★ Primary Cover</span>
                                <?php else: ?>
                                    <form method="POST" action="my_listings.php?edit=<?= (int)$editing_item['listing_id'] ?>" style="margin:0;">
                                        <input type="hidden" name="action" value="set_primary_photo">
                                        <input type="hidden" name="listing_id" value="<?= (int)$editing_item['listing_id'] ?>">
                                        <input type="hidden" name="photo_id" value="<?= (int)$ep['photo_id'] ?>">
                                        <button type="submit" class="btn-mini">Set as Cover</button>
                                    </form>
                                <?php endif; ?>

                                <form method="POST" action="my_listings.php?edit=<?= (int)$editing_item['listing_id'] ?>" style="margin:0;" onsubmit="return confirm('Delete this photo permanently?');">
                                    <input type="hidden" name="action" value="delete_photo">
                                    <input type="hidden" name="listing_id" value="<?= (int)$editing_item['listing_id'] ?>">
                                    <input type="hidden" name="photo_id" value="<?= (int)$ep['photo_id'] ?>">
                                    <button type="submit" class="btn-mini btn-mini-danger" <?= count($editing_photos) <= 1 ? 'disabled title="At least one photo is required"' : '' ?>>
                                        Delete Photo
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            <button type="submit" form="editListingForm" class="btn-primary" style="margin-top:20px; width:100%;">Save Changes</button>
        </div>
    <?php endif; ?>

    <!-- LISTINGS FEED -->
    <?php if (empty($my_listings)): ?>
        <div style="background:#fff; padding:32px; text-align:center; border-radius:8px; border:1px solid #e5e7eb;">
            <p style="color:#4b5563; margin-bottom:16px;">You haven't posted any rooms or bedspaces yet.</p>
            <a href="post_listing.php" class="btn-primary">Create Your First Listing</a>
        </div>
    <?php else: ?>
        <?php foreach ($my_listings as $row): ?>
            <?php
                $signed_cover = !empty($row['cover_photo']) ? getR2SignedUrl($row['cover_photo'], '+60 minutes') : null;
                $photo = !empty($signed_cover) ? $signed_cover : null;
                $status_class = ($row['status'] === 'Taken Down') ? 'status-Taken' : 'status-' . $row['status'];
            ?>
            <div class="listing-card">
                <div class="listing-thumb-wrap">
                    <?php if ($photo): ?>
                        <img src="<?= htmlspecialchars($photo) ?>" alt="Room Cover">
                    <?php else: ?>
                        <svg width="64" height="64" viewBox="0 0 24 24" fill="none" stroke="#8E5915" stroke-opacity="0.35" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M6 22V4a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v18Z"/>
                            <path d="M6 12H4a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2h2"/>
                            <path d="M18 9h2a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2h-2"/>
                            <path d="M10 6h4"/><path d="M10 10h4"/><path d="M10 14h4"/><path d="M10 18h4"/>
                        </svg>
                    <?php endif; ?>
                </div>

                <div class="listing-details-col">
                    <span class="badge <?= $status_class ?>"><?= htmlspecialchars($row['status']) ?></span>
                    <span style="font-size:12px; color:#6b7280; margin-left:6px;">
                        <?= htmlspecialchars($row['housing_name']) ?> • <?= htmlspecialchars($row['purpose']) ?> • <?= htmlspecialchars($row['furnish']) ?>
                    </span>

                    <h3 style="margin:6px 0 4px 0;"><?= htmlspecialchars($row['title']) ?></h3>
                    <div class="meta"><strong><?= htmlspecialchars($row['property_name']) ?></strong> — <?= htmlspecialchars($row['property_address']) ?></div>
                    <div style="font-size:16px; font-weight:bold; color:#d97706; margin:6px 0;">
                        ₱<?= number_format((float)$row['monthly_rent'], 2) ?> <span style="font-size:12px; font-weight:normal; color:#4b5563;">/ month</span>
                        <?php if ((float)$row['assoc_dues'] > 0): ?>
                            <span style="font-size:12px; font-weight:normal; color:#6b7280;">(+ ₱<?= number_format((float)$row['assoc_dues'], 2) ?> dues)</span>
                        <?php endif; ?>
                    </div>
                    <div class="meta">
                        Max Tenants: <strong><?= (int)$row['no_tenant'] ?></strong> • 
                        Rating: <strong><?= $row['avg_rating'] ? $row['avg_rating'] . ' ★ (' . $row['verified_review_count'] . ' verified)' : 'No verified reviews yet' ?></strong>
                    </div>
                </div>

                <div class="actions-col">
                    <a href="room_details.php?id=<?= (int)$row['listing_id'] ?>" class="btn-outline">View Public Page</a>

                    <?php if ($row['status'] !== 'Taken Down'): ?>
                        <a href="my_listings.php?edit=<?= (int)$row['listing_id'] ?>" class="btn-outline">Edit Details & Photos</a>

                        <form method="POST" style="margin:0;">
                            <input type="hidden" name="action" value="update_status">
                            <input type="hidden" name="listing_id" value="<?= (int)$row['listing_id'] ?>">
                            <select name="new_status" style="margin-bottom:6px;">
                                <option value="Available" <?= $row['status'] === 'Available' ? 'selected' : '' ?>>Available</option>
                                <option value="Occupied" <?= $row['status'] === 'Occupied' ? 'selected' : '' ?>>Occupied</option>
                                <option value="Removed" <?= $row['status'] === 'Removed' ? 'selected' : '' ?>>Removed (Archive)</option>
                            </select>
                            <button type="submit" class="btn-dark">Update Status</button>
                        </form>
                    <?php else: ?>
                        <div style="font-size:12px; color:#991b1b; text-align:center;">
                            Locked by Admin moderation.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
    </div>
</main>

<?php $buzzbot_docked = true; include 'chatbot_widget.php'; ?>
</div>
</div>

<script>
function syncEditLocationFields() {
    const select = document.getElementById('editPropertySelect');
    const preview = document.getElementById('editAddressPreview');
    const housingSelect = document.getElementById('editHousingTypeSelect');
    if (!select) return;

    const selectedOption = select.options[select.selectedIndex];
    preview.value = selectedOption ? (selectedOption.getAttribute('data-address') || '') : '';
    housingSelect.value = selectedOption ? (selectedOption.getAttribute('data-type') || '') : '';
}
syncEditLocationFields();
</script>
</body>
</html>