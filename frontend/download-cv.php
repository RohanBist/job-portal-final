<?php
// frontend/download-cv.php
while (ob_get_level() > 0) {
    ob_end_clean();
}

function cvDeny($code, $message) {
    http_response_code($code);
    exit($message);
}

if (!isset($_SESSION['user'])) cvDeny(403, 'Access denied.');

$db      = Database::instantiate();
$user_id = (int) $_SESSION['user']['id'];
$type    = $_SESSION['user']['user_type'];
$filename = is_string($_GET['filename'] ?? null) ? basename($_GET['filename']) : '';

if ($type === 'employer') {
    // The file comes from the application itself, never from the URL
    $found = $db->select(
        'applications a JOIN jobs j ON j.id = a.job_id',
        'a.cv_filename',
        'a.id = ? AND j.employer_id = ?',
        [(int) ($_GET['application_id'] ?? 0), $user_id]
    );
    if (!$found) cvDeny(403, "You don't have permission to view this CV.");
    $filename = basename((string) $found[0]->cv_filename);
} elseif ($type === 'seeker') {
    $mine = $db->select('user_cvs', 'cv_filename', 'cv_filename = ? AND user_id = ?', [$filename, $user_id])
         ?: $db->select('applications', 'cv_filename', 'cv_filename = ? AND user_id = ?', [$filename, $user_id]);
    if (!$mine) cvDeny(403, "You don't have permission to view this CV.");
} else {
    cvDeny(403, 'Access denied.');
}

$filepath = $root . 'uploads/cvs/' . $filename;
if ($filename === '' || !is_file($filepath)) cvDeny(404, 'File not found.');

$record = $db->select('user_cvs', 'cv_original_name', 'cv_filename = ?', [$filename]);
$name = $record ? $record[0]->cv_original_name : $filename;
$name = str_replace(['"', "\r", "\n"], '', $name);

$types = [
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
];
$mime = $types[strtolower(pathinfo($name, PATHINFO_EXTENSION))] ?? 'application/octet-stream';
$disposition = isset($_GET['view']) ? 'inline' : 'attachment';

header("Content-Type: $mime");
header("Content-Disposition: $disposition; filename=\"$name\"");
header('Content-Length: ' . filesize($filepath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($filepath);
exit;