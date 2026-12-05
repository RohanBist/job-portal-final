<?php
// admin/view_job.php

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

// Check for job ID
$job_id = $_GET['id'] ?? 0;
$db = Database::instantiate();
$job = $db->select(
    "jobs j LEFT JOIN job_categories c ON j.category_id = c.id",
    "j.*, c.name as category_name",
    "j.id = ?",
    [$job_id]
);

if (!$job || count($job) !== 1) {
    header("Location: manage_jobs.php?error=Job not found");
    exit();
}
$job = $job[0];

// Include header and navigation
require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Job Details</h2>
                    <p class="text-muted mb-0">View job posting details</p>
                </div>
                <a href="manage_jobs.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Jobs
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card dashboard-card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="mb-4"><?= htmlspecialchars($job->title) ?></h4>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Company:</strong> <?= htmlspecialchars($job->posted_by) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Category:</strong> <?= htmlspecialchars($job->category_name ?? 'Uncategorized') ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Location:</strong> <?= htmlspecialchars($job->location) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Salary:</strong> Rs. <?= number_format($job->salary) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Status:</strong>
                            <span class="status-badge badge-<?= $job->status == 'Open' ? 'success' : ($job->status == 'Closed' ? 'danger' : 'warning') ?>">
                                <?= htmlspecialchars($job->status) ?>
                            </span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Posted:</strong> <?= date('M j, Y, g:i A', strtotime($job->posted_at)) ?>
                        </div>
                        <div class="col-12 mb-3">
                            <strong>Description:</strong>
                            <p><?= htmlspecialchars($job->description) ?></p>
                        </div>
                        
                    </div>
                    <a href="manage_jobs.php" class="btn btn-outline-primary">Back to Jobs</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
require_once('layout/footer.php');
?>