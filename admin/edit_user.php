<?php
require_once __DIR__ . '/_guard.php';
// admin/edit_user.php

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

// Check for user ID
$user_id = $_GET['id'] ?? 0;
$db = Database::instantiate();
$user = $db->select('users', '*', 'id = ?', [$user_id]);

if (!$user || count($user) !== 1) {
    header("Location: manage_users.php?error=User not found");
    exit();
}
$user = $user[0];

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $msg = '<div class="alert alert-danger">The form has expired. Please refresh and try again.</div>';
    } else {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = trim($_POST['password'] ?? '');
    $user_type = $_POST['user_type'] ?? '';

    // Validate inputs
    if (!$username || !$email || !$user_type) {
        $msg = '<div class="alert alert-danger">Please fill in all required fields.</div>';
    } elseif (!in_array($user_type, ['seeker', 'employer', 'admin'])) {
        $msg = '<div class="alert alert-danger">Invalid user type selected.</div>';
    } else {
        $existing = $db->select('users', '*', 'email = ? AND id != ?', [$email, $user_id]);
        if ($existing) {
            $msg = '<div class="alert alert-warning">Email is already registered.</div>';
        } else {
            $data = [
                'username'   => $username,
                'email'      => $email,
                'user_type'  => $user_type
            ];
            if (!empty($password)) {
                $data['password'] = password_hash($password, PASSWORD_DEFAULT);
            }
            $updated = $db->update('users', $data, 'id = ?', [$user_id]);
            if ($updated) {
                header("Location: manage_users.php?success=User updated successfully");
                exit();
            } else {
                $msg = '<div class="alert alert-danger">Failed to update user. Please try again.</div>';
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
                    <h2 class="mb-2 fw-bold">Edit User</h2>
                    <p class="text-muted mb-0">Update user details</p>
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
                    <h4 class="mb-4">User Details</h4>

                    <?= $msg ?>

                    <form method="POST" novalidate>
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(Session::csrfToken()) ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required minlength="3" maxlength="50" 
                                   value="<?= htmlspecialchars($user->username) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required 
                                   value="<?= htmlspecialchars($user->email) ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password (leave blank to keep unchanged)</label>
                            <div class="input-group">
                                <input type="password" id="editUserPassword" name="password" class="form-control" minlength="6" autocomplete="new-password">
                                <button type="button" class="btn btn-outline-secondary toggle-password" data-target="editUserPassword" aria-label="Show password" title="Show password">
                                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                                </button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">User Type</label>
                            <select name="user_type" class="form-control" required>
                                <option value="seeker" <?= $user->user_type === 'seeker' ? 'selected' : '' ?>>Job Seeker</option>
                                <option value="employer" <?= $user->user_type === 'employer' ? 'selected' : '' ?>>Employer</option>
                                <option value="admin" <?= $user->user_type === 'admin' ? 'selected' : '' ?>>Admin</option>
                            </select>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Update User</button>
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