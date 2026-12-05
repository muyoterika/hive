<?php
session_start();
require_once 'db_connect.php';
require_once 'r2_storage.php';
require_once 'beestie_access.php';

$is_logged_in       = isset($_SESSION['user_id']);
$current_user_code  = $is_logged_in ? (int) ($_SESSION['user_code'] ?? 0) : 0;
$nav_username       = $is_logged_in ? (string) ($_SESSION['username'] ?? $_SESSION['first_name'] ?? 'User') : '';
$nav_role_label     = $current_user_code === 2 ? 'Keeper' : ($current_user_code === 3 ? 'Admin' : 'Seeker');
$nav_is_verified    = ($current_user_code === 3);
$nav_avatar_url     = $is_logged_in ? ($_SESSION['profile_photo_url'] ?? $_SESSION['avatar_url'] ?? '') : '';
$can_beestie        = false;
$show_verify_banner = false;
$has_uploaded_doc   = false;
$beestie_locked_msg = (isset($_GET['beestie_locked']) && $_GET['beestie_locked'] === '1');

if ($is_logged_in) {
    $act_uid = (int) $_SESSION['user_id'];
    $act_stmt = $conn->prepare("UPDATE user SET last_active_at = NOW() WHERE user_id = ?");
    $act_stmt->bind_param("i", $act_uid);
    $act_stmt->execute();
    $act_stmt->close();

    // Check Beestie access (Seekers OR Keepers with an active 'Sharer' listing)
    $can_beestie = canAccessBeestie($conn, $act_uid, $current_user_code);

    // Check live ID/COR verification status for Seekers (1) and Keepers (2)
    if (in_array($current_user_code, [1, 2], true)) {
        $v_stmt = $conn->prepare("SELECT username, is_id_verified, id_document_url FROM user WHERE user_id = ? LIMIT 1");
        $v_stmt->bind_param("i", $act_uid);
        $v_stmt->execute();
        $v_row = $v_stmt->get_result()->fetch_assoc();
        $v_stmt->close();

        if ($v_row) {
            if (!empty($v_row['username'])) {
                $nav_username = $v_row['username'];
            }
            $nav_is_verified = ((int) $v_row['is_id_verified'] === 1);
            if (!$nav_is_verified) {
                $show_verify_banner = true;
                $has_uploaded_doc   = !empty($v_row['id_document_url']);
            }
        }
    }
}

$nav_initial = $nav_username !== '' ? strtoupper(substr($nav_username, 0, 1)) : 'U';

// Standardized Property Locations (5 Condos + 2 Streets) — synced with post_listing.php & DB ENUM
$allowed_condos = [
    'El Pueblo Condominium',
    'Futura Centro',
    'Silk Residences',
    'Covent Garden',
    'Maui Oasis',
];

$allowed_streets = [
    'Anonas Street',
    'Teresa Street',
];

$allowed_locations = array_merge($allowed_condos, $allowed_streets);

// 1. FETCH FILTER OPTIONS FROM DATABASE
$housing_types   = $conn->query("SELECT type_id, housing_name FROM housing_type ORDER BY housing_name ASC")->fetch_all(MYSQLI_ASSOC);
$inclusions_list = $conn->query("SELECT inclusion_id, inclusion_name FROM inclusion ORDER BY inclusion_name ASC")->fetch_all(MYSQLI_ASSOC);
$rules_list      = $conn->query("SELECT rule_id, rule_name FROM house_rule ORDER BY rule_name ASC")->fetch_all(MYSQLI_ASSOC);

// 2. CAPTURE FILTER INPUTS ($_GET)
$property_name = isset($_GET['property_name']) && in_array(trim($_GET['property_name']), $allowed_locations, true)
    ? trim($_GET['property_name'])
    : null;
$type_id       = isset($_GET['type_id']) && $_GET['type_id'] !== '' ? (int) $_GET['type_id'] : null;
$purpose       = isset($_GET['purpose']) && in_array($_GET['purpose'], ['Lessor', 'Sharer'], true) ? $_GET['purpose'] : null;
$furnish       = isset($_GET['furnish']) && in_array($_GET['furnish'], ['Unfurnished', 'Semi-furnished', 'Furnished'], true) ? $_GET['furnish'] : null;
$min_price     = isset($_GET['min_price']) && $_GET['min_price'] !== '' ? (float) $_GET['min_price'] : null;
$max_price     = isset($_GET['max_price']) && $_GET['max_price'] !== '' ? (float) $_GET['max_price'] : null;
$min_rating    = isset($_GET['min_rating']) && $_GET['min_rating'] !== '' ? (float) $_GET['min_rating'] : null;
$selected_inc  = isset($_GET['inclusions']) && is_array($_GET['inclusions']) ? array_map('intval', $_GET['inclusions']) : [];
$selected_rule = isset($_GET['rules']) && is_array($_GET['rules']) ? array_map('intval', $_GET['rules']) : [];

// 3. BUILD DYNAMIC SQL QUERY
$sql = "
    SELECT 
        l.listing_id,
        l.title,
        l.purpose,
        l.monthly_rent,
        l.assoc_dues,
        l.furnish,
        l.no_tenant,
        l.status,
        l.is_featured,
        l.water_included,
        l.electricity_included,
        l.wifi_included,
        p.name AS property_name,
        p.address AS property_address,
        ht.housing_name,
        u.first_name AS keeper_first_name,
        u.is_id_verified,
        (SELECT lp.image_url FROM listing_photo lp WHERE lp.listing_id = l.listing_id ORDER BY lp.is_primary DESC, lp.photo_id ASC LIMIT 1) AS primary_photo,
        COALESCE(AVG(CASE WHEN r.verification_status = 'Verified' THEN r.rating END), 0) AS avg_rating,
        COUNT(DISTINCT CASE WHEN r.verification_status = 'Verified' THEN r.review_id END) AS review_count
    FROM listing l
    JOIN property p ON l.property_id = p.property_id
    JOIN housing_type ht ON p.type_id = ht.type_id
    JOIN user u ON l.keeper_id = u.user_id
    LEFT JOIN review r ON l.listing_id = r.listing_id
    WHERE l.status = 'Available'
      AND u.account_status = 'Active'
";

$params = [];
$types  = "";

if ($property_name !== null) {
    $sql .= " AND p.name = ?";
    $params[] = $property_name;
    $types .= "s";
}
if ($type_id !== null) {
    $sql .= " AND p.type_id = ?";
    $params[] = $type_id;
    $types .= "i";
}
if ($purpose !== null) {
    $sql .= " AND l.purpose = ?";
    $params[] = $purpose;
    $types .= "s";
}
if ($furnish !== null) {
    $sql .= " AND l.furnish = ?";
    $params[] = $furnish;
    $types .= "s";
}
if ($min_price !== null) {
    $sql .= " AND l.monthly_rent >= ?";
    $params[] = $min_price;
    $types .= "d";
}
if ($max_price !== null) {
    $sql .= " AND l.monthly_rent <= ?";
    $params[] = $max_price;
    $types .= "d";
}

// Match ALL selected inclusions
if (!empty($selected_inc)) {
    $placeholders = implode(',', array_fill(0, count($selected_inc), '?'));
    $sql .= " AND l.listing_id IN (
        SELECT li.listing_id 
        FROM listing_inclusion li 
        WHERE li.inclusion_id IN ($placeholders)
        GROUP BY li.listing_id 
        HAVING COUNT(DISTINCT li.inclusion_id) = ?
    )";
    foreach ($selected_inc as $inc_id) {
        $params[] = $inc_id;
        $types .= "i";
    }
    $params[] = count($selected_inc);
    $types .= "i";
}

// Match ALL selected house rules
if (!empty($selected_rule)) {
    $placeholders = implode(',', array_fill(0, count($selected_rule), '?'));
    $sql .= " AND l.listing_id IN (
        SELECT lr.listing_id 
        FROM listing_rule lr 
        WHERE lr.rule_id IN ($placeholders)
        GROUP BY lr.listing_id 
        HAVING COUNT(DISTINCT lr.rule_id) = ?
    )";
    foreach ($selected_rule as $r_id) {
        $params[] = $r_id;
        $types .= "i";
    }
    $params[] = count($selected_rule);
    $types .= "i";
}

$sql .= " GROUP BY l.listing_id";

if ($min_rating !== null && $min_rating > 0) {
    $sql .= " HAVING avg_rating >= ?";
    $params[] = $min_rating;
    $types .= "d";
}

// Featured listings first, then newest
$sql .= " ORDER BY l.is_featured DESC, l.listing_id DESC";

// Scope rule: Guests see a maximum preview of 25 listings
if (!$is_logged_in) {
    $sql .= " LIMIT 25";
}

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$listings = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Hive - Hives Hub (Listings)</title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body { margin: 0; padding: 0; font-family: Arial, sans-serif; background: #FFF6DE; color: #1f2937; }
        .hub-shell { display: flex; flex-direction: column; min-height: 100vh; min-height: 100dvh; padding: 0; gap: 0; }
        .hub-fixed-top { flex-shrink: 0; }
        .layout { display: flex; align-items: stretch; flex: 1; min-height: 0; width: 100%; }
        .sidebar { width: 260px; flex-shrink: 0; background: #FFFCF5; border-radius: 0; border: none; border-right: 1px solid #d6cbbd; display: flex; flex-direction: column; min-height: 0; }
        .sidebar-header { position: sticky; top: 0; z-index: 10; flex-shrink: 0; border-bottom: 1px solid #d6cbbd; border-radius: 0; }
        .sidebar-title-block { background: #382314; padding: 16px 20px 14px; }
        .sidebar-title-block h1 { margin: 0; font-size: 22px; line-height: 1.2; color: #FFF9E8; }
        .sidebar-title-block p { margin: 4px 0 0; font-size: 12.5px; color: #EAD7B7; }
        .sidebar-filter-bar { background: #FFF3D0; border-top: 1px solid #B8750D; padding: 10px 20px; text-align: center; }
        .sidebar-filter-bar h3 { margin: 0; font-size: 16px; color: #70420F; }
        .sidebar-form { flex: 1; min-height: 0; display: flex; flex-direction: column; overflow: hidden; padding: 0; }
        .sidebar-fields { flex: 1; min-height: 0; padding: 6px 20px 16px; }
        .sidebar-actions { flex-shrink: 0; display: flex; gap: 8px; padding: 12px 20px; border-top: 1px solid #d6cbbd; background: #FFFCF5; }
        .sidebar label { display: block; font-weight: bold; margin-top: 12px; font-size: 14px; }
        .sidebar select, .sidebar input[type="number"] { width: 100%; padding: 7px; margin-top: 4px; box-sizing: border-box; }
        .checkbox-group { max-height: 140px; overflow-y: auto; border: 1px solid #e5e7eb; padding: 8px; margin-top: 4px; border-radius: 4px; font-size: 13px; background: #fff; }
        .checkbox-group label { font-weight: normal; margin-top: 4px; display: flex; align-items: center; gap: 6px; }
        .btn { display: inline-block; padding: 9px 14px; background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312); color: #1A141A; text-decoration: none; border: 1px solid #B8750D; border-radius: 8px; font-weight: bold; cursor: pointer; text-align: center; }
        .btn:hover { filter: brightness(1.05); }
        .btn-secondary { background: #6b7280; border-color: #4b5563; color: #fff; }
        .hub-listings { flex: 1 1 0%; min-width: 0; min-height: 0; padding: 16px 44px 24px 20px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(270px, 1fr)); gap: 16px; }
        .card { background: #FFFCF5; border: 1px solid #d6cbbd; border-radius: 14px; overflow: hidden; display: flex; flex-direction: column; box-shadow: 0 2px 8px rgba(31, 41, 55, 0.05); transition: border-color 0.18s ease, box-shadow 0.18s ease; }
        .card:hover { border-color: #E59312; box-shadow: 0 8px 20px rgba(142, 89, 21, 0.12); }
        .card img { width: 100%; height: 170px; object-fit: cover; background: #e5e7eb; }
        .card-body { padding: 14px; flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .badge { display: inline-block; font-size: 11px; padding: 3px 8px; border-radius: 10px; font-weight: bold; background: #fef3c7; color: #92400e; }
        .badge-verified { background: #d1fae5; color: #065f46; }
        .price { font-size: 18px; font-weight: bold; color: #d97706; margin: 8px 0; }
        .guest-banner { background: #fffbeb; border: 1px solid #fde68a; padding: 10px 14px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; }

        /* Dismissible Verification Status Banner above Hub Listings */
        .verify-banner {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            background: #fffbeb;
            border: 1px solid #fbbf24;
            border-left: 4px solid #d97706;
            color: #78350f;
            padding: 12px 16px;
            border-radius: 8px;
            margin-bottom: 16px;
            font-size: 13.5px;
            line-height: 1.45;
        }
        .verify-banner a { color: #b45309; font-weight: bold; text-decoration: underline; }
        .verify-close-btn {
            background: none;
            border: none;
            color: #92400e;
            font-size: 20px;
            line-height: 1;
            font-weight: bold;
            cursor: pointer;
            padding: 0 4px;
            border-radius: 4px;
            flex-shrink: 0;
        }
        .verify-close-btn:hover { background: #fde68a; color: #78350f; }

        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .hub-shell { height: 100vh; height: 100dvh; overflow: hidden; }
            .layout { overflow: hidden; }
            .sidebar { height: 100%; }
            .sidebar-fields { overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable; }
            .hub-listings { height: 100%; overflow-y: auto; overscroll-behavior: contain; scrollbar-gutter: stable; }
        }

        @media (max-width: 1023px) {
            .layout { flex-direction: column; }
            .sidebar { width: 100%; border-right: none; border-bottom: 1px solid #d6cbbd; }
            .hub-listings { padding: 16px; }
        }
    </style>
</head>
<body>
<div class="hub-shell">
<header class="hub-fixed-top">
<?php include 'navbar.php'; ?>
</header>

<div class="layout">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-title-block">
                <h1>Hives Hub</h1>
                <p>Find dormitories near PUP Main.</p>
            </div>
            <div class="sidebar-filter-bar">
                <h3>Filter Hives</h3>
            </div>
        </div>
        <form method="GET" action="hives_hub.php" class="sidebar-form">
            <div class="sidebar-fields">
            <label>Building / Street Location</label>
            <select name="property_name">
                <option value="">All Locations</option>
                <optgroup label="Condominiums">
                    <?php foreach ($allowed_condos as $condo): ?>
                        <option value="<?= htmlspecialchars($condo) ?>" <?= ($property_name === $condo) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($condo) ?>
                        </option>
                    <?php endforeach; ?>
                </optgroup>
                <optgroup label="Streets">
                    <?php foreach ($allowed_streets as $street): ?>
                        <option value="<?= htmlspecialchars($street) ?>" <?= ($property_name === $street) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($street) ?>
                        </option>
                    <?php endforeach; ?>
                </optgroup>
            </select>

            <label>Housing Type</label>
            <select name="type_id">
                <option value="">All Types</option>
                <?php foreach ($housing_types as $ht): ?>
                    <?php $ht_id = (int) $ht['type_id']; ?>
                    <option value="<?= $ht_id ?>" <?= ($type_id === $ht_id) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($ht['housing_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label>Listing Purpose</label>
            <select name="purpose">
                <option value="">Any (Lessor / Sharer)</option>
                <option value="Lessor" <?= ($purpose === 'Lessor') ? 'selected' : '' ?>>Lessor (Whole Unit / Landlord)</option>
                <option value="Sharer" <?= ($purpose === 'Sharer') ? 'selected' : '' ?>>Sharer (Looking for Roommate)</option>
            </select>

            <label>Monthly Budget (₱)</label>
            <div style="display:flex; gap:6px;">
                <input type="number" name="min_price" placeholder="Min" value="<?= htmlspecialchars($_GET['min_price'] ?? '') ?>">
                <input type="number" name="max_price" placeholder="Max" value="<?= htmlspecialchars($_GET['max_price'] ?? '') ?>">
            </div>

            <label>Furnishing</label>
            <select name="furnish">
                <option value="">Any</option>
                <option value="Unfurnished" <?= ($furnish === 'Unfurnished') ? 'selected' : '' ?>>Unfurnished</option>
                <option value="Semi-furnished" <?= ($furnish === 'Semi-furnished') ? 'selected' : '' ?>>Semi-furnished</option>
                <option value="Furnished" <?= ($furnish === 'Furnished') ? 'selected' : '' ?>>Furnished</option>
            </select>

            <label>Minimum Rating</label>
            <select name="min_rating">
                <option value="">Any Rating</option>
                <option value="4" <?= ($min_rating == 4) ? 'selected' : '' ?>>4★ & above</option>
                <option value="3" <?= ($min_rating == 3) ? 'selected' : '' ?>>3★ & above</option>
            </select>

            <label>Inclusions</label>
            <div class="checkbox-group">
                <?php foreach ($inclusions_list as $inc): ?>
                    <?php $inc_id = (int) $inc['inclusion_id']; ?>
                    <label>
                        <input type="checkbox" name="inclusions[]" value="<?= $inc_id ?>"
                            <?= in_array($inc_id, $selected_inc, true) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($inc['inclusion_name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>

            <label>House Rules</label>
            <div class="checkbox-group">
                <?php foreach ($rules_list as $rule): ?>
                    <?php $rule_id = (int) $rule['rule_id']; ?>
                    <label>
                        <input type="checkbox" name="rules[]" value="<?= $rule_id ?>"
                            <?= in_array($rule_id, $selected_rule, true) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($rule['rule_name']) ?>
                    </label>
                <?php endforeach; ?>
            </div>

            </div>

            <div class="sidebar-actions">
                <button type="submit" class="btn" style="flex:1;">Apply</button>
                <a href="hives_hub.php" class="btn btn-secondary">Reset</a>
            </div>
        </form>
    </aside>

    <!-- LISTINGS GRID -->
    <main class="hub-listings">
        <?php if (!$is_logged_in): ?>
            <div class="guest-banner">
                <strong>Guest Preview Mode:</strong> You are viewing up to 25 available listings. <a href="login.php">Log in</a> or <a href="register.php">create an account</a> to view full room details, chat with Keepers, and access "Find a Beestie!".
            </div>
        <?php endif; ?>
        <?php if ($beestie_locked_msg && $current_user_code === 2): ?>
            <div class="guest-banner" style="margin-bottom:16px;">
                <strong>Beestie Finder is for Sharer Keepers:</strong> To unlock <em>Find a Beestie!</em> as a Keeper, publish at least one available room listing with Purpose set to <strong>Sharer</strong>.
                <a href="post_listing.php" style="color:#b45309; font-weight:bold; margin-left:6px;">+ Post a Sharer Room →</a>
            </div>
        <?php endif; ?>

        <?php if ($show_verify_banner): ?>
            <div class="verify-banner" id="hiveVerifyBanner" role="status">
                <div>
                    <?php if ($current_user_code === 1): ?>
                        <strong>PUP COR Verification <?= $has_uploaded_doc ? 'Pending' : 'Required' ?>:</strong>
                        <?= $has_uploaded_doc
                            ? 'Your PUP Certificate of Registration is currently awaiting administrator review. You can browse listings now, while messaging Keepers/Beesties, posting reviews, and reporting unlock once approved.'
                            : 'Please upload a valid PUP Certificate of Registration so an administrator can verify your student status and unlock messaging and reviews.' ?>
                    <?php else: ?>
                        <strong>Keeper ID Verification <?= $has_uploaded_doc ? 'Pending' : 'Required' ?>:</strong>
                        <?= $has_uploaded_doc
                            ? 'Your Valid ID is currently awaiting administrator review. Publishing room listings and messaging Seekers will unlock once approved.'
                            : 'Please upload a Valid ID so an administrator can verify your account before you publish listings.' ?>
                    <?php endif; ?>
                    <a href="settings.php">Check status in Settings</a>
                </div>
                <button type="button" class="verify-close-btn" id="dismissVerifyBanner" title="Dismiss reminder" aria-label="Dismiss verification reminder">&times;</button>
            </div>
        <?php endif; ?>

        <p style="margin-top:0;">Showing <strong><?= count($listings) ?></strong> available listing(s)</p>

        <?php if (empty($listings)): ?>
            <p>No listings matched your filter criteria. Try adjusting or resetting your filters.</p>
        <?php else: ?>
            <div class="grid">
                <?php foreach ($listings as $row): ?>
                    <?php
                        $signed_cover = !empty($row['primary_photo']) ? getR2SignedUrl($row['primary_photo'], '+60 minutes') : null;
                        $cover_src = !empty($signed_cover) ? $signed_cover : 'https://via.placeholder.com/400x220?text=Hive+Room';
                    ?>
                    <div class="card">
                        <img src="<?= htmlspecialchars($cover_src) ?>" alt="Room Photo">
                        <div class="card-body">
                            <div>
                                <span class="badge"><?= htmlspecialchars($row['purpose']) ?></span>
                                <span class="badge" style="background:#e0e7ff; color:#3730a3;"><?= htmlspecialchars($row['housing_name']) ?></span>
                                <?php if ($row['is_id_verified']): ?>
                                    <span class="badge badge-verified">Verified Keeper</span>
                                <?php endif; ?>

                                <h3 style="margin:8px 0 4px;"><?= htmlspecialchars($row['title']) ?></h3>
                                <div style="font-size:13px; color:#4b5563;">
                                    <?= htmlspecialchars($row['property_name']) ?> — <?= htmlspecialchars($row['property_address']) ?>
                                </div>
                                <div class="price">₱<?= number_format($row['monthly_rent'], 2) ?> <span style="font-size:12px; color:#6b7280; font-weight:normal;">/ mo</span></div>
                                <div style="font-size:12px; color:#6b7280;">
                                    Rating: <?= $row['review_count'] > 0 ? number_format($row['avg_rating'], 1) . " ★ ({$row['review_count']})" : "No reviews yet" ?>
                                </div>
                            </div>

                            <div style="margin-top:12px;">
                                <?php if ($is_logged_in): ?>
                                    <a href="room_details.php?id=<?= (int)$row['listing_id'] ?>" class="btn" style="width:100%; box-sizing:border-box;">View Room Details</a>
                                <?php else: ?>
                                    <a href="login.php" class="btn btn-secondary" style="width:100%; box-sizing:border-box;">Log in to View Details</a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <?php $buzzbot_docked = true; include 'chatbot_widget.php'; ?>
</div>
</div>

<?php if ($show_verify_banner): ?>
<script>
(function() {
    var banner  = document.getElementById('hiveVerifyBanner');
    var closeBtn = document.getElementById('dismissVerifyBanner');
    var key     = 'hive_dismiss_verify_banner_<?= (int)$_SESSION['user_id'] ?>';

    if (banner && sessionStorage.getItem(key) === '1') {
        banner.style.display = 'none';
    }
    if (closeBtn && banner) {
        closeBtn.addEventListener('click', function() {
            banner.style.display = 'none';
            sessionStorage.setItem(key, '1');
        });
    }
})();
</script>
<?php endif; ?>

</body>
</html>