<?php
// frontend/change-password.php - for logged-in job seekers and employers
require_once $root . 'helpers/password_reset.php';

if (!in_array($_SESSION['user']['user_type'] ?? '', ['seeker', 'employer'], true)) {
    header('Location: main.php?page=login');
    exit();
}

$db     = Database::instantiate();
$userId = (int) $_SESSION['user']['id'];
$e      = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$error  = '';
$done   = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current  = $_POST['current_password'] ?? '';
    $password = $_POST['password'] ?? '';
    $row = $db->select('users', 'password, email, username', 'id = ?', [$userId]);

    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'The form expired. Please try again.';
    } elseif (!$row || !password_verify($current, $row[0]->password)) {
        $error = 'Your current password is not correct.';
    } elseif ($err = password_rule_error($password)) {
        $error = $err;
    } elseif ($password !== ($_POST['cpassword'] ?? '')) {
        $error = 'The new passwords do not match.';
    } elseif ($password === $current) {
        $error = 'Choose a password different from the current one.';
    } else {
        password_set($db, $userId, $password);
        Session::regenerate();
        password_changed_notice($row[0]->email, $row[0]->username);
        $done = true;
    }
}
?>
<div class="container py-4">
    <div class="row"><div class="col-lg-6">
        <h1 class="h4 mb-3">Change password</h1>
        <div class="card"><div class="card-body p-4">
            <?php if ($done): ?><div class="alert alert-success">Your password was updated.</div><?php endif; ?>
            <?php if ($error): ?><div class="alert alert-danger"><?= $e($error) ?></div><?php endif; ?>
            <form method="post" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= Session::csrfToken() ?>">
                <label class="form-label">Current password</label>
                <div class="input-group mb-3">
                    <input type="password" id="currentPassword" name="current_password" class="form-control" autocomplete="current-password" required>
                    <button type="button" class="btn btn-outline-secondary toggle-password" data-target="currentPassword" aria-label="Show password" title="Show password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <label class="form-label">New password</label>
                <div class="input-group mb-1">
                    <input type="password" id="newPassword" name="password" class="form-control" autocomplete="new-password" required minlength="6">
                    <button type="button" class="btn btn-outline-secondary toggle-password" data-target="newPassword" aria-label="Show password" title="Show password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <div class="form-text mb-3">At least 6 characters, with letters and numbers.</div>
                <label class="form-label">Confirm new password</label>
                <div class="input-group mb-3">
                    <input type="password" id="confirmPassword" name="cpassword" class="form-control" autocomplete="new-password" required minlength="6">
                    <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirmPassword" aria-label="Show password" title="Show password">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </button>
                </div>
                <button type="submit" class="btn btn-primary">Update password</button>
                <a href="main.php?page=<?= ($_SESSION['user']['user_type'] === 'employer') ? 'edit-profileee' : 'profile' ?>" class="btn btn-outline-secondary ms-2">Back</a>
            </form>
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