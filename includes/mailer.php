<?php
// ── includes/mailer.php ───────────────────────────────
// Requires PHPMailer — install via composer:
// composer require phpmailer/phpmailer

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/vendor/autoload.php';

if (!function_exists('env')) {
    require_once __DIR__ . '/../env.php';
}

function sendPasswordResetEmail(string $toEmail, string $toName, string $resetUrl): bool {
    $mail = new PHPMailer(true);

    try {
        // Server settings
        $mail->isSMTP();
        $mail->Host       = env('MAIL_HOST', 'smtp.gmail.com');
        $mail->SMTPAuth   = true;
        $mail->Username   = env('MAIL_USERNAME');
        $mail->Password   = env('MAIL_PASSWORD');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = (int)env('MAIL_PORT', 587);

        // From
        $mail->setFrom(
            env('MAIL_FROM_ADDRESS', 'noreply@neighbourly.app'),
            env('MAIL_FROM_NAME',    'Neighbourly')
        );

        // To
        $mail->addAddress($toEmail, $toName);

        // Content
        $mail->isHTML(true);
        $mail->Subject = 'Reset your Neighbourly password';
        $mail->Body    = emailTemplate($toName, $resetUrl);
        $mail->AltBody = "Hi {$toName},\n\nReset your password here: {$resetUrl}\n\nThis link expires in 1 hour.\n\nIf you didn't request this, you can safely ignore this email.\n\n— The Neighbourly Team";

        $mail->send();
        return true;

    } catch (Exception $e) {
        error_log("Mailer error: " . $mail->ErrorInfo);
        return false;
    }
}

function emailTemplate(string $name, string $resetUrl): string {
    return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width">
<style>
  body { margin:0; padding:0; background:#f4faf6; font-family:'Segoe UI',system-ui,sans-serif; }
  .wrap { max-width:560px; margin:40px auto; background:#fff; border-radius:16px; overflow:hidden; border:1px solid #e4f2ea; }
  .header { background:linear-gradient(135deg,#1B4332,#2D6A4F); padding:2rem; text-align:center; }
  .header h1 { color:#fff; font-family:Georgia,serif; font-size:1.8rem; margin:0.5rem 0 0; }
  .header p { color:rgba(255,255,255,0.6); font-size:0.85rem; margin:0.25rem 0 0; }
  .body { padding:2rem; }
  .body p { color:#444; line-height:1.7; font-size:0.95rem; }
  .btn-wrap { text-align:center; margin:2rem 0; }
  .btn { display:inline-block; padding:0.9rem 2.5rem; background:#F4A261; color:#fff; font-weight:700; font-size:1rem; border-radius:8px; text-decoration:none; }
  .note { font-size:0.78rem; color:#6c8f7d; margin-top:1.5rem; padding-top:1rem; border-top:1px solid #e4f2ea; }
  .footer { background:#f8fdf9; padding:1rem; text-align:center; font-size:0.78rem; color:#6c8f7d; }
</style>
</head>
<body>
<div class="wrap">
  <div class="header">
    <div style="font-size:2.5rem;">🏡</div>
    <h1>neighbourly</h1>
    <p>from your hearts to your neighbours</p>
  </div>
  <div class="body">
    <p>Hi <strong>{$name}</strong>,</p>
    <p>We received a request to reset your Neighbourly password. Click the button below to choose a new one:</p>
    <div class="btn-wrap">
      <a href="{$resetUrl}" class="btn">Reset My Password</a>
    </div>
    <p>This link will expire in <strong>1 hour</strong>.</p>
    <p class="note">
      If you didn't request a password reset, you can safely ignore this email —
      your password won't change. If you're worried about your account security,
      please contact us.
    </p>
  </div>
  <div class="footer">
    &copy; 2025 Neighbourly &nbsp;·&nbsp;
    <a href="{$resetUrl}" style="color:#2D6A4F;text-decoration:none;">Reset link</a>
  </div>
</div>
</body>
</html>
HTML;
}
