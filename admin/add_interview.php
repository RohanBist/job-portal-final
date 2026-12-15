<?php
require_once __DIR__ . '/_guard.php';
// admin/add_interview.php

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

$application_id = $_GET['application_id'] ?? 0;
$db = Database::instantiate();
$application = $db->select(
    "applications a 
     LEFT JOIN jobs j ON a.job_id = j.id 
     LEFT JOIN users u ON a.user_id = u.id",
    "a.id, a.user_id, a.status, j.title as job_title, u.username as applicant_name, u.email as applicant_email",
    "a.id = ?",
    [$application_id]
);

if (!$application || count($application) !== 1) {
    header("Location: manage_applications.php?error=Application not found");
    exit();
}
$application = $application[0];
if (($application->status ?? '') !== 'Approved') {
    header("Location: manage_applications.php?error=Only approved applications can receive interviews");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $error = 'The form has expired. Please refresh and try again.';
    } else {
    $interview_date = $_POST['interview_date'] ?? '';
    $interview_time = $_POST['interview_time'] ?? '';
    $interview_type = $_POST['interview_type'] ?? '';
    $location = $_POST['location'] ?? '';
    $notes = $_POST['notes'] ?? '';

    if (empty($interview_date) || empty($interview_time) || empty($interview_type) || empty($location)) {
        $error = "All required fields must be filled.";
    } else {
        $db->insert("interviews", [
            'application_id' => $application_id,
            'interview_date' => $interview_date,
            'interview_time' => $interview_time,
            'interview_type' => $interview_type,
            'location' => $location,
            'notes' => $notes,
            'status' => 'Scheduled'
        ]);

        $interview_id = $db->lastInsertId();
        $db->insert("notifications", [
            'user_id' => $application->user_id,
            'title' => 'Interview Scheduled',
            'message' => "You have been invited for an interview for '{$application->job_title}' on " . date('M j, Y', strtotime($interview_date)) . " at " . date('g:i A', strtotime($interview_time)) . ". Type: $interview_type, Location: $location",
            'related_id' => $interview_id,
            'type' => 'interview_scheduled'
        ]);

        header("Location: view_application.php?id=$application_id&success=Interview scheduled successfully");
        exit();
    }
    }
}

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Schedule Interview</h2>
                    <p class="text-muted mb-0">Schedule an interview for <?= htmlspecialchars($application->job_title) ?></p>
                </div>
                <a href="view_application.php?id=<?= $application_id ?>" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Application
                </a>
            </div>
        </div>
    </div>

    <?php if (isset($error)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card dashboard-card border-0 shadow-sm">
                <div class="card-body">
                    <form method="POST">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(Session::csrfToken()) ?>">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="interview_date" class="form-label">Interview Date <span class="text-danger">*</span></label>
                                <input type="date" name="interview_date" id="interview_date" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="interview_time" class="form-label">Interview Time <span class="text-danger">*</span></label>
                                <input type="time" name="interview_time" id="interview_time" class="form-control" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="interview_type" class="form-label">Interview Type <span class="text-danger">*</span></label>
                                <select name="interview_type" id="interview_type" class="form-select" required>
                                    <option value="">Select Type</option>
                                    <option value="In-person">In-person</option>
                                    <option value="Virtual">Virtual</option>
                                    <option value="Phone">Phone</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                                <input type="text" name="location" id="location" class="form-control" required>
                            </div>
                            <div class="col-12 mb-3">
                                <label for="notes" class="form-label">Notes</label>
                                <textarea name="notes" id="notes" class="form-control" rows="4"></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-calendar-check me-2"></i>Schedule Interview
                                </button>
                                <a href="view_application.php?id=<?= $application_id ?>" class="btn btn-outline-secondary">Cancel</a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>