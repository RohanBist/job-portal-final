<?php
// admin/admin_login.php
// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

// Load required files
require('../configs/configs.php'); // This loads your config array
require_once('../autoload.php');

// DEBUG: Check what's being loaded
echo "<!-- DEBUG: ROOT: " . ROOT . " -->\n";
echo "<!-- DEBUG: Config array loaded: " . (isset($GLOBALS['configs']) ? 'YES' : 'NO') . " -->\n";

// Manually load Config class if not autoloaded
if (!class_exists('Config')) {
    $configClassFile = ROOT . 'library/Config.php';
    if (file_exists($configClassFile)) {
        require_once($configClassFile);
        echo "<!-- DEBUG: Manually loaded Config class -->\n";
    } else {
        die("Config class not found at: $configClassFile");
    }
}

// Manually load Database class if not autoloaded
if (!class_exists('Database')) {
    $databaseFile = ROOT . 'library/Database.php';
    if (file_exists($databaseFile)) {
        require_once($databaseFile);
        echo "<!-- DEBUG: Manually loaded Database.php -->\n";
    } else {
        die("Database class not found at: $databaseFile");
    }
}

// Test the Config class
echo "<!-- DEBUG: Config::get test: " . Config::get('database/host') . " -->\n";

// Process login if form submitted
$error = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = $_POST['email'];
    $password = $_POST['password'];
    
    try {
        // Debug output
        echo "<!-- DEBUG: Email: $email -->\n";
        
        // Check if user exists and is admin
        $db = Database::instantiate();
        echo "<!-- DEBUG: Database instantiated successfully -->\n";
        
        $admin = $db->select('users', '*', 'email = ? AND user_type = "admin"', [$email]);
        
        // Debug the query result
        echo "<!-- DEBUG: Admin result count: " . count($admin) . " -->\n";
        
        if ($admin && !empty($admin)) {
            // Debug the stored password hash
            echo "<!-- DEBUG: Stored hash: " . $admin[0]->password . " -->\n";
            echo "<!-- DEBUG: Input password: $password -->\n";
            
            $passwordMatch = password_verify($password, $admin[0]->password);
            echo "<!-- DEBUG: Password match: " . ($passwordMatch ? 'YES' : 'NO') . " -->\n";
            echo "<!-- DEBUG: User type: " . $admin[0]->user_type . " -->\n";
            
            if ($passwordMatch && $admin[0]->user_type === 'admin') {
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = $admin[0]->id;
                $_SESSION['admin_name'] = $admin[0]->username;
                $_SESSION['admin_email'] = $admin[0]->email;
                
                // Redirect to admin index.php
                header('Location: index.php');
                exit;
            } else {
                $error = "Invalid credentials or not an admin user";
            }
        } else {
            $error = "No admin user found with that email";
        }
    } catch (Exception $e) {
        $error = "Database error: " . $e->getMessage();
        echo "<!-- DEBUG: Exception: " . $e->getMessage() . " -->\n";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CareerConnect - Admin Login</title>
    <meta name="description" content="Admin login for CareerConnect job portal management system.">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css">
    <link rel="icon" href="../assets/favicon.ico" type="image/x-icon">
    <style>
        :root {
            --primary-color: #2563eb;
            --secondary-color: #1e40af;
            --accent-color: #3b82f6;
            --dark-color: #1e293b;
            --light-color: #f8fafc;
            --success-color: #10b981;
        }

        html, body {
            height: 100%;
        }

        body {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: #334155;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: url('../assets/img/dots-pattern.png') repeat;
            opacity: 0.1;
            pointer-events: none;
        }

        main {
            flex: 1 0 auto;
        }

        .login-card {
            border: none;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            background: var(--light-color);
            transition: all 0.3s ease;
            overflow: hidden;
        }

        .login-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 30px rgba(0,0,0,0.1);
        }

        .login-header {
            background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
            color: white;
            padding: 2rem;
            text-align: center;
            border-top-left-radius: 10px;
            border-top-right-radius: 10px;
        }

        .login-form {
            padding: 2rem;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(37, 99, 235, 0.25);
        }

        .btn-primary {
            background-color: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            padding: 0.6rem 1.5rem;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .btn-primary:hover {
            background-color: var(--secondary-color);
            border-color: var(--secondary-color);
            transform: translateY(-2px);
        }

        .btn-outline-primary {
            color: var(--primary-color);
            border-color: var(--primary-color);
            font-weight: 500;
            border-radius: 6px;
        }

        .btn-outline-primary:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-toggle-password {
            background-color: var(--light-color);
            border-color: #d1d5db;
            color: var(--primary-color);
        }

        .btn-toggle-password:hover {
            background-color: var(--primary-color);
            color: white;
        }

        .form-label {
            font-weight: 500;
            color: var(--dark-color);
        }

        .input-group-text {
            background-color: var(--light-color);
            border-color: #d1d5db;
        }

        .alert {
            border-radius: 6px;
            background-color: #fee2e2;
            color: #b91c1c;
        }

        .section-title {
            position: relative;
            display: inline-block;
            margin-bottom: 1rem;
        }

        .section-title::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 0;
            width: 50px;
            height: 4px;
            background: var(--primary-color);
            border-radius: 2px;
        }
    </style>
</head>
<body>
    <main class="flex-grow-1">
        <div class="container">
            <div class="row justify-content-center align-items-center min-vh-100">
                <div class="col-md-5" data-aos="fade-up">
                    <div class="login-card">
                        <div class="login-header">
                            <h2 class="section-title display-6 fw-bold mb-2"><i class="bi bi-lock-fill me-2"></i>Admin Login</h2>
                            <p class="lead text-white mb-0">CareerConnect</p>
                        </div>
                        <div class="login-form">
                            <?php if (!empty($error)): ?>
                                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                    <i class="bi bi-exclamation-circle me-2"></i>
                                    <?php echo htmlspecialchars($error); ?>
                                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" action="">
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email Address</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                        <input type="email" class="form-control form-control-lg" id="email" name="email" required value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                                    </div>
                                </div>
                                <div class="mb-4">
                                    <label for="password" class="form-label">Password</label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-key"></i></span>
                                        <input type="password" class="form-control form-control-lg" id="password" name="password" required>
                                        <button type="button" class="btn btn-toggle-password" id="togglePassword">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary w-100 py-3">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Login
                                </button>
                            </form>
                            
                            
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
    <script>
        AOS.init({
            duration: 800,
            offset: 120,
            easing: 'ease-in-out',
            once: true,
            mirror: false
        });

        // Add hover effect to footer links
        document.querySelectorAll('.hover-text-white').forEach(link => {
            link.addEventListener('mouseover', () => {
                link.classList.remove('text-white-50');
                link.classList.add('text-white');
            });
            link.addEventListener('mouseout', () => {
                link.classList.remove('text-white');
                link.classList.add('text-white-50');
            });
        });

        // Show/Hide Password Toggle
        const togglePassword = document.querySelector('#togglePassword');
        const passwordInput = document.querySelector('#password');
        togglePassword.addEventListener('click', () => {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            togglePassword.querySelector('i').classList.toggle('bi-eye');
            togglePassword.querySelector('i').classList.toggle('bi-eye-slash');
        });
    </script>
</body>
</html>