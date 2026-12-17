<?php
// frontend/edit-profileee.php  -  employer account settings
// (rendered inside layout/employer-shell-header.php)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db     = Database::instantiate();
$userId = (int) $_SESSION['user']['id'];
$found  = $db->select('users', '*', "id = ? AND user_type = 'employer'", [$userId]);
if (!$found) {
    header('Location: main.php?page=login');
    exit();
}
$user = $found[0];

if (empty($_SESSION['account_csrf'])) {
    $_SESSION['account_csrf'] = bin2hex(random_bytes(32));
}

$errors   = [];
$username = $user->username;
$email    = $user->email;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email    = trim($_POST['email'] ?? '');
    $current  = trim($_POST['current_password'] ?? '');

    if (!hash_equals($_SESSION['account_csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = 'Your session expired. Please reload the page.';
    }
    if (mb_strlen($username) < 3 || mb_strlen($username) > 50) { $errors[] = 'Username must be 3 to 50 characters.'; }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL))            { $errors[] = 'Please enter a valid email address.'; }
    if ($email !== $user->email && !password_verify($current, $user->password)) {
        $errors[] = 'Enter your correct current password to change your email.';
    }
    if (!$errors && $db->select('users', 'id', 'email = ? AND id != ?', [$email, $userId])) {
        $errors[] = 'That email is already registered.';
    }

    if (!$errors) {
        $data = ['username' => $username, 'email' => $email];
        if ($db->update('users', $data, 'id = ?', [$userId])) {
            $_SESSION['user']['username'] = $username;
            $_SESSION['user']['email']    = $email;
            header('Location: main.php?page=edit-profileee&saved=1');
            exit();
        }
        $errors[] = 'Could not update your account. Please try again.';
    }
}
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<style>
.ac { max-width: 720px; }
.ac .form-label { font-size: .8rem; font-weight: 600; color: #374151; }
.ac .form-control { border: 1px solid var(--sk-border); border-radius: 10px; padding: 10px 14px; font-size: .9rem; }
</style>

<div class="ac">
    <h1 class="sk-h1">Account settings</h1>
    <p class="sk-sub mb-4">Update your sign-in details.</p>

    <?php if (isset($_GET['saved'])): ?><div class="alert alert-success">Account updated.</div><?php endif; ?>
    <?php if ($errors): ?>
        <div class="alert alert-danger"><ul class="mb-0">
            <?php foreach ($errors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?>
        </ul></div>
    <?php endif; ?>

    <form method="post">
        <input type="hidden" name="csrf" value="<?= $e($_SESSION['account_csrf']) ?>">

        <div class="sk-card mb-3">
            <h2 class="h6 fw-bold mb-3">Account details</h2>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="username">Username</label>
                    <input class="form-control" id="username" name="username" required minlength="3" maxlength="50" value="<?= $e($username) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" required value="<?= $e($email) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="current_password">Current password</label>
                    <div class="input-group">
                        <input class="form-control" type="password" id="current_password" name="current_password" autocomplete="current-password">
                        <button type="button" class="btn btn-outline-secondary toggle-password" data-target="current_password" aria-label="Show password" title="Show password">
                            <i class="bi bi-eye" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="form-text">Needed only to change your email.</div>
                </div>
            </div>
        </div>

        <div class="sk-card mb-3">
            <h2 class="h6 fw-bold mb-1">Password</h2>
            <p class="small text-muted">Update your password separately.</p>
            <a href="main.php?page=change-password" class="sk-btn">Change password</a>
        </div>

        <button type="submit" class="sk-btn">Save changes</button>
    </form>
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