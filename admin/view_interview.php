<?php
require_once __DIR__ . '/_guard.php';
// admin/view_interview.php

if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

require('../configs/configs.php');
require_once('../autoload.php');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$interview_id = $_GET['id'] ?? 0;
$db = Database::instantiate();
$interview = $db->select(
    "interviews i 
     LEFT JOIN applications a ON i.application_id = a.id 
     LEFT JOIN jobs j ON a.job_id = j.id 
     LEFT JOIN users u ON a.user_id = u.id",
    "i.*, j.title as job_title, u.username as applicant_name, u.email as applicant_email",
    "i.id = ?",
    [$interview_id]
);

if (!$interview || count($interview) !== 1) {
    header("Location: manage_interviews.php?error=Interview not found");
    exit();
}
$interview = $interview[0];

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Interview Details</h2>
                    <p class="text-muted mb-0">View interview details</p>
                </div>
                <a href="manage_interviews.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Interviews
                </a>
            </div>
        </div>
    </div>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card dashboard-card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="mb-4"><?= htmlspecialchars($interview->job_title ?? 'Unknown Job') ?></h4>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Applicant:</strong> <?= htmlspecialchars($interview->applicant_name ?? 'Unknown Applicant') ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Email:</strong> <?= htmlspecialchars($interview->applicant_email ?? 'N/A') ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Date:</strong> <?= date('M j, Y', strtotime($interview->interview_date)) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Time:</strong> <?= date('g:i A', strtotime($interview->interview_time)) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Type:</strong> <?= htmlspecialchars($interview->interview_type) ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Location:</strong> <?= htmlspecialchars($interview->location) ?>
                        </div>
                        <div class="col-12 mb-3">
                            <strong>Notes:</strong>
                            <p><?= htmlspecialchars($interview->notes ?? 'No notes provided') ?></p>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Status:</strong>
                            <span class="status-badge badge-<?= $interview->status == 'Scheduled' ? 'info' : ($interview->status == 'Completed' ? 'success' : ($interview->status == 'Cancelled' ? 'danger' : 'secondary')) ?>">
                                <?= htmlspecialchars($interview->status ?: 'Scheduled') ?>
                            </span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Created:</strong> <?= date('M j, Y, g:i A', strtotime($interview->created_at)) ?>
                        </div>
                    </div>
                    <a href="view_application.php?id=<?= $interview->application_id ?>" class="btn btn-outline-info me-2">
                        <i class="fas fa-file-alt me-2"></i>View Application
                    </a>
                    <a href="manage_interviews.php" class="btn btn-outline-primary">Back to Interviews</a>
                </div>
            </div>
        </div>
    </div>
</div>