<?php
// frontend/decline-applicant.php
require_once $root . 'helpers/notification_helper.php';

if (($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Session::csrfValid($_POST['csrf'] ?? null)) {
    die('Invalid or expired form. Please go back, refresh and try again.');
}

$db = Database::instantiate();
$application_id = (int) ($_POST['id'] ?? 0);

$found = $db->select('applications', '*', 'id = ?', [$application_id]);
if (!$found) die('Application not found.');
$application = $found[0];

// The job must belong to this employer
$owned = $db->select('jobs', '*', 'id = ? AND employer_id = ?', [$application->job_id, (int) $_SESSION['user']['id']]);
if (!$owned) die('Unauthorized access.');
$job = $owned[0];

$back = 'main.php?page=view-applicants&job_id=' . (int) $job->id;

// Only applications still under review can change (stops repeat notifications)
if ($application->status !== 'Pending') {
    header('Location: ' . $back);
    exit();
}

$db->update('applications', ['status' => 'Declined'], 'id = ?', [$application_id]);

$jobTitle = htmlspecialchars($job->title);
$companyName = htmlspecialchars($job->posted_by);
sendNotification(
    $application->user_id,
    'Application Update',
    "Your application for '{$jobTitle}' at {$companyName} has been reviewed. Unfortunately, you were not selected for this position.",
    $application_id,
    'application_declined'
);
header('Location: ' . $back . '&status=declined');
exit();