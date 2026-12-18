<?php
// helpers/password_reset.php
require_once ROOT . 'helpers/mailer.php';

const RESET_LINK_MINUTES = 60;
const RESET_RESEND_SECONDS = 60;

// Same rule as registration. Returns an error message, or null when the password is fine.
function password_rule_error($password)
{
    if (strlen($password) < 6 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return 'Password needs at least 6 characters, with letters and numbers.';
    }
    return null;
}

// Sends a reset link when the address belongs to a verified, non-admin account.
// Silent either way, so the page never reveals which emails are registered.
function password_reset_request($db, $email)
{
    $rows = $db->select('users', 'id, username, email, password_reset_sent_at',
        "email = ? AND email_verified_at IS NOT NULL AND user_type <> 'admin'", [$email]);
    if (!$rows) {
        return;
    }
    $sentAt = $rows[0]->password_reset_sent_at ? strtotime($rows[0]->password_reset_sent_at) : 0;
    if (time() - $sentAt < RESET_RESEND_SECONDS) {
        return;
    }

    $token = bin2hex(random_bytes(32));
    $db->update('users', [
        'password_reset_hash'    => hash('sha256', $token),
        'password_reset_expires' => date('Y-m-d H:i:s', time() + RESET_LINK_MINUTES * 60),
        'password_reset_sent_at' => date('Y-m-d H:i:s'),
    ], 'id = ?', [(int) $rows[0]->id]);

    $link = HTTP . 'main.php?page=reset-password&token=' . $token;
    $name = htmlspecialchars((string) $rows[0]->username, ENT_QUOTES, 'UTF-8');
    $min  = RESET_LINK_MINUTES;
    send_mail($rows[0]->email, 'Reset your CareerConnect password',
        "<p>Hi {$name},</p><p>We received a request to reset your password.</p>"
        . "<p><a href=\"{$link}\" style=\"background:#2563eb;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none\">Choose a new password</a></p>"
        . "<p>Or paste this link into your browser:<br>{$link}</p>"
        . "<p>The link works once and expires in {$min} minutes. If you did not ask for this, ignore this email and your password stays the same.</p>");
}

// Returns the user row for a valid, unused, unexpired token; otherwise null.
function password_reset_find($db, $token)
{
    if (!is_string($token) || strlen($token) !== 64 || !ctype_xdigit($token)) {
        return null;
    }
    $rows = $db->select('users', 'id, username, email, password_reset_expires',
        'password_reset_hash = ?', [hash('sha256', $token)]);
    if (!$rows || strtotime((string) $rows[0]->password_reset_expires) < time()) {
        return null;
    }
    return $rows[0];
}

// Saves the new password and makes any reset link useless.
function password_set($db, $userId, $newPassword)
{
    $db->update('users', [
        'password'               => password_hash($newPassword, PASSWORD_DEFAULT),
        'password_reset_hash'    => null,
        'password_reset_expires' => null,
    ], 'id = ?', [(int) $userId]);
}

function password_changed_notice($email, $name)
{
    $name = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
    send_mail($email, 'Your CareerConnect password was changed',
        "<p>Hi {$name},</p><p>Your password was just changed. If this was not you, reset it now using \"Forgot password\" on the login page.</p>");
}