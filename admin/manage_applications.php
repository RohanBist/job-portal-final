<?php
// admin/manage_applications.php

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
    $where = "a.status = ?";
    $params[] = $filter_status;
}

if (!empty($search_query)) {
    if (!empty($where)) $where .= " AND ";
    $where .= "(j.title LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Get all applications with job titles and applicant usernames
$applications = $db->select(
    "applications a 
     LEFT JOIN jobs j ON a.job_id = j.id 
     LEFT JOIN users u ON a.user_id = u.id",
    "a.*, j.title as job_title, u.username as applicant_name",
    $where,
    $params,
    "ORDER BY a.applied_at DESC"
);

// Get application counts for stats
$totalApplications = $db->count("applications");
$pendingApplications = $db->count("applications", "status = ? OR status IS NULL OR status = ''", ["Pending"]);
$approvedApplications = $db->count("applications", "status = ?", ["Approved"]);
$declinedApplications = $db->count("applications", "status = ?", ["Declined"]);

// Handle application actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_application'])) {
        $applicationId = $_POST['application_id'];
        $db->delete("applications", "id = ?", [$applicationId]);
        header("Location: manage_applications.php?success=Application deleted successfully" . (!empty($filter_status) ? "&status=$filter_status" : "") . (!empty($search_query) ? "&search=$search_query" : ""));
        exit();
    }
    
    if (isset($_POST['update_status'])) {
        $applicationId = $_POST['application_id'];
        $newStatus = $_POST['status'];
        if (in_array($newStatus, ['Pending', 'Approved', 'Declined'])) {
            $db->update("applications", ["status" => $newStatus], "id = ?", [$applicationId]);
            header("Location: manage_applications.php?success=Application status updated" . (!empty($filter_status) ? "&status=$filter_status" : "") . (!empty($search_query) ? "&search=$search_query" : ""));
            exit();
        } else {
            header("Location: manage_applications.php?error=Invalid status selected");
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
                    <h2 class="mb-2 fw-bold">Application Management</h2>
                    <p class="text-muted mb-0">View and manage job applications</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4 g-4">
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-primary text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-file-alt"></i>
                    </div>
                    <h6 class="card-title mb-1">Total Applications</h6>
                    <h3 class="mb-0 fw-bold"><?= $totalApplications ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-warning text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-hourglass-half"></i>
                    </div>
                    <h6 class="card-title mb-1">Pending Applications</h6>
                    <h3 class="mb-0 fw-bold"><?= $pendingApplications ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-success text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h6 class="card-title mb-1">Approved Applications</h6>
                    <h3 class="mb-0 fw-bold"><?= $approvedApplications ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-danger text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h6 class="card-title mb-1">Declined Applications</h6>
                    <h3 class="mb-0 fw-bold"><?= $declinedApplications ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Search -->
    <div class="card dashboard-card border-0 mb-4" style="overflow: visible; z-index: 100;">
        <div class="card-body"style="position: relative; overflow: visible;">
            <div class="row g-3">
                <div class="col-md-6">
                    <form method="GET" class="d-flex">
                        <input type="text" name="search" class="form-control me-2" placeholder="Search by job title or applicant..." 
                               value="<?= htmlspecialchars($search_query) ?>">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="col-md-6">
                    <div class="d-flex gap-2 justify-content-md-end">
                        <a href="manage_applications.php" class="btn btn-outline-secondary">
                            <i class="fas fa-sync"></i> Reset
                        </a>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown">
                                <i class="fas fa-filter me-1"></i>Filter: <?= !empty($filter_status) ? $filter_status : 'All' ?>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item <?= empty($filter_status) ? 'active' : '' ?>" href="manage_applications.php">All Applications</a></li>
                                
                                <li><a class="dropdown-item <?= $filter_status === 'Approved' ? 'active' : '' ?>" href="manage_applications.php?status=Approved">Approved</a></li>
                                <li><a class="dropdown-item <?= $filter_status === 'Declined' ? 'active' : '' ?>" href="manage_applications.php?status=Declined">Declined</a></li>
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
    <?php if (isset($_GET['error'])): ?>
        <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
            <i class="fas fa-exclamation-circle me-2"></i>
            <?= htmlspecialchars($_GET['error']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>

    <!-- Applications Table -->
    <div class="card dashboard-card border-0" style="position: relative; z-index: 1;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Applications List</h5>
            <span class="badge bg-primary"><?= count($applications) ?> applications</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table admin-table table-hover mb-0" id="applications-table">
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Applicant</th>
                            <th>Cover Letter</th>
                            <th>CV</th>
                            <th>Applied Date</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($applications) && is_array($applications)): ?>
                            <?php foreach ($applications as $application): ?>
                            <tr>
                                <td><?= htmlspecialchars($application->job_title ?? 'Unknown Job') ?></td>
                                <td><?= htmlspecialchars($application->applicant_name ?? 'Unknown Applicant') ?></td>
                                <td>
                                    <?php
                                    $cover_letter = htmlspecialchars($application->cover_letter ?? '');
                                    echo strlen($cover_letter) > 50 ? substr($cover_letter, 0, 50) . '...' : $cover_letter;
                                    ?>
                                </td>
                                <td>
                                    <?php if ($application->cv_filename && file_exists("../Uploads/CV/" . $application->cv_filename)): ?>
                                        <a href="../Uploads/CV/<?= htmlspecialchars($application->cv_filename) ?>" 
                                           download class="btn btn-sm btn-outline-primary">
                                            <i class="fas fa-download"></i> Download CV
                                        </a>
                                    <?php else: ?>
                                        No CV
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?= date('M j, Y', strtotime($application->applied_at)) ?></div>
                                    <small class="text-muted"><?= date('g:i A', strtotime($application->applied_at)) ?></small>
                                </td>
                                <td>
                                    <span class="status-badge badge-<?= $application->status == 'Pending' ? 'warning' : ($application->status == 'Approved' ? 'success' : ($application->status == 'Declined' ? 'danger' : 'secondary')) ?>">
                                        <?= htmlspecialchars($application->status ?: 'Pending') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view_application.php?id=<?= $application->id ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="this.querySelector('select').disabled = true;">
                                            <input type="hidden" name="application_id" value="<?= $application->id ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="Pending" <?= $application->status == 'Pending' ? 'selected' : '' ?>>Pending</option>
                                                <option value="Approved" <?= $application->status == 'Approved' ? 'selected' : '' ?>>Approved</option>
                                                <option value="Declined" <?= $application->status == 'Declined' ? 'selected' : '' ?>>Declined</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="application_id" value="<?= $application->id ?>">
                                            <button type="submit" name="delete_application" class="btn btn-sm btn-outline-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this application?')">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center py-5">
                                    <div class="py-4">
                                        <i class="fas fa-file-alt fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No applications found</h5>
                                        <p class="text-muted">Try adjusting your search or filter criteria</p>
                                        <a href="manage_applications.php" class="btn btn-outline-primary">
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
    if ($.fn.DataTable.isDataTable('#applications-table')) {
        $('#applications-table').DataTable().destroy();
    }
    
    // Initialize DataTable
    $('#applications-table').DataTable({
        responsive: true,
        pageLength: 10,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search applications..."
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