<?php
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/resume_categories.php';

// Only employers allowed
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit();
}

// This page only accepts form submissions
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die("Invalid request.");
}

// CSRF check
$sentToken = $_POST['csrf'] ?? '';
if (empty($_SESSION['review_csrf']) || !hash_equals($_SESSION['review_csrf'], $sentToken)) {
    die("Invalid or expired form. Please go back and try again.");
}

$application_id = isset($_POST['application_id']) ? (int) $_POST['application_id'] : 0;
$action = $_POST['action'] ?? '';

if ($application_id <= 0 || !in_array($action, ['confirm', 'override'], true)) {
    die("Invalid request.");
}

$db = Database::instantiate();

// Application
$application = $db->select("applications", "*", "id = ?", [$application_id]);
$application = (is_array($application) && count($application) > 0) ? $application[0] : null;
if (!$application) {
    die("Application not found.");
}

// Job (verify that this employer owns it)
$job = $db->select("jobs", "*", "id = ?", [$application->job_id]);
$job = (is_array($job) && count($job) > 0) ? $job[0] : null;
if (!$job || $job->employer_id != $_SESSION['user']['id']) {
    die("Unauthorized access.");
}

// Latest prediction for this application
$logRows = $db->select("prediction_log", "*", "application_id = ?", [$application_id], "ORDER BY id DESC LIMIT 1");
$log = (is_array($logRows) && count($logRows) > 0) ? $logRows[0] : null;
if (!$log) {
    die("No prediction found for this application.");
}

// Decide the final category
if ($action === 'confirm') {
    $finalCategory = $log->predicted_category;
    $status = 'Confirmed';
} else {
    $finalCategory = $_POST['new_category'] ?? '';
    if (!in_array($finalCategory, resume_categories(), true)) {
        die("Invalid category selected.");
    }
    $status = ($finalCategory === $log->predicted_category) ? 'Confirmed' : 'Overridden';
}

// Audit record
$db->update("prediction_log", [
    'confirmation_status' => $status,
    'confirmed_category'  => $finalCategory,
    'confirmed_by'        => $_SESSION['user']['id'],
    'confirmed_at'        => date('Y-m-d H:i:s'),
], "id = ?", [$log->id]);

// Quick-access copy shown in the applicants list
$db->update("applications", ['confirmed_category' => $finalCategory], "id = ?", [$application_id]);

header("Location: main.php?page=view-applicants&job_id=" . (int) $job->id . "&status=category_saved");
exit();