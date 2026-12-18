<?php
// frontend/confirm-category.php
require_once $root . 'helpers/resume_categories.php';

if (($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Session::csrfValid($_POST['csrf'] ?? null)) {
    die('Invalid or expired form. Please go back, refresh and try again.');
}

$application_id = (int) ($_POST['application_id'] ?? 0);
$action = $_POST['action'] ?? '';
if ($application_id <= 0 || !in_array($action, ['confirm', 'override'], true)) {
    die('Invalid request.');
}

$db = Database::instantiate();

$found = $db->select(
    'applications a JOIN jobs j ON j.id = a.job_id',
    'a.job_id',
    'a.id = ? AND j.employer_id = ?',
    [$application_id, (int) $_SESSION['user']['id']]
);
if (!$found) die('Unauthorized access.');

$logs = $db->select('prediction_log', '*', 'application_id = ?', [$application_id], 'ORDER BY id DESC LIMIT 1');
if (!$logs) die('No prediction found for this application.');
$log = $logs[0];

if ($action === 'confirm') {
    $finalCategory = $log->predicted_category;
} else {
    $finalCategory = $_POST['new_category'] ?? '';
    if (!in_array($finalCategory, resume_categories(), true)) {
        die('Invalid category selected.');
    }
}

$db->update('prediction_log', [
    'confirmation_status' => $finalCategory === $log->predicted_category ? 'Confirmed' : 'Overridden',
    'confirmed_category'  => $finalCategory,
    'confirmed_by'        => $_SESSION['user']['id'],
    'confirmed_at'        => date('Y-m-d H:i:s'),
], 'id = ?', [$log->id]);

$db->update('applications', ['confirmed_category' => $finalCategory], 'id = ?', [$application_id]);

header('Location: main.php?page=view-applicants&job_id=' . (int) $found[0]->job_id . '&status=category_saved');
exit();