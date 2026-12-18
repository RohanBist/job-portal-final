<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = new User();
    $user->login();
}
?>

<!-- Add Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="d-flex justify-content-center align-items-center vh-100">
    <div class="card shadow p-4" style="max-width: 400px; width: 100%;">
        <h3 class="text-center mb-4">Login</h3>

        <?php if ($error = Session::get('error')): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>
        <?php if ($ok = Session::get('success')): ?>
    <div class="alert alert-success"><?= htmlspecialchars($ok) ?></div>
    <?php Session::delete('success'); ?>
<?php endif; ?>

        <form action="main.php?page=login" method="post">
            <div class="form-floating mb-3">
                <input type="email" name="email" class="form-control" id="loginEmail" placeholder="Email" required>
                <label for="loginEmail">Email</label>
            </div>

            <div class="form-floating mb-3 position-relative">
                <input type="password" name="password" class="form-control" id="loginPassword" placeholder="Password" required>
                <label for="loginPassword">Password</label>
                <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y me-2 p-0 text-secondary toggle-password" onclick="togglePassword('loginPassword', this)">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
<div class="text-end mb-3"><a href="main.php?page=forgot-password" class="small">Forgot password?</a></div>
            <button type="submit" class="btn btn-primary w-100">Login</button>
            <p class="text-center mt-3 mb-0">
                Don't have an account? <a href="main.php?page=register">Register here</a>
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