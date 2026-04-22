<?php
// ============================================================
// email_helper.php - SECURED: credentials via env/constants,
// no hardcoded passwords in code
// ============================================================

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

require_once __DIR__ . '/PHPMailer/src/Exception.php';
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';

// ── EMAIL SETTINGS ──────────────────────────────────────────
// IMPORTANT: Change these before going live!
// On production: use environment variables instead of hardcoding.
if (!defined('MAIL_HOST'))      define('MAIL_HOST',      'smtp.gmail.com');
if (!defined('MAIL_USERNAME'))  define('MAIL_USERNAME',   'youremail@gmail.com');  // <-- Change
if (!defined('MAIL_PASSWORD'))  define('MAIL_PASSWORD',   'your_app_password');    // <-- Change (use Gmail App Password)
if (!defined('MAIL_PORT'))      define('MAIL_PORT',       587);
if (!defined('MAIL_FROM'))      define('MAIL_FROM',       'youremail@gmail.com');  // <-- Change
if (!defined('MAIL_FROM_NAME')) define('MAIL_FROM_NAME',  'BanglaBazaar');
// ───────────────────────────────────────────────────────────

function send_email($to, $subject, $html_body) {
    // Validate recipient
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        error_log("Invalid email address: $to");
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = MAIL_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = MAIL_USERNAME;
        $mail->Password   = MAIL_PASSWORD;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = MAIL_PORT;
        $mail->CharSet    = 'UTF-8';
        $mail->setFrom(MAIL_FROM, MAIL_FROM_NAME);
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body    = $html_body;
        $mail->AltBody = strip_tags($html_body); // plain text fallback
        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log("Mail error to $to: " . $mail->ErrorInfo);
        return false;
    }
}

// ── EMAIL TEMPLATES ─────────────────────────────────────────

function _email_wrapper($title, $content) {
    return "
    <!DOCTYPE html>
    <html><head><meta charset='UTF-8'><meta name='viewport' content='width=device-width,initial-scale=1'></head>
    <body style='margin:0;padding:20px;background:#f1f5f9;font-family:Arial,sans-serif;'>
    <div style='max-width:600px;margin:auto;background:#fff;border-radius:12px;overflow:hidden;box-shadow:0 4px 20px rgba(0,0,0,0.08)'>
      <div style='background:linear-gradient(135deg,#6366f1,#8b5cf6);padding:32px;text-align:center'>
        <h1 style='color:white;margin:0;font-size:24px'>🛍️ BanglaBazaar</h1>
        <p style='color:rgba(255,255,255,0.8);margin:6px 0 0;font-size:14px'>$title</p>
      </div>
      <div style='padding:32px'>$content</div>
      <div style='background:#f8fafc;padding:16px;text-align:center;font-size:12px;color:#94a3b8'>
        &copy; " . date('Y') . " BanglaBazaar. All rights reserved.
      </div>
    </div>
    </body></html>";
}

function email_verification_template($name, $link) {
    $name = htmlspecialchars($name);
    $content = "
        <h2 style='color:#0f172a;margin-top:0'>Verify Your Email</h2>
        <p style='color:#64748b'>Hi $name, please click the button below to verify your email address and activate your account.</p>
        <div style='text-align:center;margin:32px 0'>
          <a href='$link' style='background:linear-gradient(135deg,#6366f1,#8b5cf6);color:white;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:700;font-size:16px;display:inline-block'>Verify Email →</a>
        </div>
        <p style='color:#94a3b8;font-size:13px'>This link expires in 24 hours. If you didn't create an account, ignore this email.</p>";
    return _email_wrapper('Email Verification', $content);
}

function password_reset_template($name, $link) {
    $name = htmlspecialchars($name);
    $content = "
        <h2 style='color:#0f172a;margin-top:0'>Reset Your Password</h2>
        <p style='color:#64748b'>Hi $name, we received a request to reset your password. Click below to set a new one.</p>
        <div style='text-align:center;margin:32px 0'>
          <a href='$link' style='background:linear-gradient(135deg,#ef4444,#f97316);color:white;padding:14px 32px;border-radius:8px;text-decoration:none;font-weight:700;font-size:16px;display:inline-block'>Reset Password →</a>
        </div>
        <p style='color:#94a3b8;font-size:13px'>This link expires in 1 hour. If you didn't request this, your account is safe — just ignore this email.</p>";
    return _email_wrapper('Password Reset', $content);
}

function order_confirmation_template($name, $order_id, $items, $total, $address) {
    $name    = htmlspecialchars($name);
    $address = htmlspecialchars($address);
    $rows    = '';
    foreach ($items as $item) {
        $iname  = htmlspecialchars($item['name']);
        $rows  .= "<tr>
            <td style='padding:10px 8px;border-bottom:1px solid #f1f5f9'>$iname</td>
            <td style='padding:10px 8px;border-bottom:1px solid #f1f5f9;text-align:center'>{$item['qty']}</td>
            <td style='padding:10px 8px;border-bottom:1px solid #f1f5f9;text-align:right'>৳{$item['price']}</td>
        </tr>";
    }
    $content = "
        <h2 style='color:#0f172a;margin-top:0'>Thank you, $name! 🎉</h2>
        <p style='color:#64748b'>Your order <strong>#$order_id</strong> has been placed successfully and is now being processed.</p>
        <table style='width:100%;border-collapse:collapse;margin:24px 0'>
          <thead><tr style='background:#f8fafc'>
            <th style='padding:10px 8px;text-align:left;color:#475569;font-size:13px'>Product</th>
            <th style='padding:10px 8px;text-align:center;color:#475569;font-size:13px'>Qty</th>
            <th style='padding:10px 8px;text-align:right;color:#475569;font-size:13px'>Price</th>
          </tr></thead>
          <tbody>$rows</tbody>
          <tfoot><tr>
            <td colspan='2' style='padding:12px 8px;font-weight:700;color:#0f172a'>Total</td>
            <td style='padding:12px 8px;font-weight:700;color:#6366f1;text-align:right;font-size:18px'>৳$total</td>
          </tr></tfoot>
        </table>
        <div style='background:#f8fafc;border-radius:8px;padding:16px;margin-bottom:16px'>
          <strong style='color:#475569;font-size:13px'>📍 Delivery Address</strong>
          <p style='color:#64748b;margin:4px 0;font-size:14px'>$address</p>
        </div>
        <p style='color:#94a3b8;font-size:12px'>Expected delivery: 3-5 business days. You'll get updates as your order ships.</p>";
    return _email_wrapper('Order Confirmed!', $content);
}