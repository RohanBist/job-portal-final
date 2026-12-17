<?php
// frontend/register.php
require_once $root . 'helpers/email_verification.php';

$msg = '';
$registered = false;
$mailSent = false;
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username    = trim($_POST['username'] ?? '');
    $email       = strtolower(trim($_POST['email'] ?? ''));
    $password    = $_POST['password'] ?? '';
    $cpassword   = $_POST['cpassword'] ?? '';
    $role        = $_POST['user_type'] ?? '';
    $posterType  = $_POST['poster_type'] ?? 'company';
    $companyName = trim($_POST['company_name'] ?? '');

    $error = null;
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'The form expired. Please try again.';
    } elseif ($username === '' || $email === '' || $password === '' || $cpassword === '' || $role === '') {
        $error = 'Please fill in all required fields.';
    } elseif (mb_strlen($username) < 3 || mb_strlen($username) > 50) {
        $error = 'Username must be 3 to 50 characters.';
    } elseif (!in_array($role, ['seeker', 'employer'], true)) {
        $error = 'Invalid user type selected.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 254) {
        $error = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = 'Password needs at least 6 characters, with letters and numbers.';
    } elseif ($password !== $cpassword) {
        $error = 'Passwords do not match.';
    } elseif ($role === 'employer' && !in_array($posterType, ['company', 'individual'], true)) {
        $error = 'Please choose how you will post jobs.';
    } elseif (mb_strlen($companyName) > 100) {
        $error = 'Company name must be 100 characters or fewer.';
    }

    if (!$error) {
        $db = Database::instantiate();
        if ($db->select('users', 'id', 'email = ?', [$email])) {
            $error = 'Email is already registered.';
        } else {
            try {
                $db->beginTransaction();
                $data = [
                    'username'   => $username,
                    'email'      => $email,
                    'password'   => password_hash($password, PASSWORD_DEFAULT),
                    'user_type'  => $role,
                    'created_at' => date('Y-m-d H:i:s'),
                ];
                if ($role === 'employer') {
                    $data['employer_status'] = 'Pending';
                }
                $userId = $db->insert('users', $data);
                if ($role === 'employer') {
                    $db->insert('companies', [
                        'user_id'      => $userId,
                        'company_name' => ($posterType === 'company' && $companyName !== '') ? $companyName : $username,
                        'poster_type'  => $posterType,
                    ]);
                }
                $db->commit();

                $registered = true;
                $mailSent = send_verification_email($db, $userId, $email, $username);
                $_SESSION['pending_verify_email'] = $email;
            } catch (Throwable $ex) {
                $db->rollBack();
                error_log('Registration failed: ' . $ex->getMessage());
                $error = 'Registration failed. Please try again.';
            }
        }
    }
    if ($error) {
        $msg = '<div class="alert alert-danger">' . $e($error) . '</div>';
    }
}
?>

<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

<div class="container mt-5">
    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                <?php if ($registered): ?>
                    <div class="text-center py-3">
                        <i class="bi bi-envelope-check display-4 text-primary"></i>
                        <h4 class="mt-3">Check your email</h4>
                        <?php if ($mailSent): ?>
                            <p class="text-muted">We sent a verification link to <strong><?= $e($email) ?></strong>. It expires in <?= VERIFY_LINK_HOURS ?> hours.</p>
                        <?php else: ?>
                            <p class="text-muted">Your account was created, but we could not send the email. Use the button below to try again.</p>
                        <?php endif; ?>
                        <?php if ($role === 'employer'): ?>
                            <p class="small text-muted">After you verify, an administrator will review your employer account before you can post jobs.</p>
                        <?php endif; ?>
                        <a href="main.php?page=verify-email" class="btn btn-outline-primary">Didn't get it? Send again</a>
                    </div>
                <?php else: ?>
                    <h4 class="mb-4 text-center">Register</h4>
                    <?= $msg ?>
                    <form method="post" novalidate id="registrationForm">
                        <input type="hidden" name="csrf" value="<?= Session::csrfToken() ?>">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control" required minlength="3" maxlength="50" value="<?= $e($_POST['username'] ?? '') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" required value="<?= $e($_POST['email'] ?? '') ?>" placeholder="you@example.com">
                            <div class="form-text">We will send a verification link to this address.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <div class="input-group">
                                <input type="password" name="password" id="password" class="form-control" required minlength="6" placeholder="At least 6 characters, letters and numbers">
                                <button type="button" class="btn btn-outline-secondary toggle-password"><i class="bi bi-eye"></i></button>
                            </div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm Password</label>
                            <div class="input-group">
                                <input type="password" name="cpassword" id="cpassword" class="form-control" required minlength="6">
                                <button type="button" class="btn btn-outline-secondary toggle-password"><i class="bi bi-eye"></i></button>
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
                            <div class="alert alert-info small">Employer accounts are reviewed by an administrator before you can post jobs.</div>
                            <div class="mb-3">
                                <label class="form-label">Posting jobs as</label>
                                <select name="poster_type" id="poster_type" class="form-control">
                                    <option value="company" <?= ($_POST['poster_type'] ?? 'company') === 'company' ? 'selected' : '' ?>>A company / organization</option>
                                    <option value="individual" <?= ($_POST['poster_type'] ?? '') === 'individual' ? 'selected' : '' ?>>An individual (e.g. freelance work)</option>
                                </select>
                            </div>
                            <div class="mb-3" id="companyNameGroup">
                                <label class="form-label">Company name <span class="text-muted">(optional)</span></label>
                                <input type="text" name="company_name" class="form-control" maxlength="100" value="<?= $e($_POST['company_name'] ?? '') ?>">
                                <div class="form-text">Leave blank to use your username. You can change it later in Company Profile.</div>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary w-100">Register</button>
                    </form>
                    <p class="mt-3 text-center">Already have an account? <a href="main.php?page=login">Login here</a></p>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php if (!$registered): ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const userType = document.getElementById('user_type');
    const employerFields = document.getElementById('employerFields');
    const posterType = document.getElementById('poster_type');
    const companyNameGroup = document.getElementById('companyNameGroup');
    function sync() {
        employerFields.style.display = userType.value === 'employer' ? 'block' : 'none';
        companyNameGroup.style.display = posterType.value === 'company' ? 'block' : 'none';
    }
    userType.addEventListener('change', sync);
    posterType.addEventListener('change', sync);
    sync();

    document.querySelectorAll('.toggle-password').forEach(function (button) {
        button.addEventListener('click', function () {
            const input = this.parentElement.querySelector('input');
            const icon = this.querySelector('i');
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            icon.classList.toggle('bi-eye', !show);
            icon.classList.toggle('bi-eye-slash', show);
        });
    });

    const pw = document.getElementById('password');
    const cpw = document.getElementById('cpassword');
    const note = document.getElementById('passwordMatchText');
    function check() {
        if (pw.value && cpw.value) {
            const ok = pw.value === cpw.value;
            note.textContent = ok ? 'Passwords match' : 'Passwords do not match';
            note.style.color = ok ? 'green' : 'red';
        } else { note.textContent = ''; }
    }
    pw.addEventListener('input', check);
    cpw.addEventListener('input', check);

    document.getElementById('registrationForm').addEventListener('submit', function (e) {
        if (!/[a-zA-Z]/.test(pw.value) || !/[0-9]/.test(pw.value)) {
            e.preventDefault();
            alert('Password must contain both letters and numbers');
        }
    });
});
</script>
<?php endif; ?>