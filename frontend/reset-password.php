<?php
// frontend/reset-password.php - opened from the emailed link
require_once $root . 'helpers/password_reset.php';

$db    = Database::instantiate();
$e     = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$token = is_string($_GET['token'] ?? $_POST['token'] ?? null) ? ($_GET['token'] ?? $_POST['token']) : '';
$user  = password_reset_find($db, $token);
$error = '';

if ($user && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $password = $_POST['password'] ?? '';
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'The form expired. Please try again.';
    } elseif ($err = password_rule_error($password)) {
        $error = $err;
    } elseif ($password !== ($_POST['cpassword'] ?? '')) {
        $error = 'Passwords do not match.';
    } else {
        password_set($db, $user->id, $password);
        password_changed_notice($user->email, $user->username);
        $_SESSION['success'] = 'Your password was updated. Please log in.';
        header('Location: main.php?page=login');
        exit();
    }
}
?>
<div class="container mt-5">
    <div class="row justify-content-center"><div class="col-md-5">
        <div class="card shadow-sm"><div class="card-body p-4">
        <?php if (!$user): ?>
            <div class="text-center">
                <i class="bi bi-exclamation-triangle display-4 text-warning"></i>
                <h4 class="mt-3">Link not valid</h4>
                <p class="text-muted">This reset link is invalid, already used, or expired.</p>
                <a href="main.php?page=forgot-password" class="btn btn-primary">Request a new link</a>
            </div>
        <?php else: ?>
            <h4 class="mb-3">Choose a new password</h4>
            <?php if ($error): ?><div class="alert alert-danger"><?= $e($error) ?></div><?php endif; ?>
            <form method="post">
                <input type="hidden" name="csrf" value="<?= Session::csrfToken() ?>">
                <input type="hidden" name="token" value="<?= $e($token) ?>">
                <label class="form-label">New password</label>
                <div class="input-group mb-1">
                    <input type="password" id="resetPassword" name="password" class="form-control" autocomplete="new-password" required minlength="6">
                    <button type="button" class="btn btn-outline-secondary toggle-password" data-target="resetPassword" aria-label="Show password" title="Show password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="form-text mb-3">At least 6 characters, with letters and numbers.</div>
                <label class="form-label">Confirm new password</label>
                <div class="input-group mb-3">
                    <input type="password" id="confirmResetPassword" name="cpassword" class="form-control" autocomplete="new-password" required minlength="6">
                    <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirmResetPassword" aria-label="Show password" title="Show password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <button type="submit" class="btn btn-primary w-100">Update password</button>
            </form>
        <?php endif; ?>
        </div></div>
    </div></div>
</div>
<script>
document.querySelectorAll('.toggle-password').forEach(function (button) {
    button.addEventListener('click', function () {
        const field = document.getElementById(this.dataset.target);
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        this.querySelector('i').classList.toggle('bi-eye', !show);
        this.querySelector('i').classList.toggle('bi-eye-slash', show);
        this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        this.title = show ? 'Hide password' : 'Show password';
    });
});
</script>