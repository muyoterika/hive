<?php
// Copy this file to config_secrets.php and replace with your real Cloudflare Turnstile keys
define('CF_TURNSTILE_SITE_KEY', '1x00000000000000000000AA');
define('CF_TURNSTILE_SECRET_KEY', '1x0000000000000000000000000000000AA');

// Cloudflare R2 Storage Credentials
define('R2_ACCOUNT_ID', 'your_cloudflare_account_id');
define('R2_ACCESS_KEY_ID', 'your_r2_access_key_id');
define('R2_SECRET_ACCESS_KEY', 'your_r2_secret_access_key');
define('R2_BUCKET_NAME', 'hive-uploads');
define('R2_ENDPOINT', 'https://your_cloudflare_account_id.r2.cloudflarestorage.com');

// Gemini API (for BuzzBot chatbot)
define('GEMINI_API_KEY', 'YOUR_GEMINI_API_KEY_HERE');

// Brevo SMTP Configuration
define('SMTP_HOST', 'smtp-relay.brevo.com');
define('SMTP_PORT', 587);
define('SMTP_USER', 'YOUR_BREVO_SMTP_LOGIN@smtp-brevo.com');
define('SMTP_PASS', 'xsmtpsib-YOUR_BREVO_SMTP_KEY_HERE');
define('SMTP_FROM_EMAIL', 'YOUR_VERIFIED_SENDER_EMAIL@example.com');
define('SMTP_FROM_NAME', 'HIVE Student Housing');
define('APP_BASE_URL', 'http://localhost:8000');

// Local Database Overrides (optional; Vercel uses environment variables)
define('DB_HOST', 'localhost');
define('DB_PORT', 3306);
define('DB_NAME', 'hive_pup_db');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_SSL_MODE', 'disabled');