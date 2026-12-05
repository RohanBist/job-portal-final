<?php
// admin/view_application.php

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

$application_id = $_GET['id'] ?? 0;
$db = Database::instantiate();
$application = $db->select(
    "applications a 
     LEFT JOIN jobs j ON a.job_id = j.id 
     LEFT JOIN users u ON a.user_id = u.id",
    "a.*, j.title as job_title, u.username as applicant_name, u.email as applicant_email",
    "a.id = ?",
    [$application_id]
);

if (!$application || count($application) !== 1) {
    header("Location: manage_applications.php?error=Application not found");
    exit();
}
$application = $application[0];

$interview = $db->select(
    "interviews",
    "id, interview_date, interview_time, interview_type, location, notes, status",
    "application_id = ?",
    [$application_id]
);
$interview = !empty($interview) ? $interview[0] : null;

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Application Details</h2>
                    <p class="text-muted mb-0">View job application details</p>
                </div>
                <a href="manage_applications.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Applications
                </a>
            </div>
        </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= htmlspecialchars($_GET['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card dashboard-card border-0 shadow-sm">
                <div class="card-body">
                    <h4 class="mb-4"><?= htmlspecialchars($application->job_title ?? 'Unknown Job') ?></h4>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <strong>Applicant:</strong> <?= htmlspecialchars($application->applicant_name ?? 'Unknown Applicant') ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Email:</strong> <?= htmlspecialchars($application->applicant_email ?? 'N/A') ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Status:</strong>
                            <span class="status-badge badge-<?= $application->status == 'Pending' ? 'warning' : ($application->status == 'Approved' ? 'success' : ($application->status == 'Declined' ? 'danger' : 'secondary')) ?>">
                                <?= htmlspecialchars($application->status ?: 'Pending') ?>
                            </span>
                        </div>
                        <div class="col-md-6 mb-3">
                            <strong>Applied:</strong> <?= date('M j, Y, g:i A', strtotime($application->applied_at)) ?>
                        </div>
                        <div class="col-12 mb-3">
                            <strong>Cover Letter:</strong>
                            <p><?= htmlspecialchars($application->cover_letter ?? 'No cover letter provided') ?></p>
                        </div>
                        <div class="col-12 mb-3">
                            <strong>CV:</strong>
                            <?php if ($application->cv_filename && file_exists("../Uploads/CV/" . $application->cv_filename)): ?>
                                <a href="../Uploads/CV/<?= htmlspecialchars($application->cv_filename) ?>" 
                                   download class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-download"></i> Download CV
                                </a>
                            <?php else: ?>
                                No CV uploaded
                            <?php endif; ?>
                        </div>
                        <?php if ($interview): ?>
                            <div class="col-12 mb-3">
                                <strong>Interview Details:</strong>
                                <div class="mt-2">
                                    <p><strong>Date:</strong> <?= date('M j, Y', strtotime($interview->interview_date)) ?></p>
                                    <p><strong>Time:</strong> <?= date('g:i A', strtotime($interview->interview_time)) ?></p>
                                    <p><strong>Type:</strong> <?= htmlspecialchars($interview->interview_type) ?></p>
                                    <p><strong>Location:</strong> <?= htmlspecialchars($interview->location) ?></p>
                                    <p><strong>Notes:</strong> <?= htmlspecialchars($interview->notes ?: 'No notes provided') ?></p>
                                    <p><strong>Status:</strong>
                                        <span class="badge badge-<?= $interview->status == 'Scheduled' ? 'info' : ($interview->status == 'Completed' ? 'success' : 'danger') ?>">
                                            <?= htmlspecialchars($interview->status) ?>
                                        </span>
                                    </p>
                                    <a href="view_interview.php?id=<?= $interview->id ?>" class="btn btn-sm btn-outline-info">
                                        <i class="fas fa-eye me-2"></i>View Interview
                                    </a>
                                </div>
                            </div>
                        <?php else: ?>
                            <div class="col-12 mb-3">
                                <strong>Interview:</strong> No interview scheduled
                                <a href="add_interview.php?application_id=<?= $application->id ?>" class="btn btn-sm btn-outline-primary ms-2">
                                    <i class="fas fa-calendar-check me-2"></i>Schedule Interview
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                    <a href="manage_applications.php" class="btn btn-outline-primary">Back to Applications</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>