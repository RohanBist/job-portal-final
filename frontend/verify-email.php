<?php
// frontend/verify-email.php - confirms the link, and lets people request a new one
require_once $root . 'helpers/email_verification.php';

$db    = Database::instantiate();
$e     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$state = 'form';
$prefill = $_SESSION['pending_verify_email'] ?? '';
$error = '';

$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : '';
if ($token !== '') {
    $user  = (strlen($token) === 64 && ctype_xdigit($token)) ? verification_confirm($db, $token) : null;
    $state = $user ? ($user->user_type === 'employer' ? 'employer_ok' : 'seeker_ok') : 'invalid';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'The form expired. Please try again.';
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            verification_resend($db, $email);
            $state = 'sent';
        } else {
            $error = 'Please enter a valid email address.';
        }
    }
} elseif (($_GET['notice'] ?? '') === 'unverified') {
    $error = 'Please verify your email before logging in.';
}
?>
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm"><div class="card-body text-center py-4">
            <?php if ($state === 'seeker_ok'): ?>
                <i class="bi bi-patch-check-fill display-4 text-success"></i>
                <h4 class="mt-3">Email verified</h4>
                <p class="text-muted">Your account is ready.</p>
                <a href="main.php?page=login" class="btn btn-primary">Log in</a>
            <?php elseif ($state === 'employer_ok'): ?>
                <i class="bi bi-patch-check-fill display-4 text-success"></i>
                <h4 class="mt-3">Email verified</h4>
                <p class="text-muted">An administrator will now review your employer account. You can log in and complete your company profile while you wait, but you can post jobs only after approval.</p>
                <a href="main.php?page=login" class="btn btn-primary">Log in</a>
            <?php elseif ($state === 'sent'): ?>
                <i class="bi bi-envelope-check display-4 text-primary"></i>
                <h4 class="mt-3">Check your email</h4>
                <p class="text-muted">If that address needs verification, we sent a new link. You can request another after a minute.</p>
            <?php else: ?>
                <?php if ($state === 'invalid'): ?>
                    <div class="alert alert-warning">This link is invalid, already used, or expired. Request a new one below.</div>
                <?php endif; ?>
                <h4 class="mb-3">Verify your email</h4>
                <?php if ($error): ?><div class="alert alert-danger"><?= $e($error) ?></div><?php endif; ?>
                <form method="post" class="text-start">
                    <input type="hidden" name="csrf" value="<?= Session::csrfToken() ?>">
                    <label class="form-label">Email address</label>
                    <input type="email" name="email" class="form-control mb-3" required value="<?= $e($prefill) ?>">
                    <button type="submit" class="btn btn-primary w-100">Send verification link</button>
                </form>
            <?php endif; ?>
            </div></div>
        </div>
    </div>
</div>