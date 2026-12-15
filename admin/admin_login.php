<?php
// admin/admin_login.php
require_once __DIR__ . '/../configs/bootstrap.php';
require_once ROOT . 'library/Session.php';
require_once ROOT . 'library/Config.php';
require_once ROOT . 'library/Database.php';

Session::start('JOB_PORTAL_ADMIN_SESSION');

$error = isset($_GET['timeout']) ? 'Your session expired. Please log in again.' : '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

    if (!Session::csrfValid($_POST['csrf_secure'] ?? null)) {
        $error = 'The form expired. Please try again.';
    } else {
        try {
            $db    = Database::instantiate();
            $admin = $db->select('users', '*', 'email = ? AND user_type = "admin"', [$email]);

            if (!empty($admin) && password_verify($password, $admin[0]->password)) {
                Session::regenerate();
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id']        = $admin[0]->id;
                $_SESSION['admin_role']      = 'admin';
                $_SESSION['admin_name']      = $admin[0]->username;
                $_SESSION['admin_email']     = $admin[0]->email;
                header('Location: index.php');
                exit;
            }
            // Same message for a wrong email or password
            $error = 'Invalid email or password.';
        } catch (Exception $e) {
            error_log('Admin login failed: ' . $e->getMessage());
            $error = 'Something went wrong. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerConnect - Admin Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="icon" href="../assets/favicon.ico" type="image/x-icon">
    <style>
        body { min-height: 100vh; font-family: 'Segoe UI', system-ui, sans-serif; color: #334155;
               background: url('../assets/img/dots-pattern.png'), linear-gradient(135deg, #2563eb, #1e40af); }
        .login-card { border-radius: 10px; overflow: hidden; background: #f8fafc;
                      box-shadow: 0 5px 15px rgba(0,0,0,.05); transition: .3s; }
        .login-card:hover { transform: translateY(-10px); box-shadow: 0 15px 30px rgba(0,0,0,.1); }
        .login-header { background: linear-gradient(135deg, #2563eb, #1e40af); color: #fff; padding: 2rem; text-align: center; }
        .form-label { font-weight: 500; color: #1e293b; }
        .form-control:focus { border-color: #2563eb; box-shadow: 0 0 0 .2rem rgba(37,99,235,.25); }
        .btn-primary { background: #2563eb; border-color: #2563eb; }
        .btn-primary:hover { background: #1e40af; border-color: #1e40af; }
    </style>
</head>
<body>
<main class="container">
    <div class="row justify-content-center align-items-center min-vh-100">
        <div class="col-md-5">
            <div class="login-card">
                <div class="login-header">
                    <h2 class="display-6 fw-bold mb-2"><i class="bi bi-lock-fill me-2"></i>Admin Login</h2>
                    <p class="lead mb-0">CareerConnect</p>
                </div>
                <div class="p-4">
                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></div>
                    <?php endif; ?>
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_secure" value="<?= Session::csrfToken() ?>">
                        <div class="mb-3">
                            <label for="email" class="form-label">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control form-control-lg" id="email" name="email" required value="<?= htmlspecialchars($email) ?>">
                            </div>
                        </div>
                        <div class="mb-4">
                            <label for="password" class="form-label">Password</label>
                            <div class="input-group">
                                <span class="input-group-text"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control form-control-lg" id="password" name="password" required>
                                <button type="button" class="btn btn-outline-primary" id="togglePassword" aria-label="Show password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100 py-3"><i class="bi bi-box-arrow-in-right me-2"></i>Login</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</main>
<script>
document.getElementById('togglePassword').addEventListener('click', function () {
    const field = document.getElementById('password');
    field.type = field.type === 'password' ? 'text' : 'password';
    this.querySelector('i').classList.toggle('bi-eye');
    this.querySelector('i').classList.toggle('bi-eye-slash');
});
</script>
</body>
</html>