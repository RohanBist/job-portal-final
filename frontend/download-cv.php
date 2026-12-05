<?php
ob_clean(); // Clear any accidental output buffer
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Only logged-in users allowed
if (!isset($_SESSION['user'])) {
    header("HTTP/1.1 403 Forbidden");
    exit("Access denied.");
}

// Validate parameters
if (!isset($_GET['filename']) || empty($_GET['filename'])) {
    header("HTTP/1.1 400 Bad Request");
    exit("Filename parameter is required.");
}

$filename = basename($_GET['filename']); // Prevent directory traversal
$db = Database::instantiate();

// Define CV directory
define('CV_UPLOAD_DIR', $root . 'uploads/cvs/');
$filepath = CV_UPLOAD_DIR . $filename;

// Check if file exists
if (!file_exists($filepath)) {
    header("HTTP/1.1 404 Not Found");
    exit("File not found.");
}

// For employers: verify they have permission to view this CV
if ($_SESSION['user']['user_type'] === 'employer') {
    if (!isset($_GET['application_id']) || !is_numeric($_GET['application_id'])) {
        header("HTTP/1.1 400 Bad Request");
        exit("Application ID required for employers.");
    }
    
    $application_id = (int)$_GET['application_id'];
    $application = $db->select("applications", "*", "id = ?", [$application_id]);
    $application = $application ? $application[0] : null;
    
    if (!$application) {
        header("HTTP/1.1 404 Not Found");
        exit("Application not found.");
    }
    
    // Verify the employer owns the job this application is for
    $job = $db->select("jobs", "*", "id = ?", [$application->job_id]);
    $job = $job ? $job[0] : null;
    
    if (!$job || $job->employer_id != $_SESSION['user']['id']) {
        header("HTTP/1.1 403 Forbidden");
        exit("You don't have permission to view this CV.");
    }
} 
// For job seekers: verify they own the CV
else {
    $user_id = $_SESSION['user']['id'] ?? null;
    $cv = $db->select("user_cvs", "*", "cv_filename = ? AND user_id = ?", [$filename, $user_id]);
    
    if (!$cv) {
        // Also check if this is an application CV
        $application = $db->select("applications", "*", "cv_filename = ? AND user_id = ?", [$filename, $user_id]);
        if (!$application) {
            header("HTTP/1.1 403 Forbidden");
            exit("You don't have permission to view this CV.");
        }
    }
}

// Get the original filename for download
$original_name = $filename;
$cv_record = $db->select("user_cvs", "*", "cv_filename = ?", [$filename]);
if ($cv_record) {
    $original_name = $cv_record[0]->cv_original_name;
}

// Set MIME type based on extension
$extension = strtolower(pathinfo($original_name, PATHINFO_EXTENSION));
$mimeType = 'application/octet-stream'; // Default
if ($extension === 'pdf') {
    $mimeType = 'application/pdf';
} elseif ($extension === 'doc') {
    $mimeType = 'application/msword';
} elseif ($extension === 'docx') {
    $mimeType = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
}

// Set disposition for view vs. download
$disposition = isset($_GET['view']) ? 'inline' : 'attachment';

// Set headers for download
header('Content-Description: File Transfer');
header("Content-Type: $mimeType");
header('Content-Disposition: ' . $disposition . '; filename="' . $original_name . '"');
header('Expires: 0');
header('Cache-Control: must-revalidate');
header('Pragma: public');
header('Content-Length: ' . filesize($filepath));
readfile($filepath);
exit;
?>