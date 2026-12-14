<?php
// frontend/delete-job.php
if (($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Session::csrfValid($_POST['csrf'] ?? null)) {
    die('Invalid or expired form. Please go back, refresh and try again.');
}

$db = Database::instantiate();
$job_id = (int) ($_POST['id'] ?? 0);
$params = [$job_id, (int) $_SESSION['user']['id']];

if ($db->select('jobs', 'id', 'id = ? AND employer_id = ?', $params)) {
    $db->delete('jobs', 'id = ? AND employer_id = ?', $params);
    $_SESSION['success'] = 'Job deleted successfully!';
} else {
    $_SESSION['error'] = 'Job not found or unauthorized action.';
}

header('Location: main.php?page=employer-dashboard');
exit();