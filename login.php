<?php
session_start();
require_once 'db_connect.php';
require_once 'turnstile_verify.php';

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $cf_token = $_POST['cf-turnstile-response'] ?? '';
    if (!verify_turnstile($cf_token)) {
        $error = "Security verification failed. Please complete the Cloudflare check and try again.";
    }else{
        $login_input = trim($_POST['login_input']); // Accepts username OR email
        $password    = $_POST['password'];

        $stmt = $conn->prepare("
            SELECT u.user_id, u.user_code, u.username, u.first_name, u.password_hash, u.account_status, ut.user_type
            FROM user u
            JOIN user_type ut ON u.user_code = ut.user_code
            WHERE u.username = ? OR u.email = ?
            LIMIT 1
        ");
        $stmt->bind_param("ss", $login_input, $login_input);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // Check password (supports bcrypt hashes AND plain-text seed accounts)
            $is_valid = password_verify($password, $user['password_hash']) || ($password === $user['password_hash']);

            if ($is_valid) {
                if ($user['account_status'] === 'Banned') {
                    $error = "Your account has been permanently banned.";
                } elseif ($user['account_status'] === 'Suspended') {
                    $error = "Your account is currently suspended.";
                } else {
                    // Store session variables
                    $_SESSION['user_id']    = $user['user_id'];
                    $_SESSION['user_code']  = $user['user_code'];
                    $_SESSION['user_type']  = $user['user_type']; // 'Seeker' or 'Keeper'
                    $_SESSION['username']   = $user['username'];
                    $_SESSION['first_name'] = $user['first_name'];

                    if ($user['user_code'] == 3) {
                        header("Location: admin_dashboard.php");
                    } else {
                        header("Location: hives_hub.php");
                    }
                    exit();
                }
            } else {
                $error = "Invalid username/email or password.";
            }
        } else {
            $error = "Invalid username/email or password.";
        }
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hive - Log in to Hive</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Barlow:wght@700;800;900&family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        html, body {
            margin: 0;
            padding: 0;
            background: #FFFFFF;
            color: #1A141A;
            font-family: 'Manrope', Arial, sans-serif;
            overflow-x: hidden;
        }
        .login-page {
            position: relative;
            min-height: 100vh;
            min-height: 100svh;
            display: flex;
            flex-direction: column;
            background: #FFFFFF;
        }

        /* Top Un-Stretched 5-Row Golden Honeycomb Banner + Hanging Beehive */
        .top-banner-wrap {
            position: relative;
            width: 100%;
            flex-shrink: 0;
            z-index: 10;
            pointer-events: none;
        }
        .top-honeycomb-banner {
            width: 100%;
            height: 108px;
            background-repeat: repeat-x;
            background-size: 96px 108px;
            background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='96' height='108' viewBox='0 0 96 108'%3E%3Cdefs%3E%3ClinearGradient id='hl' x1='0' y1='0' x2='0.4' y2='1'%3E%3Cstop offset='0%25' stop-color='%23FFE680'/%3E%3Cstop offset='55%25' stop-color='%23F4B315'/%3E%3Cstop offset='100%25' stop-color='%23E59312'/%3E%3C/linearGradient%3E%3ClinearGradient id='hm' x1='0' y1='0' x2='0.2' y2='1'%3E%3Cstop offset='0%25' stop-color='%23FAD04B'/%3E%3Cstop offset='60%25' stop-color='%23EE9E12'/%3E%3Cstop offset='100%25' stop-color='%23D47E0A'/%3E%3C/linearGradient%3E%3ClinearGradient id='hw' x1='0.2' y1='0' x2='0.8' y2='1'%3E%3Cstop offset='0%25' stop-color='%23FFD966'/%3E%3Cstop offset='50%25' stop-color='%23F4B315'/%3E%3Cstop offset='100%25' stop-color='%23C97308'/%3E%3C/linearGradient%3E%3ClinearGradient id='hd' x1='0' y1='0' x2='0.3' y2='1'%3E%3Cstop offset='0%25' stop-color='%23F4B315'/%3E%3Cstop offset='65%25' stop-color='%23E59312'/%3E%3Cstop offset='100%25' stop-color='%23B86B09'/%3E%3C/linearGradient%3E%3C/defs%3E%3Cg stroke='%23B8750D' stroke-width='1.15' stroke-linejoin='round'%3E%3Cpolygon points='12,-7 24,0 24,14 12,21 0,14 0,0' fill='url(%23hm)'/%3E%3Cpolygon points='36,-7 48,0 48,14 36,21 24,14 24,0' fill='url(%23hl)'/%3E%3Cpolygon points='60,-7 72,0 72,14 60,21 48,14 48,0' fill='url(%23hd)'/%3E%3Cpolygon points='84,-7 96,0 96,14 84,21 72,14 72,0' fill='url(%23hw)'/%3E%3Cpolygon points='0,14 12,21 12,35 0,42 -12,35 -12,21' fill='url(%23hw)'/%3E%3Cpolygon points='24,14 36,21 36,35 24,42 12,35 12,21' fill='url(%23hd)'/%3E%3Cpolygon points='48,14 60,21 60,35 48,42 36,35 36,21' fill='url(%23hl)'/%3E%3Cpolygon points='72,14 84,21 84,35 72,42 60,35 60,21' fill='url(%23hm)'/%3E%3Cpolygon points='96,14 108,21 108,35 96,42 84,35 84,21' fill='url(%23hw)'/%3E%3Cpolygon points='12,35 24,42 24,56 12,63 0,56 0,42' fill='url(%23hl)'/%3E%3Cpolygon points='36,35 48,42 48,56 36,63 24,56 24,42' fill='url(%23hw)'/%3E%3Cpolygon points='60,35 72,42 72,56 60,63 48,56 48,42' fill='url(%23hm)'/%3E%3Cpolygon points='84,35 96,42 96,56 84,63 72,56 72,42' fill='url(%23hd)'/%3E%3Cpolygon points='0,56 12,63 12,77 0,84 -12,77 -12,63' fill='url(%23hd)'/%3E%3Cpolygon points='24,56 36,63 36,77 24,84 12,77 12,63' fill='url(%23hm)'/%3E%3Cpolygon points='48,56 60,63 60,77 48,84 36,77 36,63' fill='url(%23hw)'/%3E%3Cpolygon points='72,56 84,63 84,77 72,84 60,77 60,63' fill='url(%23hl)'/%3E%3Cpolygon points='96,56 108,63 108,77 96,84 84,77 84,63' fill='url(%23hd)'/%3E%3Cpolygon points='12,77 24,84 24,98 12,105 0,98 0,84' fill='url(%23hm)'/%3E%3Cpolygon points='36,77 48,84 48,98 36,105 24,98 24,84' fill='url(%23hl)'/%3E%3Cpolygon points='60,77 72,84 72,98 60,105 48,98 48,84' fill='url(%23hd)'/%3E%3Cpolygon points='84,77 96,84 96,98 84,105 72,98 72,84' fill='url(%23hw)'/%3E%3C/g%3E%3C/svg%3E");
            filter: drop-shadow(0 3px 4px rgba(142, 89, 21, 0.18));
        }
        .hanging-beehive {
            position: absolute;
            left: 9%;
            top: calc(100% - 5px);
        }
        .hanging-beehive .hive-img {
            width: 68px;
            height: 68px;
            object-fit: contain;
            transform-origin: top center;
            animation: hiveSway 5s ease-in-out infinite;
        }

        /* Centered 2-Column Split */
        .login-main {
            position: relative;
            z-index: 20;
            flex: 1;
            min-height: 0;
            width: 100%;
            max-width: 1120px;
            margin: 0 auto;
            padding: 12px 32px;
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 48px;
            align-items: center;
        }

        /* Left Column: Hero Branding */
        .hero-col {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            max-width: 520px;
            margin: 0 auto;
        }
        .tagline {
            margin: 0 0 2px;
            font-size: 15px;
            color: #423738;
        }
        .tagline strong { color: #F4B315; }
        .brand-lockup {
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .brand-wordmark {
            width: 310px;
            height: auto;
            margin: -24px 0;
            object-fit: contain;
        }
        .brand-mascot {
            width: 78px;
            height: auto;
            margin: -12px 0 -12px -18px;
            object-fit: contain;
        }
        .hero-headline-wrap {
            position: relative;
            margin-top: -8px;
        }
        .hero-headline {
            margin: 0;
            font-family: 'Barlow', Arial, sans-serif;
            font-size: 38px;
            font-weight: 800;
            line-height: 1.08;
            color: #1A141A;
        }
        .hero-headline span {
            display: block;
            color: #C46F00;
        }
        .headline-bee {
            position: absolute;
            right: -28px;
            bottom: 8px;
            width: 24px;
            height: 24px;
            animation: beeFly3 5.5s ease-in-out infinite;
        }
        .hero-sub {
            margin: 10px 0 0;
            max-width: 440px;
            font-size: 14.5px;
            line-height: 1.5;
            color: #423738;
        }
        .skyline-row {
            margin-top: 8px;
            height: 98px;
            width: 100%;
            display: flex;
            align-items: flex-end;
            justify-content: center;
            gap: 4px;
        }
        .skyline-row .bldg {
            width: 18%;
            height: 82%;
            object-fit: contain;
            object-position: bottom;
            opacity: 0.82;
        }
        .skyline-row .pylon {
            width: 13%;
            height: 92%;
            object-fit: contain;
            object-position: bottom;
            flex-shrink: 0;
        }
        .trust-wrap {
            position: relative;
            margin-top: 10px;
            width: 100%;
        }
        .trust-bee {
            position: absolute;
            top: -24px;
            left: 16px;
            width: 24px;
            height: 24px;
            animation: beeFly1 5s ease-in-out infinite;
        }
        .trust-rows {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
        }
        .trust-row {
            display: flex;
            flex-wrap: wrap;
            justify-content: center;
            gap: 8px 20px;
        }
        .trust-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            font-weight: 500;
            color: #423738;
        }
        .trust-check {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 16px;
            height: 16px;
            border-radius: 9999px;
            border: 1px solid #8E5915;
            color: #8E5915;
            font-size: 10px;
            font-weight: 800;
        }

        /* Right Column: Honey-Drip Card */
        .card-col {
            position: relative;
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
        }
        .card-bottom-bee {
            position: absolute;
            bottom: -12px;
            right: 40px;
            width: 26px;
            height: 26px;
            z-index: 20;
            pointer-events: none;
            animation: beeFly2 6.5s ease-in-out infinite;
        }
        .login-card {
            position: relative;
            background: #FFFFFF;
            border: 1.5px solid #E5A93C;
            border-radius: 18px;
            box-shadow: 0 12px 32px rgba(142, 89, 21, 0.12);
            overflow: hidden;
        }
        .card-drip-svg {
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            height: 64px;
            display: block;
            pointer-events: none;
            z-index: 0;
        }
        .card-inner {
            position: relative;
            z-index: 10;
            padding: 50px 28px 22px;
        }
        .card-head {
            text-align: center;
            margin-bottom: 14px;
        }
        .card-head h2 {
            margin: 0;
            font-family: 'Barlow', Arial, sans-serif;
            font-size: 26px;
            font-weight: 800;
            color: #1A141A;
        }
        .card-head p {
            margin: 4px 0 0;
            font-size: 13px;
            color: #5A5248;
        }
        .field-group {
            display: flex;
            flex-direction: column;
            gap: 5px;
            margin-bottom: 13px;
        }
        .field-group label {
            font-size: 13.5px;
            font-weight: 600;
            color: #423738;
        }
        .input-wrap {
            position: relative;
        }
        .field-input {
            width: 100%;
            height: 44px;
            border-radius: 12px;
            border: 1px solid rgba(211, 175, 133, 0.55);
            background: #FFFDF7;
            padding: 0 14px;
            font-size: 13.5px;
            font-family: inherit;
            color: #1A141A;
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .field-input::placeholder { color: #B5A69A; }
        .field-input:focus {
            border-color: #F4B315;
            box-shadow: 0 0 0 3px rgba(244, 179, 21, 0.18);
        }
        .pw-input { padding-right: 42px; }
        .pw-toggle {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            padding: 2px;
            cursor: pointer;
            color: #423738;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .pw-toggle:hover { color: #8E5915; }

        .utility-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            font-size: 13px;
            margin-bottom: 12px;
        }
        .remember-label {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            cursor: pointer;
            color: #423738;
        }
        .remember-label input {
            width: 16px;
            height: 16px;
            accent-color: #E59312;
            cursor: pointer;
        }
        .forgot-link {
            background: none;
            border: none;
            padding: 0;
            font-family: inherit;
            font-size: 13px;
            font-weight: 600;
            color: #8E5915;
            text-decoration: underline;
            cursor: pointer;
        }
        .forgot-link:hover { color: #E59312; }

        .btn-login-pill {
            margin-top: 14px;
            width: 100%;
            height: 46px;
            border-radius: 9999px;
            border: 1px solid #B8750D;
            background: linear-gradient(to bottom, #FFF0A6, #F4B315, #E59312);
            color: #2B1B0E;
            font-family: inherit;
            font-size: 15px;
            font-weight: 800;
            cursor: pointer;
            box-shadow: 0 4px 0 #8E5915, 0 6px 12px rgba(80, 45, 0, 0.2);
            transition: transform 0.15s ease, filter 0.15s ease;
        }
        .btn-login-pill:hover { filter: brightness(1.04); transform: translateY(-1px); }
        .btn-login-pill:active { transform: translateY(1px); }

        .signup-prompt {
            margin: 14px 0 0;
            text-align: center;
            font-size: 13px;
            color: #423738;
        }
        .signup-prompt a {
            color: #8E5915;
            font-weight: 700;
            text-decoration: underline;
        }
        .signup-prompt a:hover { color: #E59312; }

        .alert-error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 12.5px;
            margin-bottom: 12px;
        }
        .alert-success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            border-radius: 10px;
            padding: 8px 12px;
            font-size: 12.5px;
            margin-bottom: 12px;
        }

        /* Compact Centered Footer */
        .site-footer {
            position: relative;
            z-index: 10;
            flex-shrink: 0;
            padding: 4px 16px 14px;
            text-align: center;
            font-size: 12px;
            color: #70420F;
        }
        .site-footer a {
            color: #70420F;
            font-weight: 600;
            text-decoration: none;
        }
        .site-footer a:hover { color: #E59312; text-decoration: underline; }

        dialog.forgot-dialog {
            border: 1.5px solid #E5A93C;
            border-radius: 16px;
            padding: 22px 24px;
            max-width: 400px;
            width: 90%;
            background: #FFFDF7;
            color: #1A141A;
            box-shadow: 0 18px 40px rgba(66, 55, 56, 0.25);
        }
        dialog.forgot-dialog::backdrop { background: rgba(26, 20, 26, 0.45); }

        @keyframes hiveSway { 0%, 100% { transform: rotate(-5deg); } 50% { transform: rotate(5deg); } }
        @keyframes beeFly1 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(16px, -6px); } }
        @keyframes beeFly2 { 0%, 100% { transform: translate(0, 0) rotate(180deg); } 50% { transform: translate(-14px, 6px) rotate(190deg); } }
        @keyframes beeFly3 { 0%, 100% { transform: translate(0, 0); } 50% { transform: translate(14px, -10px); } }

        @media (min-width: 1024px) {
            html, body { height: 100%; overflow: hidden; }
            .login-page { height: 100vh; height: 100dvh; overflow: hidden; }
        }
        @media (max-width: 1023px) {
            .hanging-beehive, .headline-bee, .trust-bee, .card-bottom-bee { display: none; }
            .login-main { grid-template-columns: 1fr; gap: 24px; padding: 20px 18px; }
            .brand-wordmark { width: 250px; }
            .hero-headline { font-size: 32px; }
        }
    </style>
</head>
<body>
<div class="login-page">
    <!-- Top Un-Stretched 5-Row Golden-Amber 3D Honeycomb Banner -->
    <div class="top-banner-wrap" aria-hidden="true">
        <div class="top-honeycomb-banner"></div>

        <div class="hanging-beehive">
            <img src="frontend/src/assets/beehive.svg" alt="" class="hive-img">
        </div>
    </div>

    <!-- Centered Two-Column Split Layout -->
    <main class="login-main">
        <!-- Left Column: Hero Branding & Highlights -->
        <section class="hero-col">
            <p class="tagline">"Find the place where you <strong>BEE-Long</strong>."</p>

            <div class="brand-lockup">
                <img src="frontend/src/assets/hive-logo-name.png" alt="HIVE" class="brand-wordmark">
                <img src="frontend/src/assets/hive-logo-login.png" alt="" aria-hidden="true" class="brand-mascot">
            </div>

            <div class="hero-headline-wrap">
                <h1 class="hero-headline">
                    Find dormitories
                    <span>near PUP Main.</span>
                </h1>
                <img src="frontend/src/assets/bee.svg" alt="" aria-hidden="true" class="headline-bee">
            </div>

            <p class="hero-sub">
                Discover potential roommates with similar preferences and connect with landlords using our secure chat feature.
            </p>

            <div class="skyline-row" aria-hidden="true">
                <img src="frontend/src/assets/buildings.svg" alt="" class="bldg">
                <img src="frontend/src/assets/buildings.svg" alt="" class="bldg">
                <img src="frontend/src/assets/pup-pylon.svg" alt="" class="pylon">
                <img src="frontend/src/assets/buildings.svg" alt="" class="bldg">
                <img src="frontend/src/assets/buildings.svg" alt="" class="bldg">
            </div>

            <div class="trust-wrap">
                <img src="frontend/src/assets/bee.svg" alt="" aria-hidden="true" class="trust-bee">
                <div class="trust-rows">
                    <div class="trust-row">
                        <span class="trust-badge"><span class="trust-check">✓</span>Completely free</span>
                        <span class="trust-badge"><span class="trust-check">✓</span>Verified landlords</span>
                        <span class="trust-badge"><span class="trust-check">✓</span>Legitimate listings</span>
                    </div>
                    <div class="trust-row">
                        <span class="trust-badge"><span class="trust-check">✓</span>Secure messaging feature</span>
                        <span class="trust-badge"><span class="trust-check">✓</span>BuzzBot AI assistant</span>
                    </div>
                </div>
            </div>
        </section>

        <!-- Right Column: Honey-Drip "Log in to Hive" Card -->
        <section class="card-col">
            <img src="frontend/src/assets/bee.svg" alt="" aria-hidden="true" class="card-bottom-bee">

            <div class="login-card">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 72" preserveAspectRatio="none" aria-hidden="true" class="card-drip-svg">
                    <defs>
                        <linearGradient id="phpCardHoneyGrad" x1="0" y1="0" x2="0.2" y2="1">
                            <stop offset="0%" stop-color="#FFE680"/>
                            <stop offset="28%" stop-color="#F4B315"/>
                            <stop offset="72%" stop-color="#E59312"/>
                            <stop offset="100%" stop-color="#B86B09"/>
                        </linearGradient>
                        <linearGradient id="phpCardHoneyHi" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#FFF6CC" stop-opacity="0.65"/>
                            <stop offset="100%" stop-color="#FFF6CC" stop-opacity="0"/>
                        </linearGradient>
                    </defs>
                    <path d="M0,0 H400 V16 C386,16 382,36 368,36 C354,36 354,18 340,18 C326,18 324,52 308,52 C292,52 292,20 276,20 C260,20 258,42 242,42 C226,42 224,18 206,18 C188,18 186,58 170,58 C154,58 154,22 136,22 C118,22 116,44 100,44 C84,44 82,18 64,18 C46,18 44,48 30,48 C16,48 14,22 0,24 Z" fill="url(#phpCardHoneyGrad)"/>
                    <path d="M0,0 H400 V7 C340,10 260,8 200,9 C130,10 60,7 0,9 Z" fill="url(#phpCardHoneyHi)"/>
                </svg>

                <div class="card-inner">
                    <div class="card-head">
                        <h2>Log in to Hive</h2>
                        <p>Welcome back! Let's find your next hive.</p>
                    </div>

                    <?php if (isset($_GET['registered'])): ?>
                        <div class="alert-success" role="status">Registration successful! Please log in.</div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="field-group">
                            <label for="loginInput">Username or Email</label>
                            <input type="text" id="loginInput" name="login_input" class="field-input" placeholder="e.g. hive_user@gmail.com" autocomplete="username" value="<?= htmlspecialchars($_POST['login_input'] ?? '') ?>" required>
                        </div>

                        <div class="field-group">
                            <label for="passwordInput">Password</label>
                            <div class="input-wrap">
                                <input type="password" id="passwordInput" name="password" class="field-input pw-input" placeholder="Enter your password" autocomplete="current-password" required>
                                <button type="button" id="togglePasswordBtn" class="pw-toggle" aria-label="Show password">
                                    <svg id="eyeIconOpen" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/>
                                        <circle cx="12" cy="12" r="3"/>
                                    </svg>
                                    <svg id="eyeIconClosed" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="display:none;">
                                        <path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/>
                                        <path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/>
                                        <path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/>
                                        <path d="m2 2 20 20"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="utility-row">
                            <label class="remember-label">
                                <input type="checkbox" name="remember_me" value="1">
                                <span>Remember me</span>
                            </label>
                            <button type="button" id="forgotOpenBtn" class="forgot-link">Forgot password?</button>
                        </div>

                        <div class="cf-turnstile" data-sitekey="<?= htmlspecialchars(CF_TURNSTILE_SITE_KEY) ?>"></div>

                        <button type="submit" class="btn-login-pill">Log in →</button>
                    </form>

                    <p class="signup-prompt">
                        Don't have an account? <a href="register.php">Create account here</a>
                    </p>
                </div>
            </div>
        </section>
    </main>

    <!-- Compact Centered Footer -->
    <footer class="site-footer">
        <strong>© HIVE (2026)</strong>
        &nbsp;•&nbsp;
        <a href="mailto:hive1N.pup@gmail.com">hive1N.pup@gmail.com</a>
        &nbsp;•&nbsp;
        <a href="terms.php">Terms &amp; Conditions and Data Privacy Policy</a>
    </footer>
</div>

<dialog id="forgotPasswordDialog" class="forgot-dialog" aria-labelledby="forgotTitle">
    <h3 id="forgotTitle" style="margin:0 0 8px; font-family:'Barlow', sans-serif; font-size:20px; font-weight:800;">Need help signing in?</h3>
    <p style="margin:0 0 16px; font-size:13.5px; color:#5A5248; line-height:1.5;">
        Contact the HIVE support team at <a href="mailto:hive1N.pup@gmail.com" style="color:#8E5915; font-weight:700;">hive1N.pup@gmail.com</a> from your registered email address to request a password reset.
    </p>
    <div style="display:flex; justify-content:flex-end;">
        <button type="button" id="forgotCloseBtn" class="btn-login-pill" style="margin-top:0; width:auto; height:38px; padding:0 20px; box-shadow:none; font-size:13.5px;">Close</button>
    </div>
</dialog>

<script>
(function() {
    var pwInput = document.getElementById('passwordInput');
    var pwToggle = document.getElementById('togglePasswordBtn');
    var eyeOpen = document.getElementById('eyeIconOpen');
    var eyeClosed = document.getElementById('eyeIconClosed');
    if (pwInput && pwToggle) {
        pwToggle.addEventListener('click', function() {
            var show = pwInput.type === 'password';
            pwInput.type = show ? 'text' : 'password';
            pwToggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            if (eyeOpen) eyeOpen.style.display = show ? 'none' : 'block';
            if (eyeClosed) eyeClosed.style.display = show ? 'block' : 'none';
        });
    }

    var forgotDialog = document.getElementById('forgotPasswordDialog');
    var forgotOpen = document.getElementById('forgotOpenBtn');
    var forgotClose = document.getElementById('forgotCloseBtn');
    if (forgotDialog && forgotOpen && forgotClose) {
        forgotOpen.addEventListener('click', function() { forgotDialog.showModal(); });
        forgotClose.addEventListener('click', function() { forgotDialog.close(); });
    }
})();
</script>
</body>
</html>