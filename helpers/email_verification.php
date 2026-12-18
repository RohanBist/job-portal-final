<?php
// helpers/email_verification.php
require_once ROOT . 'helpers/mailer.php';

const VERIFY_LINK_HOURS = 24;
const VERIFY_RESEND_SECONDS = 60;

// Creates a new token and stores only its hash. Returns the raw token for the link.
function verification_issue_token($db, $userId)
{
    $token = bin2hex(random_bytes(32));
    $db->update('users', [
        'verification_token_hash' => hash('sha256', $token),
        'verification_expires_at' => date('Y-m-d H:i:s', time() + VERIFY_LINK_HOURS * 3600),
        'verification_sent_at'    => date('Y-m-d H:i:s'),
    ], 'id = ?', [(int) $userId]);
    return $token;
}

function send_verification_email($db, $userId, $email, $name)
{
    $token = verification_issue_token($db, $userId);
    $link  = HTTP . 'main.php?page=verify-email&token=' . $token;
    $safeName = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
    $hours = VERIFY_LINK_HOURS;

    $html = "<p>Hi {$safeName},</p>"
          . "<p>Thanks for registering with CareerConnect. Please confirm your email address:</p>"
          . "<p><a href=\"{$link}\" style=\"background:#2563eb;color:#fff;padding:10px 18px;border-radius:6px;text-decoration:none\">Verify my email</a></p>"
          . "<p>Or paste this link into your browser:<br>{$link}</p>"
          . "<p>The link works once and expires in {$hours} hours. If you did not register, ignore this email.</p>";
    $text = "Hi {$name},\n\nConfirm your email: {$link}\n\nThe link expires in {$hours} hours.";

    return send_mail($email, 'Verify your CareerConnect email', $html, $text);
}

// Marks the account verified when the token is valid. Returns the user row, or null.
function verification_confirm($db, $token)
{
    $rows = $db->select('users', 'id, user_type, employer_status, verification_expires_at',
        'verification_token_hash = ? AND email_verified_at IS NULL', [hash('sha256', $token)]);
    if (!$rows || strtotime((string) $rows[0]->verification_expires_at) < time()) {
        return null;
    }
    $db->update('users', [
        'email_verified_at'       => date('Y-m-d H:i:s'),
        'verification_token_hash' => null,
        'verification_expires_at' => null,
    ], 'id = ?', [(int) $rows[0]->id]);
    return $rows[0];
}

// Sends a fresh link if the account exists and is unverified. Silent either way,
// so the page never reveals which emails are registered.
function verification_resend($db, $email)
{
    $rows = $db->select('users', 'id, username, email, verification_sent_at',
        'email = ? AND email_verified_at IS NULL', [$email]);
    if (!$rows) {
        return;
    }
    $sentAt = $rows[0]->verification_sent_at ? strtotime($rows[0]->verification_sent_at) : 0;
    if (time() - $sentAt < VERIFY_RESEND_SECONDS) {
        return;
    }
    send_verification_email($db, $rows[0]->id, $rows[0]->email, $rows[0]->username);
}