<?php
// update-job-status.php

// Set the correct root path
$root = $_SERVER['DOCUMENT_ROOT'] . '/job_portal_final/';

// Start session only if not already started (same as main.php)
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_SESSION');
    @session_start();
}

// Include config and autoload
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Set content type for JSON response
header('Content-Type: application/json');

// Debug: Check session
error_log("Session ID in update-job-status: " . session_id());
error_log("Session user: " . print_r($_SESSION['user'] ?? 'No user in session', true));

// Check if user is logged in and is an employer
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    error_log("Unauthorized access attempt in update-job-status");
    echo json_encode(['success' => false, 'error' => 'Unauthorized - Please login again']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['status'])) {
    try {
        $db = Database::instantiate();
        
        // Validate that the job belongs to this employer
        
        $job = $db->select('jobs', '*', 'id = ? AND employer_id = ?', [$_POST['id'], $_SESSION['user']['id']]);
        
        
        if (!$job || empty($job)) {
            echo json_encode(['success' => false, 'error' => 'Job not found or you dont have permission']);
            exit();
        }
        require_once $root . 'helpers/job_rules.php';
if (!in_array($_POST['status'], ['Open', 'Closed', 'Draft'], true)) {
    echo json_encode(['success' => false, 'error' => 'Invalid status']);
    exit();
}
if ($_POST['status'] === 'Open') {
    list($ok, $why) = job_can_reopen($db, $job[0]);
    if (!$ok) {
        echo json_encode(['success' => false, 'error' => $why]);
        exit();
    }
}
        
        // Update the job status
        $result = $db->update(
            'jobs',
            ['status' => $_POST['status'], 'close_reason' => null],
            'id = ? AND employer_id = ?',
            [$_POST['id'], $_SESSION['user']['id']]
        );
        
        if ($result === false) {
            echo json_encode(['success' => false, 'error' => 'Database update failed']);
            exit();
        }
        
        if ($result === 0) {
            echo json_encode(['success' => false, 'error' => 'No changes made - job may not exist or status is unchanged']);
            exit();
        }
        
        echo json_encode(['success' => true, 'rows_affected' => $result]);
        
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => 'Server error: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method or missing parameters']);
}