<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Only employers allowed
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit();
}

// Validate application ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}
$application_id = (int) $_GET['id'];

$db = Database::instantiate();

// Get application info
$application = $db->select("applications", "*", "id = ?", [$application_id]);
$application = $application ? $application[0] : null;

if (!$application) {
    die("Application not found.");
}

// Get job info to verify ownership
$job = $db->select("jobs", "*", "id = ?", [$application->job_id]);
$job = $job ? $job[0] : null;

if (!$job || $job->employer_id != $_SESSION['user']['id']) {
    die("Unauthorized access.");
}

// Update application status
$db->update("applications", ["status" => "Declined"], "id = ?", [$application_id]);
// Send notification to job seeker
require_once $root . 'helpers/notification_helper.php';
$jobTitle = htmlspecialchars($job->title);
$companyName = htmlspecialchars($job->posted_by);

$title = "Application Update";
$message = "Your application for '{$jobTitle}' at {$companyName} has been reviewed. Unfortunately, you were not selected for this position.";

sendNotification(
    $application->user_id, 
    $title, 
    $message, 
    $application_id, 
    'application_declined'
);
// Redirect back to applicants page
header("Location: main.php?page=view-applicants&job_id=" . $job->id);
exit();
?>