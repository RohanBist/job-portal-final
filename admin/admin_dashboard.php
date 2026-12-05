<?php
// admin/admin_dashboard.php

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

// Get key stats for dashboard
$totalEmployers = $db->count("users", "user_type = ?", ["employer"]) ?? 0;
$totalSeekers = $db->count("users", "user_type = ?", ["seeker"]);
$totalJobs = $db->count("jobs");
$pendingApps = $db->count("applications", "status = ?", ["Pending"]);

// Get secondary stats
$totalAdmins = $db->count("users", "user_type = ?", ["admin"]) ?? 0;
$pendingJobs = $db->count("jobs", "status = ?", ["pending"]);
$openJobs = $db->count("jobs", "status = ?", ["Open"]);
$closedJobs = $db->count("jobs", "status = ?", ["Closed"]);
$jobCategories = $db->count("job_categories");

// Get recent activities
$recentJobs = $db->select("jobs", "*", "", array(), "ORDER BY posted_at DESC LIMIT 3");
$recentUsers = $db->select("users", "*", "", array(), "ORDER BY created_at DESC LIMIT 3");
?>

<!-- CONTENT ONLY - NO HTML/HEAD/BODY TAGS -->
<div class="container-fluid p-4">
    <!-- Header -->
    <div class="row mb-4">
        <div class="col-12">
            <h2 class="mb-2 fw-bold">Admin Dashboard</h2>
            <p class="text-muted mb-0">Welcome, <?php echo htmlspecialchars($_SESSION['admin_name']); ?>! Here's a quick overview.</p>
        </div>
    </div>

    <!-- Key Stats Cards -->
    <div class="row mb-4 g-4">
        <!-- Employers Card -->
        <div class="col-xl-3 col-md-6">
            <div class="card dashboard-card border-0 bg-primary text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-user"></i>
                    </div>
                    <h6 class="card-title mb-1">Employers</h6>
                    <h3 class="mb-0 fw-bold"><?= $totalEmployers ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Job Seekers Card -->
        <div class="col-xl-3 col-md-6">
            <div class="card dashboard-card border-0 bg-success text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-users"></i>
                    </div>
                    <h6 class="card-title mb-1">Job Seekers</h6>
                    <h3 class="mb-0 fw-bold"><?= $totalSeekers ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Total Jobs Card -->
        <div class="col-xl-3 col-md-6">
            <div class="card dashboard-card border-0 bg-info text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h6 class="card-title mb-1">Total Jobs</h6>
                    <h3 class="mb-0 fw-bold"><?= $totalJobs ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Pending Apps Card -->
        <div class="col-xl-3 col-md-6">
            <div class="card dashboard-card border-0 bg-warning text-dark p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h6 class="card-title mb-1">Pending Applications</h6>
                    <h3 class="mb-0 fw-bold"><?= $pendingApps ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Notifications -->
    <?php if ($pendingJobs > 0 || $pendingApps > 0): ?>
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0">
                <div class="card-body">
                    <h5 class="card-title mb-3">Action Required</h5>
                    <?php if ($pendingJobs > 0): ?>
                    <div class="alert alert-warning mb-2 py-2 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-exclamation-circle me-2"></i> <strong><?= $pendingJobs ?></strong> job<?= $pendingJobs > 1 ? 's' : '' ?> pending approval</span>
                        <a href="pending_jobs.php" class="btn btn-sm btn-outline-dark">Review</a>
                    </div>
                    <?php endif; ?>
                    <?php if ($pendingApps > 0): ?>
                    <div class="alert alert-info mb-0 py-2 d-flex justify-content-between align-items-center">
                        <span><i class="fas fa-clock me-2"></i> <strong><?= $pendingApps ?></strong> application<?= $pendingApps > 1 ? 's' : '' ?> pending review</span>
                        <a href="manage_applications.php?filter=pending" class="btn btn-sm btn-outline-dark">Review</a>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>

    <!-- Secondary Stats (Collapsible) -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-0">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Additional Stats</h5>
                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="collapse" data-bs-target="#secondaryStats">
                        <i class="fas fa-chevron-down"></i> Toggle
                    </button>
                </div>
                <div class="collapse" id="secondaryStats">
                    <div class="card-body">
                        <div class="row g-4">
                            <!-- Admins -->
                            <div class="col-md-3">
                                <div class="card dashboard-card border-0 bg-dark text-white p-3">
                                    <div class="card-body text-center">
                                        <div class="card-icon mb-2">
                                            <i class="fas fa-user-shield"></i>
                                        </div>
                                        <h6 class="card-title mb-1">Admins</h6>
                                        <h3 class="mb-0 fw-bold"><?= $totalAdmins ?></h3>
                                    </div>
                                </div>
                            </div>
                            <!-- Open Jobs -->
                            <div class="col-md-3">
                                <div class="card dashboard-card border-0 bg-white p-3">
                                    <div class="card-body text-center">
                                        <div class="card-icon mb-2 text-success">
                                            <i class="fas fa-door-open"></i>
                                        </div>
                                        <h6 class="card-title mb-1">Open Jobs</h6>
                                        <h3 class="mb-0 fw-bold text-success"><?= $openJobs ?></h3>
                                    </div>
                                </div>
                            </div>
                            <!-- Closed Jobs -->
                            <div class="col-md-3">
                                <div class="card dashboard-card border-0 bg-white p-3">
                                    <div class="card-body text-center">
                                        <div class="card-icon mb-2 text-danger">
                                            <i class="fas fa-door-closed"></i>
                                        </div>
                                        <h6 class="card-title mb-1">Closed Jobs</h6>
                                        <h3 class="mb-0 fw-bold text-danger"><?= $closedJobs ?></h3>
                                    </div>
                                </div>
                            </div>
                            <!-- Job Categories -->
                            <div class="col-md-3">
                                <div class="card dashboard-card border-0 bg-white p-3">
                                    <div class="card-body text-center">
                                        <div class="card-icon mb-2 text-primary">
                                            <i class="fas fa-tags"></i>
                                        </div>
                                        <h6 class="card-title mb-1">Job Categories</h6>
                                        <h3 class="mb-0 fw-bold text-primary"><?= $jobCategories ?></h3>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Activities -->
    <div class="row">
        <!-- Recent Jobs -->
        <div class="col-lg-6 mb-4">
            <div class="card dashboard-card border-0 h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Jobs</h5>
                    <a href="manage_jobs.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentJobs)): ?>
                        <?php foreach ($recentJobs as $job): ?>
                        <div class="d-flex border-bottom py-2">
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?= htmlspecialchars($job->title) ?></h6>
                                <p class="text-muted mb-0 small">
                                    Posted by <?= htmlspecialchars($job->posted_by) ?> • 
                                    <?= date('M j, Y', strtotime($job->posted_at)) ?>
                                </p>
                                <span class="status-badge badge-<?= strtolower($job->status) ?>">
                                    <?= ucfirst($job->status) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center py-3">No recent jobs</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Recent Users -->
        <div class="col-lg-6 mb-4">
            <div class="card dashboard-card border-0 h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Recent Users</h5>
                    <a href="manage_users.php" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentUsers)): ?>
                        <?php foreach ($recentUsers as $user): ?>
                        <div class="d-flex border-bottom py-2">
                            <div class="flex-grow-1">
                                <h6 class="mb-1"><?= htmlspecialchars($user->username) ?></h6>
                                <p class="text-muted mb-0 small">
                                    <?= htmlspecialchars($user->email) ?> • 
                                    <?= date('M j, Y', strtotime($user->created_at)) ?>
                                </p>
                                <span class="status-badge badge-<?= $user->user_type == 'employer' ? 'info' : ($user->user_type == 'admin' ? 'dark' : 'success') ?>">
                                    <?= ucfirst($user->user_type) ?>
                                </span>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="text-muted text-center py-3">No recent users</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    
</div>