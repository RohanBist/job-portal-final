<?php
// frontend/delete-job.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

ob_start();
//if (session_status() === PHP_SESSION_NONE) session_start();

require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    ob_end_flush();
    header("Location: main.php?page=login");
    exit();
}

$db = Database::instantiate();
$job_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$employer_id = $_SESSION['user']['id'];

if ($job_id > 0) {
    try {
        $job = $db->select('jobs', '*', 'id = ? AND employer_id = ?', [$job_id, $employer_id]);
        
        if ($job) {
            $delete = $db->delete('jobs', 'id = ? AND employer_id = ?', [$job_id, $employer_id]);
            
            if ($delete) {
                $_SESSION['success'] = "Job deleted successfully!";
            } else {
                $_SESSION['error'] = "Failed to delete job.";
            }
        } else {
            $_SESSION['error'] = "Job not found or unauthorized action.";
        }
    } catch (Exception $e) {
        $_SESSION['error'] = "Error: " . $e->getMessage();
        echo "Error: " . $e->getMessage();
        ob_end_flush();
        exit();
    }
} else {
    $_SESSION['error'] = "Invalid job ID.";
}

ob_end_flush();
header("Location: main.php?page=employer-dashboard");
exit();
?>