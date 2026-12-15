<?php
// frontend/edit_profile.php

require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Only logged-in users allowed
if (!isset($_SESSION['user'])) {
    header("Location: main.php?page=login");
    exit();
}

$db = Database::instantiate();
$userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;

if (!$userId) {
    header("Location: main.php?page=login");
    exit();
}

// Get current user data
$user = $db->select('users', '*', 'id = ?', [$userId]);
$user = $user ? $user[0] : null;

if (!$user) {
    header("Location: main.php?page=login");
    exit();
}

$msg = '';
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $msg = '<div class="alert alert-danger">The form has expired. Please refresh and try again.</div>';
    } else {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $cpassword = trim($_POST['cpassword'] ?? '');

    // Validate inputs
    if (!$username || !$email) {
        $msg = '<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i>Please fill in all required fields.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = '<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i>Invalid email format.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } elseif ($password && $password !== $cpassword) {
        $msg = '<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i>Passwords do not match.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } elseif ($password && strlen($password) < 6) {
        $msg = '<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i>Password must be at least 6 characters long.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    } else {
        // Check email uniqueness (excluding current user)
        $existing = $db->select('users', 'id', 'email = ? AND id != ?', [$email, $userId]);
        if ($existing) {
            $msg = '<div class="alert alert-warning alert-dismissible fade show"><i class="bi bi-exclamation-triangle me-2"></i>Email is already registered.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
        } else {
            // Prepare update data
            $data = [
                'username' => $username,
                'email' => $email,
                // Allow empty name
            ];
            if ($password) {
                $data['password'] = password_hash($password, PASSWORD_DEFAULT);
            }

            // Update user
            $updated = $db->update('users', $data, 'id = ?', [$userId]);
            if ($updated) {
                // Update session data
                $_SESSION['user']['username'] = $username;
                $_SESSION['user']['email'] = $email;
               

                $success = true;
                $msg = '<div class="alert alert-success alert-dismissible fade show"><i class="bi bi-check-circle me-2"></i>Profile updated successfully! Redirecting to profile...<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
                header("Refresh: 2; url=main.php?page=profile");
            } else {
                $msg = '<div class="alert alert-danger alert-dismissible fade show"><i class="bi bi-exclamation-circle me-2"></i>Failed to update profile. Please try again.<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
            }
        }
        }
    }
}
?>

<!-- Add Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="d-flex justify-content-center my-5">
    <div class="card shadow p-4" style="max-width: 400px; width: 100%;">
        <h3 class="text-center mb-4">Edit Profile</h3>

        <?php echo $msg; ?>

        <form method="POST" action="main.php?page=edit_profile">
            <input type="hidden" name="csrf" value="<?= htmlspecialchars(Session::csrfToken()) ?>">
            <div class="form-floating mb-3">
                <input type="text" name="username" class="form-control" id="username" 
                       required minlength="3" maxlength="50" value="<?php echo htmlspecialchars($user->username ?? ''); ?>" 
                       placeholder="Username">
                <label for="username">Username</label>
            </div>

            <div class="form-floating mb-3">
                <input type="email" name="email" class="form-control" id="email" 
                       required value="<?php echo htmlspecialchars($user->email ?? ''); ?>" 
                       placeholder="Email">
                <label for="email">Email</label>
            </div>

            

            <div class="form-floating mb-3 position-relative">
                <input type="password" name="password" class="form-control" id="password" 
                       minlength="6" placeholder="New Password">
                <label for="password">New Password (optional)</label>
                <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y me-2 p-0 text-secondary toggle-password" onclick="togglePassword('password', this)">
                    <i class="bi bi-eye"></i>
                </button>
            </div>

            <div class="form-floating mb-3 position-relative">
                <input type="password" name="cpassword" class="form-control" id="cpassword" 
                       minlength="6" placeholder="Confirm New Password">
                <label for="cpassword">Confirm New Password</label>
                <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y me-2 p-0 text-secondary toggle-password" onclick="togglePassword('cpassword', this)">
                    <i class="bi bi-eye"></i>
                </button>
            </div>

            <div class="mb-3">
                <label class="form-label">User Type</label>
                <p class="form-control-static"><?php echo htmlspecialchars(ucfirst($user->user_type ?? '')); ?></p>
            </div>

            <button type="submit" class="btn btn-primary w-100">Update Profile</button>
            <p class="text-center mt-3 mb-0">
                <a href="main.php?page=profile">Back to Profile</a>
            </p>
        </form>
    </div>
</div>

<script>
function togglePassword(id, button) {
    const field = document.getElementById(id);
    const icon = button.querySelector('i');
    
    if (field.type === "password") {
        field.type = "text";
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        field.type = "password";
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}
</script>