<?php
// Shared top navigation bar for Hives Hub, Find a Beestie!, and Messages.
$nav_active_page = basename($_SERVER['PHP_SELF'] ?? '');
$nav_logged_in   = isset($_SESSION['user_id']);
$nav_user_id     = $nav_logged_in ? (int) $_SESSION['user_id'] : 0;
$nav_user_code   = $nav_logged_in ? (int) ($_SESSION['user_code'] ?? 0) : 0;
$nav_role_label  = $nav_user_code === 2 ? 'Keeper' : ($nav_user_code === 3 ? 'Admin' : 'Seeker');

if (!isset($nav_username) || $nav_username === '') {
    $nav_username = $nav_logged_in
        ? (string) ($_SESSION['username'] ?? $_SESSION['first_name'] ?? 'User')
        : '';
}
if (!isset($nav_avatar_url)) {
    $nav_avatar_url = $nav_logged_in ? ($_SESSION['profile_photo_url'] ?? $_SESSION['avatar_url'] ?? '') : '';
}
if (!isset($nav_is_verified)) {
    $nav_is_verified = ($nav_user_code === 3);
    if ($nav_logged_in && in_array($nav_user_code, [1, 2], true) && isset($conn) && $conn instanceof mysqli) {
        $nv_stmt = $conn->prepare("SELECT username, is_id_verified FROM user WHERE user_id = ? LIMIT 1");
        if ($nv_stmt) {
            $nv_stmt->bind_param("i", $nav_user_id);
            $nv_stmt->execute();
            $nv_row = $nv_stmt->get_result()->fetch_assoc();
            $nv_stmt->close();
            if ($nv_row) {
                if (!empty($nv_row['username'])) {
                    $nav_username = $nv_row['username'];
                }
                $nav_is_verified = ((int) $nv_row['is_id_verified'] === 1);
            }
        }
    }
}

$nav_can_beestie = isset($can_beestie)
    ? (bool) $can_beestie
    : ($nav_logged_in && function_exists('canAccessBeestie') && isset($conn) && $conn instanceof mysqli
        ? canAccessBeestie($conn, $nav_user_id, $nav_user_code)
        : false);

$nav_initial = $nav_username !== '' ? strtoupper(substr($nav_username, 0, 1)) : 'U';
?>
<style>
    .topbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 16px;
        background: #2A1A0E;
        padding: 10px 22px;
        min-height: 66px;
        border-radius: 0;
        border: none;
        border-bottom: 1px solid #1E120A;
        margin: 0;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
        position: relative;
        z-index: 40;
    }
    .topbar-left {
        display: flex;
        align-items: center;
        min-width: 0;
        flex-shrink: 0;
    }
    .brand-link {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        flex-shrink: 0;
        padding: 4px 0;
    }
    .brand-icon {
        height: 38px;
        width: auto;
        display: block;
        object-fit: contain;
    }
    .brand-text {
        font-size: 23px;
        font-weight: 900;
        letter-spacing: 0.04em;
        color: #F4B315;
        line-height: 1;
    }

    /* Single #FFF6DE oblong pill track centered in the dark navbar */
    .hub-nav {
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        flex-wrap: wrap;
        background-color: #FFF6DE;
        border-radius: 9999px;
        padding: 5px 7px;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }
    .hub-nav > a {
        position: relative;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-height: 38px;
        text-decoration: none;
        font-size: 14.5px;
        font-weight: 600;
        color: #3A2510;
        background: transparent;
        border: 1px solid transparent;
        border-radius: 9999px;
        padding: 8px 20px;
        transition: all 0.2s ease;
        white-space: nowrap;
        box-sizing: border-box;
    }
    .hub-nav > a:hover {
        background: rgba(229, 147, 18, 0.18);
        color: #2B1B0E;
    }
    .hub-nav > a.nav-tab-active,
    .hub-nav > a.active {
        background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
        color: #2B1B0E !important;
        font-weight: 700 !important;
        border-radius: 9999px;
        border: 1px solid rgba(184, 117, 13, 0.55);
        box-shadow: 0 2px 12px rgba(244, 179, 21, 0.45);
    }
    .hub-nav > a.nav-tab-active:hover,
    .hub-nav > a.active:hover {
        filter: brightness(1.04);
        color: #2B1B0E !important;
    }

    .topbar .nav-unread-badge {
        top: -4px;
        right: -4px;
        box-shadow: 0 0 0 2px #FFF6DE;
    }

    .topbar-right {
        display: flex;
        align-items: center;
        gap: 10px;
        flex-shrink: 0;
        padding: 4px 0;
    }
    .nav-profile {
        display: flex;
        align-items: center;
        gap: 8px;
    }
    .nav-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        overflow: hidden;
        border: 2px solid rgba(229, 147, 18, 0.7);
        background: #FFF3D0;
        color: #8E5915;
        font-weight: 700;
        font-size: 15px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .nav-avatar img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .nav-username {
        font-size: 14px;
        font-weight: 700;
        color: #F5EBD7;
    }
    .nav-verified-icon {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #8ED49A;
        color: #14451C;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .nav-unverified-icon {
        width: 20px;
        height: 20px;
        border-radius: 50%;
        background: #fee2e2;
        color: #b91c1c;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
    }
    .settings-btn {
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 1px solid #B8750D;
        background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
        color: #1A141A;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        box-shadow: 0 2px 6px rgba(142, 89, 21, 0.22);
        transition: filter 0.18s ease, transform 0.18s ease;
        flex-shrink: 0;
    }
    .settings-btn:hover { filter: brightness(1.05); }
    .settings-btn:active { filter: brightness(0.95); }

    @media (max-width: 900px) {
        .topbar {
            flex-wrap: wrap;
            padding: 10px 16px;
            gap: 10px;
        }
        .hub-nav {
            order: 3;
            width: 100%;
            justify-content: center;
            gap: 6px;
            border-radius: 20px;
        }
        .hub-nav > a {
            padding: 8px 16px;
            font-size: 14.5px;
            min-height: 40px;
        }
    }
</style>

<div class="topbar">
    <div class="topbar-left">
        <a href="hives_hub.php" class="brand-link" aria-label="HIVE – Hives Hub">
            <img src="frontend/src/assets/hive-logo.PNG" alt="" class="brand-icon" aria-hidden="true">
            <span class="brand-text">HIVE</span>
        </a>
    </div>

    <nav class="hub-nav" aria-label="Main navigation">
        <a href="hives_hub.php" class="<?= $nav_active_page === 'hives_hub.php' ? 'nav-tab-active' : '' ?>">
            Hives Hub
        </a>

        <?php if ($nav_logged_in): ?>
            <?php if ($nav_can_beestie): ?>
                <a href="beestie.php" class="<?= $nav_active_page === 'beestie.php' ? 'nav-tab-active' : '' ?>">
                    Find a Beestie!
                </a>
            <?php endif; ?>

            <?php if ($nav_user_code === 2): ?>
                <a href="post_listing.php" class="<?= $nav_active_page === 'post_listing.php' ? 'nav-tab-active' : '' ?>">
                    + Post a Room
                </a>
                <a href="my_listings.php" class="<?= $nav_active_page === 'my_listings.php' ? 'nav-tab-active' : '' ?>">
                    My Listings
                </a>
            <?php elseif ($nav_user_code === 3): ?>
                <a href="admin_dashboard.php" class="<?= $nav_active_page === 'admin_dashboard.php' ? 'nav-tab-active' : '' ?>">
                    Admin Dashboard
                </a>
            <?php endif; ?>

            <?php include 'chat_notifier.php'; ?>
        <?php endif; ?>
    </nav>

    <div class="topbar-right">
        <?php if ($nav_logged_in): ?>
            <div class="nav-profile">
                <span class="nav-avatar" aria-hidden="true">
                    <?php if (!empty($nav_avatar_url)): ?>
                        <img src="<?= htmlspecialchars($nav_avatar_url) ?>" alt="">
                    <?php else: ?>
                        <?= htmlspecialchars($nav_initial) ?>
                    <?php endif; ?>
                </span>
                <span class="nav-username"><?= htmlspecialchars($nav_username) ?></span>
                <?php if ($nav_is_verified): ?>
                    <span
                        class="nav-verified-icon"
                        title="Verified <?= htmlspecialchars($nav_role_label) ?>"
                        aria-label="Verified <?= htmlspecialchars($nav_role_label) ?>"
                    >
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M3.85 8.62a4 4 0 0 1 4.78-4.77 4 4 0 0 1 6.74 0 4 4 0 0 1 4.78 4.78 4 4 0 0 1 0 6.74 4 4 0 0 1-4.77 4.78 4 4 0 0 1-6.75 0 4 4 0 0 1-4.78-4.77 4 4 0 0 1 0-6.76Z"/>
                            <path d="m9 12 2 2 4-4"/>
                        </svg>
                    </span>
                <?php else: ?>
                    <span
                        class="nav-unverified-icon"
                        title="Unverified <?= htmlspecialchars($nav_role_label) ?>"
                        aria-label="Unverified <?= htmlspecialchars($nav_role_label) ?>"
                    >
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m21.73 18-8-14a2 2 0 0 0-3.48 0l-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.73-3"/>
                            <path d="M12 9v4"/>
                            <path d="M12 17h.01"/>
                        </svg>
                    </span>
                <?php endif; ?>
            </div>

            <a href="settings.php" class="settings-btn" title="Settings" aria-label="Settings">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M12.22 2h-.44a2 2 0 0 0-2 2v.18a2 2 0 0 1-1 1.73l-.43.25a2 2 0 0 1-2 0l-.15-.08a2 2 0 0 0-2.73.73l-.22.38a2 2 0 0 0 .73 2.73l.15.1a2 2 0 0 1 1 1.72v.51a2 2 0 0 1-1 1.74l-.15.09a2 2 0 0 0-.73 2.73l.22.38a2 2 0 0 0 2.73.73l.15-.08a2 2 0 0 1 2 0l.43.25a2 2 0 0 1 1 1.73V20a2 2 0 0 0 2 2h.44a2 2 0 0 0 2-2v-.18a2 2 0 0 1 1-1.73l.43-.25a2 2 0 0 1 2 0l.15.08a2 2 0 0 0 2.73-.73l.22-.39a2 2 0 0 0-.73-2.73l-.15-.08a2 2 0 0 1-1-1.74v-.5a2 2 0 0 1 1-1.74l.15-.09a2 2 0 0 0 .73-2.73l-.22-.38a2 2 0 0 0-2.73-.73l-.15.08a2 2 0 0 1-2 0l-.43-.25a2 2 0 0 1-1-1.73V4a2 2 0 0 0-2-2z"/>
                    <circle cx="12" cy="12" r="3"/>
                </svg>
            </a>
        <?php else: ?>
            <a href="login.php" style="text-decoration:none; color:#FFF8E7; font-size:14px; padding:7px 14px; border-radius:9999px; border:1px solid rgba(255,248,231,0.25); background:rgba(255,248,231,0.12);">Log In</a>
            <a href="register.php" style="text-decoration:none; color:#1A141A; font-size:14px; font-weight:700; padding:7px 14px; border-radius:9999px; border:1px solid #B8750D; background:linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);">Sign Up</a>
        <?php endif; ?>
    </div>
</div>
