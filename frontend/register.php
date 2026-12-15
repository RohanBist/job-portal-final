<?php
// frontend/register.php


require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

$msg = '';
$showSuccessPopup = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $msg = '<div class="alert alert-danger">The form has expired. Please refresh and try again.</div>';
    } else {
    $username  = trim($_POST['username'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
$cpassword = $_POST['cpassword'] ?? '';
    $role      = $_POST['user_type'] ?? '';
    $posterType  = $_POST['poster_type'] ?? 'company';
$companyName = trim($_POST['company_name'] ?? '');

    // Validate inputs
    if (!$username || !$email || !$password || !$cpassword || !$role) {
        $msg = '<div class="alert alert-danger">Please fill in all required fields.</div>';
     } elseif (strlen($password) < 6 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $msg = '<div class="alert alert-danger">Password needs at least 6 characters, with letters and numbers.</div>';
     }
    elseif ($password !== $cpassword) {
        $msg = '<div class="alert alert-danger">Passwords do not match.</div>';
    } elseif (!in_array($role, ['seeker', 'employer'])) {
        $msg = '<div class="alert alert-danger">Invalid user type selected.</div>';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $msg = '<div class="alert alert-danger">Please enter a valid email address.</div>';
    } elseif (!preg_match('/@gmail\.com$/', $email)) {
        $msg = '<div class="alert alert-danger">Only Gmail addresses are allowed.</div>';
    }elseif ($role === 'employer' && !in_array($posterType, ['company', 'individual'], true)) {
    $msg = '<div class="alert alert-danger">Please choose how you will post jobs.</div>';
} elseif (mb_strlen($companyName) > 100) {
    $msg = '<div class="alert alert-danger">Company name must be 100 characters or fewer.</div>';
}
    else {
        $db = Database::instantiate();
        $existing = $db->select('users', '*', 'email = ?', [$email]);

        if ($existing) {
            $msg = '<div class="alert alert-warning">Email is already registered.</div>';
        } else {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $data = [
                'username'   => $username,
                'email'      => $email,
                'password'   => $hashedPassword,
                'user_type'  => $role,
                'created_at' => date('Y-m-d H:i:s')
            ];
            $insertId = $db->insert('users', $data);
            if ($insertId) {
                $showSuccessPopup = true;
                if ($role === 'employer') {
                    $db->insert('companies', [
                        'user_id'      => $insertId,
                        'company_name' => ($posterType === 'company' && $companyName !== '') ? $companyName : $username,
                        'poster_type'  => $posterType,
                    ]);
                }
            } else {
                $msg = '<div class="alert alert-danger">Registration failed. Please try again.</div>';
            }
        }
        }
    }
}
?>

<!-- Add Bootstrap Icons -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<!-- Registration form -->
<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h4 class="mb-4 text-center">Register</h4>

                    <?= $msg ?>

                    <form method="post" novalidate id="registrationForm">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(Session::csrfToken()) ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required 
                                   minlength="3" maxlength="50" 
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required 
                                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>"
                                   placeholder="example@gmail.com">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="password" 
                                       class="form-control" required minlength="6"
                                       placeholder="At least 6 characters">
                                <button type="button" class="btn btn-outline-secondary toggle-password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" name="cpassword" id="cpassword" 
                                       class="form-control" required minlength="6">
                                <button type="button" class="btn btn-outline-secondary toggle-password">
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                            <div class="form-text" id="passwordMatchText"></div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Register As</label>
                            <select name="user_type" id="user_type" class="form-control" required>
                                <option value="seeker" <?= ($_POST['user_type'] ?? '') === 'seeker' ? 'selected' : '' ?>>Job Seeker</option>
                                <option value="employer" <?= ($_POST['user_type'] ?? '') === 'employer' ? 'selected' : '' ?>>Employer</option>
                            </select>
                        </div>

                        <div id="employerFields" style="display:none;">
                            <div class="mb-3">
                                <label class="form-label">Posting jobs as</label>
                                <select name="poster_type" id="poster_type" class="form-control">
                                    <option value="company" <?= ($_POST['poster_type'] ?? 'company') === 'company' ? 'selected' : '' ?>>A company / organization</option>
                                    <option value="individual" <?= ($_POST['poster_type'] ?? '') === 'individual' ? 'selected' : '' ?>>An individual (e.g. freelance work)</option>
                                </select>
                            </div>
                            <div class="mb-3" id="companyNameGroup">
                                <label class="form-label">Company name <span class="text-muted">(optional)</span></label>
                                <input type="text" name="company_name" class="form-control" maxlength="100"
                                       value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>">
                                <div class="form-text">Leave blank to use your username. You can change it later in Company Profile.</div>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100">Register</button>
                    </form>

                    <p class="mt-3 text-center">Already have an account? <a href="main.php?page=login">Login here</a></p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const userType = document.getElementById('user_type');
    const employerFields = document.getElementById('employerFields');
    const posterType = document.getElementById('poster_type');
    const companyNameGroup = document.getElementById('companyNameGroup');

    function syncEmployerFields() {
        employerFields.style.display = userType.value === 'employer' ? 'block' : 'none';
        companyNameGroup.style.display = posterType.value === 'company' ? 'block' : 'none';
    }
    userType.addEventListener('change', syncEmployerFields);
    posterType.addEventListener('change', syncEmployerFields);
    syncEmployerFields();

    // Password visibility toggle with icons
    const toggleButtons = document.querySelectorAll('.toggle-password');
    toggleButtons.forEach(button => {
        button.addEventListener('click', function() {
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            
            if (input.type === 'password') {
                input.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                input.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
    });

    // Password validation
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('cpassword');
    const passwordMatchText = document.getElementById('passwordMatchText');
    
    // Check password match
    function checkPasswordMatch() {
        if (passwordInput.value && confirmPasswordInput.value) {
            if (passwordInput.value === confirmPasswordInput.value) {
                passwordMatchText.textContent = 'Passwords match';
                passwordMatchText.style.color = 'green';
            } else {
                passwordMatchText.textContent = 'Passwords do not match';
                passwordMatchText.style.color = 'red';
            }
        } else {
            passwordMatchText.textContent = '';
        }
    }
    
    confirmPasswordInput.addEventListener('input', checkPasswordMatch);
    passwordInput.addEventListener('input', checkPasswordMatch);

    // Email validation (Gmail only)
    const emailInput = document.querySelector('input[name="email"]');
    emailInput.addEventListener('blur', function() {
        const email = this.value.trim();
        if (email && !email.endsWith('@gmail.com')) {
            alert('Please use a Gmail address (example@gmail.com)');
        }
    });

    // Form validation before submit
    document.getElementById('registrationForm').addEventListener('submit', function(e) {
        const password = passwordInput.value;
        const email = emailInput.value;
        
        // Check password contains both letters and numbers
        if (!/[a-zA-Z]/.test(password) || !/[0-9]/.test(password)) {
            e.preventDefault();
            alert('Password must contain both letters and numbers');
            return;
        }
        
        // Check email is Gmail
        if (!email.endsWith('@gmail.com')) {
            e.preventDefault();
            alert('Please use a Gmail address (example@gmail.com)');
            return;
        }
    });
});
</script>

<?php if ($showSuccessPopup): ?>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
    Swal.fire({
        icon: 'success',
        title: 'Registration Successful',
        text: 'Your account has been created. You will be redirected to login.',
        allowOutsideClick: false,
        confirmButtonText: 'Go to Login'
    }).then(() => {
        window.location.href = 'main.php?page=login';
    });
    </script>
<?php endif; ?>