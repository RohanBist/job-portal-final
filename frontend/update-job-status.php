<?php
// frontend/update-job-status.php (called directly by fetch, not through main.php)
require_once __DIR__ . '/../configs/bootstrap.php';
require_once ROOT . 'library/Session.php';

header('Content-Type: application/json');
Session::start('JOB_PORTAL_SESSION');

function reply($success, $error = null) {
    echo json_encode($success ? ['success' => true] : ['success' => false, 'error' => $error]);
    exit();
}

if (($_SESSION['user']['user_type'] ?? '') !== 'employer' || Session::isIdle(1800))
     {
    reply(false, 'Please log in again.');
}
$st = Database::instantiate()->select('users', 'employer_status', 'id = ?', [(int) $_SESSION['user']['id']]);
if (!$st || $st[0]->employer_status !== 'Approved') {
    reply(false, 'Your employer account is not approved yet.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Session::csrfValid($_POST['csrf'] ?? null)) {
    reply(false, 'The page expired. Refresh and try again.');
}

$status = $_POST['status'] ?? '';
if (!in_array($status, ['Open', 'Closed', 'Draft'], true)) {
    reply(false, 'Invalid status.');
}

try {
    $db = Database::instantiate();
    $params = [(int) ($_POST['id'] ?? 0), (int) $_SESSION['user']['id']];

    $job = $db->select('jobs', '*', 'id = ? AND employer_id = ?', $params);
    if (!$job) {
        reply(false, 'Job not found.');
    }

    if ($status === 'Open') {
        require_once ROOT . 'helpers/job_rules.php';
        list($ok, $why) = job_can_reopen($db, $job[0]);
        if (!$ok) {
            reply(false, $why);
        }
    }

    $db->update('jobs', ['status' => $status, 'close_reason' => null], 'id = ? AND employer_id = ?', $params);
    reply(true);
} catch (Throwable $e) {
    error_log('update-job-status: ' . $e->getMessage());
    reply(false, 'Something went wrong. Please try again.');
}