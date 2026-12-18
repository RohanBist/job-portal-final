<?php
require_once __DIR__ . '/_guard.php';
// admin/add_job.php

// Start session only if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

// Load required files
require('../configs/configs.php');
require_once('../autoload.php');

// Ensure only admin can access
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$db = Database::instantiate();

// Get all job categories for dropdown
$categories = $db->select("job_categories", "*", "", [], "ORDER BY name ASC");

// Initialize form variables and errors
$errors = [];
$success = '';
$form_data = [
    'title' => '',
    'posted_by' => '',
    'category_id' => '',
    'description' => '',
    'requirements' => '',
    'location' => '',
    'salary' => '',
    'status' => 'Open'
];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $errors[] = 'The form has expired. Please refresh and try again.';
    } else {
    // Sanitize and validate input
    $form_data['title'] = trim($_POST['title'] ?? '');
    $form_data['posted_by'] = trim($_POST['posted_by'] ?? '');
    $form_data['category_id'] = trim($_POST['category_id'] ?? '');
    $form_data['description'] = trim($_POST['description'] ?? '');
    $form_data['requirements'] = trim($_POST['requirements'] ?? '');
    $form_data['location'] = trim($_POST['location'] ?? '');
    $form_data['salary'] = trim($_POST['salary'] ?? '');
    $form_data['status'] = trim($_POST['status'] ?? 'Open');

    // Validation
    if (empty($form_data['title'])) {
        $errors[] = 'Job title is required.';
    }
    if (empty($form_data['posted_by'])) {
        $errors[] = 'Company name is required.';
    }
    if (empty($form_data['category_id'])) {
        $errors[] = 'Job category is required.';
    }
    if (empty($form_data['description'])) {
        $errors[] = 'Job description is required.';
    }
    if (empty($form_data['requirements'])) {
        $errors[] = 'Job requirements are required.';
    }
    if (empty($form_data['location'])) {
        $errors[] = 'Location is required.';
    }
    if (empty($form_data['salary']) || !is_numeric($form_data['salary']) || $form_data['salary'] < 0) {
        $errors[] = 'Valid salary is required.';
    }
    if (!in_array($form_data['status'], ['Open', 'Closed', 'Pending'])) {
        $errors[] = 'Invalid status selected.';
    }

    // Verify category_id exists
    if (!empty($form_data['category_id'])) {
        $category_exists = $db->count("job_categories", "id = ?", [$form_data['category_id']]);
        if ($category_exists == 0) {
            $errors[] = 'Selected category is invalid.';
        }
    }

    // If no errors, insert into database
    if (empty($errors)) {
        $insert_data = [
            'title' => $form_data['title'],
            'posted_by' => $form_data['posted_by'],
            'category_id' => $form_data['category_id'],
            'description' => $form_data['description'],
            'requirements' => $form_data['requirements'],
            'location' => $form_data['location'],
            'salary' => $form_data['salary'],
            'status' => $form_data['status'],
            'posted_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];

        $result = $db->insert("jobs", $insert_data);
        if ($result) {
            header("Location: manage_jobs.php?success=Job added successfully");
            exit();
        } else {
            $errors[] = 'Failed to add job. Please try again.';
        }
    }
    }
}

// Include header and navigation
require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Add New Job</h2>
                    <p class="text-muted mb-0">Create a new job posting</p>
                </div>
                <a href="manage_jobs.php" class="btn btn-outline-secondary">
                    <i class="fas fa-arrow-left me-2"></i>Back to Jobs
                </a>
            </div>
        </div>
    </div>

    <!-- Error/Success Messages -->
    <?php if (!empty($errors)): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <ul class="mb-0">
                <?php foreach ($errors as $error): ?>
                    <li><i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card dashboard-card border-0 shadow-sm">
                <div class="card-body">
                    <form method="POST" id="add-job-form">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars(Session::csrfToken()) ?>">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="title" class="form-label">Job Title <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="title" name="title" 
                                       value="<?= htmlspecialchars($form_data['title']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="posted_by" class="form-label">Company Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="posted_by" name="posted_by" 
                                       value="<?= htmlspecialchars($form_data['posted_by']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="category_id" class="form-label">Category <span class="text-danger">*</span></label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">Select a category</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?= $category->id ?>" 
                                                <?= $form_data['category_id'] == $category->id ? 'selected' : '' ?>>
                                            <?= htmlspecialchars($category->name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="location" class="form-label">Location <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="location" name="location" 
                                       value="<?= htmlspecialchars($form_data['location']) ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="salary" class="form-label">Salary (Rs.) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="salary" name="salary" 
                                       value="<?= htmlspecialchars($form_data['salary']) ?>" min="0" step="1" required>
                            </div>
                            <div class="col-md-6">
                                <label for="status" class="form-label">Status <span class="text-danger">*</span></label>
                                <select class="form-select" id="status" name="status" required>
                                    <option value="Open" <?= $form_data['status'] == 'Open' ? 'selected' : '' ?>>Open</option>
                                    <option value="Closed" <?= $form_data['status'] == 'Closed' ? 'selected' : '' ?>>Closed</option>
                                    <option value="Pending" <?= $form_data['status'] == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="description" class="form-label">Description <span class="text-danger">*</span></label>
                                <textarea class="form-control" id="description" name="description" rows="5" required><?= htmlspecialchars($form_data['description']) ?></textarea>
                            </div>
                            <div class="col-12">
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-2"></i>Add Job
                                </button>
                                <a href="manage_jobs.php" class="btn btn-outline-secondary ms-2">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
require_once('layout/footer.php');
?>

<script>
// Client-side validation
$(document).ready(function() {
    $('#add-job-form').on('submit', function(e) {
        const salary = $('#salary').val();
        if (salary && (isNaN(salary) || salary < 0)) {
            e.preventDefault();
            alert('Please enter a valid salary.');
            $('#salary').focus();
        }
    });
});
</script>