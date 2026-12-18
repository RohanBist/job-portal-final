<?php
require_once __DIR__ . '/_guard.php';
// admin/add_user.php

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

// Load required files
require('../configs/configs.php');
require_once('../autoload.php');

// Ensure only admin can access
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$db = Database::instantiate();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $msg = '<div class="alert alert-danger">The form has expired. Please refresh and try again.</div>';
    } else {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $cpassword = trim($_POST['cpassword'] ?? '');
    $user_type = $_POST['user_type'] ?? '';

    // Validate inputs
    if (!$username || !$email || !$password || !$cpassword || !$user_type) {
        $msg = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    } elseif ($password !== $cpassword) {
        $msg = '<div class="alert alert-danger">Passwords do not match.</div>';
    } elseif (!in_array($user_type, ['seeker', 'employer', 'admin'])) {
        $msg = '<div class="alert alert-danger">Invalid user type selected.</div>';
    } else {
        $existing = $db->select('users', '*', 'email = ?', [$email]);
        if ($existing) {
            $msg = '<div class="alert alert-warning">Email is already registered.</div>';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $data = [
                'username'   => $username,
                'email'      => $email,
                'password'   => $hashedPassword,
                'user_type'  => $user_type,
                'created_at' => date('Y-m-d H:i:s')
            ];
            $insertId = $db->insert('users', $data);
            if ($insertId) {
                header("Location: manage_users.php?success=User added successfully");
                exit();
            } else {
                $msg = '<div class="alert alert-danger">Failed to add user. Please try again.</div>';
            }
        }
    }
    }
}

// Include header and navigation
require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Add New User</h2>
                    <p class="text-muted mb-0">Create a new user account</p>
                </div>
                <a href="manage_users.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Users
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card dashboard-card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="mb-4">New User Details</h4>

                    <?= $msg ?>

                    <form method="POST" novalidate>
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(Session::csrfToken()) ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required minlength="3" maxlength="50" 
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required 
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <input type="password" id="newUserPassword" name="password" class="form-control" required minlength="6" autocomplete="new-password">
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="newUserPassword" aria-label="Show password" title="Show password">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" id="confirmNewUserPassword" name="cpassword" class="form-control" required minlength="6" autocomplete="new-password">
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="confirmNewUserPassword" aria-label="Show password" title="Show password">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">User Type</label>
                            <select name="user_type" class="form-control" required>
                                <option value="" disabled selected>Select user type</option>
                                <option value="seeker" <?= ($_POST['user_type'] ?? '') === 'seeker' ? 'selected' : '' ?>>Job Seeker</option>
                                <option value="employer" <?= ($_POST['user_type'] ?? '') === 'employer' ? 'selected' : '' ?>>Employer</option>
                                <option value="admin" <?= ($_POST['user_type'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Add User</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.querySelectorAll('.toggle-password').forEach(function (button) {
    button.addEventListener('click', function () {
        const field = document.getElementById(this.dataset.target);
        const show = field.type === 'password';
        field.type = show ? 'text' : 'password';
        this.querySelector('i').classList.toggle('fa-eye', !show);
        this.querySelector('i').classList.toggle('fa-eye-slash', show);
        this.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        this.title = show ? 'Hide password' : 'Show password';
    });
});
</script>

<?php
// Include footer
require_once('layout/footer.php');
?>