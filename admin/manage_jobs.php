<?php
// admin/manage_jobs.php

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

// Get filter parameters
$filter_status = $_GET['status'] ?? '';
$search_query = $_GET['search'] ?? '';

// Build WHERE clause
$where = "";
$params = [];

if (!empty($filter_status)) {
    $where = "j.status = ?";
    $params[] = $filter_status;
}

if (!empty($search_query)) {
    if (!empty($where)) $where .= " AND ";
    $where .= "(j.title LIKE ? OR j.posted_by LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Get all jobs with category names
$jobs = $db->select(
    "jobs j LEFT JOIN job_categories c ON j.category_id = c.id",
    "j.*, c.name as category_name",
    $where,
    $params,
    "ORDER BY j.posted_at DESC"
);

// Get job counts for stats
$totalJobs = $db->count("jobs");
$openJobs = $db->count("jobs", "status = ?", ["Open"]);
$closedJobs = $db->count("jobs", "status = ?", ["Closed"]);

// Handle job actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_job'])) {
        $jobId = $_POST['job_id'];
        $db->delete("jobs", "id = ?", [$jobId]);
        header("Location: manage_jobs.php?success=Job deleted successfully" . (!empty($filter_status) ? "&status=$filter_status" : "") . (!empty($search_query) ? "&search=$search_query" : ""));
        exit();
    }
    
    if (isset($_POST['update_status'])) {
        $jobId = $_POST['job_id'];
        $newStatus = $_POST['status'];
        if (in_array($newStatus, ['Open', 'Closed'])) {
            $db->update("jobs", ["status" => $newStatus], "id = ?", [$jobId]);
            header("Location: manage_jobs.php?success=Job status updated" . (!empty($filter_status) ? "&status=$filter_status" : "") . (!empty($search_query) ? "&search=$search_query" : ""));
            exit();
        }
    }
}

// Include header, navigation, and footer from layout folder
require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <!-- Header Section -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Job Management</h2>
                    <p class="text-muted mb-0">Manage all job postings</p>
                </div>
                <a href="add_job.php" class="btn btn-primary">
                    <i class="fas fa-plus me-2"></i>Add New Job
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4 g-4">
        <div class="col-md-4">
            <div class="card dashboard-card border-0 bg-primary text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-briefcase"></i>
                    </div>
                    <h6 class="card-title mb-1">Total Jobs</h6>
                    <h3 class="mb-0 fw-bold"><?= $totalJobs ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card dashboard-card border-0 bg-success text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h6 class="card-title mb-1">Open Jobs</h6>
                    <h3 class="mb-0 fw-bold"><?= $openJobs ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card dashboard-card border-0 bg-danger text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h6 class="card-title mb-1">Closed Jobs</h6>
                    <h3 class="mb-0 fw-bold"><?= $closedJobs ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
   
    <div class="card dashboard-card border-0 mb-4" style="overflow: visible; z-index: 100;">
        <div class="card-body" style="position: relative; overflow: visible;">
            <div class="row g-3">
                <div class="col-md-6">
                    <form method="GET" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" placeholder="Search jobs..." 
                               value="<?= htmlspecialchars($search_query) ?>">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="col-md-6">
                    <div class="d-flex gap-2 justify-content-md-end">
                        <a href="manage_jobs.php" class="btn btn-outline-secondary">
                            <i class="fas fa-sync"></i> Reset
                        </a>
                        <div class="dropdown" style="position: static;">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" 
                                    id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-filter me-1"></i>Filter: <?= !empty($filter_status) ? $filter_status : 'All' ?>
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="filterDropdown" style="position: absolute; left: auto; right: 0; transform: translateY(10px); z-index: 1000;">
                                <li><a class="dropdown-item <?= empty($filter_status) ? 'active' : '' ?>" href="manage_jobs.php">All Jobs</a></li>
                                <li><a class="dropdown-item <?= $filter_status === 'Open' ? 'active' : '' ?>" href="manage_jobs.php?status=Open">Open</a></li>
                                <li><a class="dropdown-item <?= $filter_status === 'Closed' ? 'active' : '' ?>" href="manage_jobs.php?status=Closed">Closed</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!-- Success/Error Messages -->
    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-check-circle me-2"></i>
            <?= htmlspecialchars($_GET['success']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Jobs Table -->
    <div class="card dashboard-card border-0" style="position: relative; z-index: 1;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Jobs List</h5>
            <span class="badge bg-primary"><?= count($jobs) ?> jobs</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table admin-table table-hover mb-0" id="jobs-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Company</th>
                            <th>Category</th>
                            <th>Location</th>
                            <th>Salary</th>
                            <th>Status</th>
                            <th>Posted</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($jobs) && is_array($jobs)): ?>
                            <?php foreach ($jobs as $job): ?>
                            <tr>
                                <td><?= htmlspecialchars($job->title) ?></td>
                                <td><?= htmlspecialchars($job->posted_by) ?></td>
                                <td><?= htmlspecialchars($job->category_name ?? 'Uncategorized') ?></td>
                                <td><?= htmlspecialchars($job->location) ?></td>
                                <td>Rs. <?= number_format($job->salary) ?></td>
                                <td>
                                    <span class="status-badge badge-<?= $job->status == 'Open' ? 'success' : 'danger' ?>">
                                        <?= htmlspecialchars($job->status) ?>
                                    </span>
                                </td>
                                <td>
                                    <div><?= date('M j, Y', strtotime($job->posted_at)) ?></div>
                                    <small class="text-muted"><?= date('g:i A', strtotime($job->posted_at)) ?></small>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view_job.php?id=<?= $job->id ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="this.querySelector('select').disabled = true;">
                                            <input type="hidden" name="job_id" value="<?= $job->id ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="Open" <?= $job->status == 'Open' ? 'selected' : '' ?>>Open</option>
                                                <option value="Closed" <?= $job->status == 'Closed' ? 'selected' : '' ?>>Closed</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="job_id" value="<?= $job->id ?>">
                                            <button type="submit" name="delete_job" class="btn btn-sm btn-outline-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this job?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="8" class="text-center py-5">
                                    <div class="py-4">
                                        <i class="fas fa-briefcase fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No jobs found</h5>
                                        <p class="text-muted">Try adjusting your search or filter criteria</p>
                                        <a href="manage_jobs.php" class="btn btn-outline-primary">
                                            <i class="fas fa-sync me-2"></i>Reset Filters
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer from layout folder
require_once('layout/footer.php');
?>

<script>
// Initialize DataTables with custom settings
$(document).ready(function() {
    // Destroy existing DataTable instance if it exists
    if ($.fn.DataTable.isDataTable('#jobs-table')) {
        $('#jobs-table').DataTable().destroy();
    }
    
    // Initialize DataTable
    $('#jobs-table').DataTable({
        responsive: true,
        pageLength: 10,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search jobs..."
        },
        columnDefs: [
            { orderable: false, targets: -1 } // Disable sorting on Actions column
        ]
    });
});
</script>
<style>
/* Fix for dropdown menu */
.dropdown-menu {
    z-index: 1000 !important;
}

/* Ensure dropdown container doesn't clip content */
.card-body {
    overflow: visible !important;
}

/* Make sure the dropdown has proper positioning context */
.dropdown {
    position: static;
}

/* Ensure the filter card has higher z-index than the jobs card */
.dashboard-card.mb-4 {
    z-index: 100;
}

/* Ensure the jobs card has lower z-index */
.dashboard-card:not(.mb-4) {
    z-index: 1;
}
</style>