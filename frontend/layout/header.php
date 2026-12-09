<?php
ob_start();
require_once ROOT . 'helpers/job_rules.php';
auto_close_jobs();
//session_start(); // Make sure session is started before HTML

// Load notification helper if user is logged in
$notificationCount = 0;
$notifications = [];

if (isset($_SESSION['user'])) {
    try {
        require_once ROOT . 'helpers/notification_helper.php';

        
        if (function_exists('getUnreadNotificationCount')) {
            $notificationCount = @getUnreadNotificationCount($_SESSION['user']['id']);
        }
        
        if (function_exists('getUserNotifications')) {
            $notifications = @getUserNotifications($_SESSION['user']['id'], true, 5);
        }
    } catch (Exception $e) {
        // Silently fail - don't break the site
        error_log("Notification helper error: " . $e->getMessage());
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CareerConnect - Find Your Dream Job</title>
  <meta name="description" content="Connect with top employers and find your dream job with our advanced job portal.">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/animate.css/4.1.1/animate.min.css">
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
    
    /* FIX FOR FOOTER POSITIONING */
    html, body {
      height: 100%;
    }
    
    body {
      display: flex;
      flex-direction: column;
      min-height: 100vh;
      font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
      background-color: var(--light-color);
      color: #334155;
    }
    
    main {
      flex: 1 0 auto;
    }
    
    .hero-section {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      padding: 8rem 0 6rem;
      position: relative;
      overflow: hidden;
    }
    
    .hero-section::before {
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
    
    .navbar {
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }
    
    .navbar-brand {
      font-weight: 700;
      font-size: 1.5rem;
      color: var(--dark-color);
    }
    
    .nav-link {
      font-weight: 500;
      color: var(--dark-color);
      padding: 0.5rem 1rem;
      transition: all 0.3s ease;
    }
    
    .nav-link:hover {
      color: var(--primary-color);
    }
    
    .btn-primary {
      background-color: var(--primary-color);
      border-color: var(--primary-color);
      font-weight: 500;
      padding: 0.6rem 1.5rem;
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
    }
    
    .btn-outline-primary:hover {
      background-color: var(--primary-color);
      color: white;
    }
    
    .section-title {
      position: relative;
      display: inline-block;
      margin-bottom: 2rem;
    }
    
    .section-title::after {
      content: '';
      position: absolute;
      bottom: -10px;
      left: 0;
      width: 50px;
      height: 4px;
      background: var(--primary-color);
      border-radius: 2px;
    }
    
    .card {
      border: none;
      border-radius: 10px;
      box-shadow: 0 5px 15px rgba(0,0,0,0.05);
      transition: all 0.3s ease;
      overflow: hidden;
    }
    
    .card:hover {
      transform: translateY(-10px);
      box-shadow: 0 15px 30px rgba(0,0,0,0.1);
    }
    
    .category-icon {
      font-size: 2.5rem;
      color: var(--primary-color);
      margin-bottom: 1rem;
    }
    
    .testimonial-img {
      width: 70px;
      height: 70px;
      object-fit: cover;
      border: 3px solid var(--primary-color);
    }
    
    .job-search-card {
      background: white;
      border-radius: 10px;
      box-shadow: 0 10px 30px rgba(0,0,0,0.1);
      padding: 2rem;
      margin-top: -4rem;
      position: relative;
      z-index: 10;
    }
    
    .stats-item {
      text-align: center;
      padding: 1.5rem;
    }
    
    .stats-number {
      font-size: 2.5rem;
      font-weight: 700;
      color: var(--primary-color);
      margin-bottom: 0.5rem;
    }
    
    .stats-label {
      color: #64748b;
      font-size: 1rem;
    }
    
    .feature-icon {
      width: 60px;
      height: 60px;
      background: rgba(37, 99, 235, 0.1);
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 auto 1.5rem;
    }
    
    .feature-icon i {
      font-size: 1.5rem;
      color: var(--primary-color);
    }
    
    .newsletter-section {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      padding: 4rem 0;
      border-radius: 10px;
    }
    
    .newsletter-input {
      height: 50px;
      border: none;
      border-radius: 5px 0 0 5px;
    }
    
    .newsletter-btn {
      height: 50px;
      border-radius: 0 5px 5px 0;
      background-color: var(--dark-color);
      border: none;
    }
    
    /* Notification badge styles */
    .notification-badge {
      position: absolute;
      top: -5px;
      right: -5px;
      font-size: 0.7rem;
      padding: 0.2rem 0.4rem;
    }
    
    .notification-dropdown {
      width: 350px;
      max-height: 400px;
      overflow-y: auto;
    }
    
    .notification-item {
      border-left: 3px solid transparent;
      transition: all 0.2s ease;
    }
    
    .notification-item.unread {
      border-left-color: var(--primary-color);
      background-color: rgba(37, 99, 235, 0.05);
    }
    
    .notification-item:hover {
      background-color: rgba(0, 0, 0, 0.03);
    }
  </style>
  <link href="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.css" rel="stylesheet">
  <link rel="stylesheet" href="<?php echo HTTP; ?>assets/css/chatbot.css">
</head>
<body class="d-flex flex-column min-vh-100">
   <nav class="navbar navbar-expand-lg navbar-light bg-white sticky-top">
  <div class="container">
    <?php if (isset($_SESSION['user']) && $_SESSION['user']['user_type'] === 'employer'): ?>
      <!-- Employer logo link -->
      <a class="navbar-brand" href="main.php?page=employer-dashboard">
        <i class="bi bi-briefcase-fill text-primary me-2"></i>
        CareerConnect
      </a>
    <?php else: ?>
      <!-- Non-employer logo link -->
      <a class="navbar-brand" href="main.php?page=home">
        <i class="bi bi-briefcase-fill text-primary me-2"></i>
        CareerConnect
      </a>
    <?php endif; ?>
    
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">

        <?php if (!isset($_SESSION['user'])): ?>
            <!-- Not logged in -->
            <li class="nav-item"><a href="main.php?page=home" class="nav-link active">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="main.php?page=jobs">Browse Jobs</a></li>
            <li class="nav-item"><a class="nav-link" href="main.php?page=companies">Companies</a></li>
            <li class="nav-item"><a class="nav-link" href="#categories">Categories</a></li>
            <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
            <li class="nav-item ms-lg-2">
                <a class="btn btn-primary" href="main.php?page=login">Sign In</a>
            </li>

        <?php elseif ($_SESSION['user']['user_type'] === 'employer'): ?>
            <!-- Employer logged in -->
            <li class="nav-item"><a href="main.php?page=employer-dashboard" class="nav-link">Dashboard</a></li>
            <li class="nav-item"><a href="main.php?page=post_job" class="nav-link">Post Job</a></li>
            <li class="nav-item"><a href="main.php?page=edit-company" class="nav-link">Company Profile</a></li>
            
            

            <li class="nav-item dropdown ms-lg-2">
                <a class="nav-link dropdown-toggle btn btn-primary text-white" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['user']['username']); ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                   <li>
                <a class="dropdown-item" href="main.php?page=edit-profileee">
                  <i class="bi bi-person-lines-fill me-2"></i> Edit Profile
                </a>
              </li>
                    <li>
                        <a class="dropdown-item" href="main.php?page=logout">
                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </li>

        <?php else: ?>
            <!-- Job seeker logged in -->
            <li class="nav-item"><a href="main.php?page=home" class="nav-link">Home</a></li>
            <li class="nav-item"><a class="nav-link" href="main.php?page=jobs">Browse Jobs</a></li>
            <li class="nav-item"><a class="nav-link" href="main.php?page=companies">Companies</a></li>
            <li class="nav-item"><a class="nav-link" href="#categories">Categories</a></li>
            <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
            
            <!-- Notification Bell for Job Seeker -->
            <li class="nav-item dropdown">
                <a class="nav-link position-relative" href="#" id="notificationDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-bell fs-5"></i>
                    <?php if (isset($notificationCount) && $notificationCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" style="font-size: 0.7rem; padding: 0.2rem 0.4rem;">
                            <?= $notificationCount < 10 ? $notificationCount : '9+' ?>
                        </span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" style="width: 350px; max-height: 400px; overflow-y: auto;" aria-labelledby="notificationDropdown">
                    <li><h6 class="dropdown-header">Notifications</h6></li>
                    <?php
                    if (!empty($notifications)):
                        foreach ($notifications as $notification): ?>
                            <li>
                                <a class="dropdown-item" href="main.php?page=notifications">
                                    <div class="fw-bold"><?= htmlspecialchars($notification->title) ?></div>
                                    <small class="text-muted"><?= substr(htmlspecialchars($notification->message), 0, 50) ?>...</small>
                                    <div class="text-muted small mt-1"><?= date('M j, g:i a', strtotime($notification->created_at)) ?></div>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <li><span class="dropdown-item text-muted">No new notifications</span></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-center text-primary" href="main.php?page=notifications">View All Notifications</a></li>
                </ul>
            </li>

            <li class="nav-item dropdown ms-lg-2">
                <a class="nav-link dropdown-toggle btn btn-primary text-white" href="#" id="profileDropdown" role="button" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i> <?= htmlspecialchars($_SESSION['user']['username']); ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                    
                    <li>
                      <a class="dropdown-item" href="main.php?page=profile">
                          <i class="bi bi-person-lines-fill me-2"></i> Profile
                      </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="main.php?page=logout">
                            <i class="bi bi-box-arrow-right me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </li>
        <?php endif; ?>

      </ul>
    </div>
  </div>
</nav>

<main class="flex-grow-1">