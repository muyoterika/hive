<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require_once __DIR__ . '/vendor/autoload.php';
}
require_once __DIR__ . '/env_config.php';

/**
 * Send a transactional email via Brevo SMTP.
 */
function sendHiveEmail(string $to_email, string $to_name, string $subject, string $html_body, string $alt_body = ''): bool {
    if (
        !defined('SMTP_PASS') ||
        SMTP_PASS === '' ||
        SMTP_PASS === 'xsmtpsib-YOUR_BREVO_SMTP_KEY_HERE' ||
        !filter_var($to_email, FILTER_VALIDATE_EMAIL)
    ) {
        return false;
    }

    $mail = new PHPMailer(true);

    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int) SMTP_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->Timeout    = 10;

        $mail->setFrom(SMTP_FROM_EMAIL, SMTP_FROM_NAME);
        $mail->addAddress($to_email, $to_name);

        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_body;
        $mail->AltBody = $alt_body !== '' ? $alt_body : strip_tags($html_body);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("HIVE Brevo Mailer Error ({$to_email}): " . $mail->ErrorInfo);
        return false;
    }
}

/**
 * Notify a user by email when they receive a new chat message while offline/idle.
 */
function sendNewMessageNotification(
    string $recipient_email,
    string $recipient_name,
    string $sender_name,
    string $listing_title,
    string $message_preview,
    int $thread_id
): bool {
    $safe_recipient = htmlspecialchars($recipient_name, ENT_QUOTES, 'UTF-8');
    $safe_sender    = htmlspecialchars($sender_name, ENT_QUOTES, 'UTF-8');
    $safe_listing   = htmlspecialchars($listing_title, ENT_QUOTES, 'UTF-8');

    $trimmed = mb_strlen($message_preview, 'UTF-8') > 180
        ? mb_substr($message_preview, 0, 180, 'UTF-8') . '...'
        : $message_preview;
    $safe_preview = nl2br(htmlspecialchars($trimmed, ENT_QUOTES, 'UTF-8'));

    $base_url = hive_base_url();
    $chat_url = $base_url . '/chat.php?thread_id=' . $thread_id;

    $subject = "New message from {$sender_name} regarding {$listing_title} — HIVE";

    $html = <<<HTML
    <div style="font-family: Arial, sans-serif; max-width: 560px; margin: 0 auto; border: 1px solid #e5e7eb; border-radius: 10px; overflow: hidden;">
        <div style="background: #f59e0b; color: #ffffff; padding: 16px 20px; font-size: 18px; font-weight: bold;">
            🐝 HIVE — New Message Alert
        </div>
        <div style="padding: 20px; color: #1f2937; line-height: 1.5;">
            <p style="margin-top: 0;">Hi <strong>{$safe_recipient}</strong>,</p>
            <p><strong>{$safe_sender}</strong> sent you a message about <strong>{$safe_listing}</strong>:</p>
            <div style="background: #f9fafb; border-left: 4px solid #f59e0b; padding: 12px 14px; margin: 16px 0; color: #374151;">
                {$safe_preview}
            </div>
            <p style="margin: 22px 0;">
                <a href="{$chat_url}" style="background: #f59e0b; color: #ffffff; text-decoration: none; padding: 11px 18px; border-radius: 6px; font-weight: bold; display: inline-block;">
                    Reply in HIVE Messages
                </a>
            </p>
            <p style="font-size: 12px; color: #6b7280; margin-bottom: 0;">
                You received this email because you were offline on HIVE. Further alerts for this thread are paused for 15 minutes to prevent inbox spam.
            </p>
        </div>
    </div>
    HTML;

    return sendHiveEmail($recipient_email, $recipient_name, $subject, $html);
}