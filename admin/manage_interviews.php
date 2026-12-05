<?php
// admin/manage_interviews.php

if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

require('../configs/configs.php');
require_once('../autoload.php');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$db = Database::instantiate();

$filter_status = $_GET['status'] ?? '';
$search_query = $_GET['search'] ?? '';

$where = "";
$params = [];

if (!empty($filter_status)) {
    $where = "i.status = ?";
    $params[] = $filter_status;
}

if (!empty($search_query)) {
    if (!empty($where)) $where .= " AND ";
    $where .= "(j.title LIKE ? OR u.username LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

$interviews = $db->select(
    "interviews i 
     LEFT JOIN applications a ON i.application_id = a.id 
     LEFT JOIN jobs j ON a.job_id = j.id 
     LEFT JOIN users u ON a.user_id = u.id",
    "i.*, j.title as job_title, u.username as applicant_name",
    $where,
    $params,
    "ORDER BY i.interview_date DESC, i.interview_time DESC"
);

$totalInterviews = $db->count("interviews");
$scheduledInterviews = $db->count("interviews", "status = ?", ["Scheduled"]);
$completedInterviews = $db->count("interviews", "status = ?", ["Completed"]);
$cancelledInterviews = $db->count("interviews", "status = ?", ["Cancelled"]);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_interview'])) {
        $interviewId = $_POST['interview_id'];
        $db->delete("interviews", "id = ?", [$interviewId]);
        header("Location: manage_interviews.php?success=Interview deleted successfully" . (!empty($filter_status) ? "&status=$filter_status" : "") . (!empty($search_query) ? "&search=$search_query" : ""));
        exit();
    }
    
    if (isset($_POST['update_status'])) {
        $interviewId = $_POST['interview_id'];
        $newStatus = $_POST['status'];
        if (in_array($newStatus, ['Scheduled', 'Completed', 'Cancelled'])) {
            $db->update("interviews", ["status" => $newStatus], "id = ?", [$interviewId]);
            if ($newStatus === 'Cancelled') {
                $interview = $db->select("interviews i JOIN applications a ON i.application_id = a.id JOIN jobs j ON a.job_id = j.id", 
                    "a.user_id, j.title", 
                    "i.id = ?", 
                    [$interviewId])[0];
                $db->insert("notifications", [
                    'user_id' => $interview->user_id,
                    'title' => 'Interview Cancelled',
                    'message' => "Your interview for '{$interview->title}' has been cancelled.",
                    'related_id' => $interviewId,
                    'type' => 'interview_cancelled'
                ]);
            }
            header("Location: manage_interviews.php?success=Interview status updated" . (!empty($filter_status) ? "&status=$filter_status" : "") . (!empty($search_query) ? "&search=$search_query" : ""));
            exit();
        } else {
            header("Location: manage_interviews.php?error=Invalid status selected");
            exit();
        }
    }
}

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="row mb-4">
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2 class="mb-2 fw-bold">Interview Management</h2>
                    <p class="text-muted mb-0">View and manage scheduled interviews</p>
                </div>
            </div>
        </div>
    </div>

    <div class="row mb-4 g-4">
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-primary text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <h6 class="card-title mb-1">Total Interviews</h6>
                    <h3 class="mb-0 fw-bold"><?= $totalInterviews ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-info text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h6 class="card-title mb-1">Scheduled Interviews</h6>
                    <h3 class="mb-0 fw-bold"><?= $scheduledInterviews ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-success text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h6 class="card-title mb-1">Completed Interviews</h6>
                    <h3 class="mb-0 fw-bold"><?= $completedInterviews ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-danger text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-times-circle"></i>
                    </div>
                    <h6 class="card-title mb-1">Cancelled Interviews</h6>
                    <h3 class="mb-0 fw-bold"><?= $cancelledInterviews ?></h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card dashboard-card border-0 mb-4"style="overflow: visible; z-index: 100;">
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
                        <a href="manage_interviews.php" class="btn btn-outline-secondary">
                            <i class="fas fa-sync"></i> Reset
                        </a>
                        <div class="dropdown">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" 
                                    data-bs-toggle="dropdown">
                                <i class="fas fa-filter me-1"></i>Filter: <?= !empty($filter_status) ? $filter_status : 'All' ?>
                            </button>
                            <ul class="dropdown-menu">
                                <li><a class="dropdown-item <?= empty($filter_status) ? 'active' : '' ?>" href="manage_interviews.php">All Interviews</a></li>
                                <li><a class="dropdown-item <?= $filter_status === 'Scheduled' ? 'active' : '' ?>" href="manage_interviews.php?status=Scheduled">Scheduled</a></li>
                                <li><a class="dropdown-item <?= $filter_status === 'Completed' ? 'active' : '' ?>" href="manage_interviews.php?status=Completed">Completed</a></li>
                                <li><a class="dropdown-item <?= $filter_status === 'Cancelled' ? 'active' : '' ?>" href="manage_interviews.php?status=Cancelled">Cancelled</a></li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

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

    <div class="card dashboard-card border-0"style="position: relative; z-index: 1;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Interviews List</h5>
            <span class="badge bg-primary"><?= count($interviews) ?> interviews</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table admin-table table-hover mb-0" id="interviews-table">
                    <thead>
                        <tr>
                            <th>Job Title</th>
                            <th>Applicant</th>
                            <th>Date</th>
                            <th>Time</th>
                            <th>Type</th>
                            <th>Location</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($interviews) && is_array($interviews)): ?>
                            <?php foreach ($interviews as $interview): ?>
                            <tr>
                                <td><?= htmlspecialchars($interview->job_title ?? 'Unknown Job') ?></td>
                                <td><?= htmlspecialchars($interview->applicant_name ?? 'Unknown Applicant') ?></td>
                                <td><?= date('M j, Y', strtotime($interview->interview_date)) ?></td>
                                <td><?= date('g:i A', strtotime($interview->interview_time)) ?></td>
                                <td><?= htmlspecialchars($interview->interview_type) ?></td>
                                <td><?= htmlspecialchars($interview->location) ?></td>
                                <td>
                                    <span class="status-badge badge-<?= $interview->status == 'Scheduled' ? 'info' : ($interview->status == 'Completed' ? 'success' : ($interview->status == 'Cancelled' ? 'danger' : 'secondary')) ?>">
                                        <?= htmlspecialchars($interview->status ?: 'Scheduled') ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <a href="view_interview.php?id=<?= $interview->id ?>" class="btn btn-sm btn-outline-info">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <form method="POST" style="display:inline;" onsubmit="this.querySelector('select').disabled = true;">
                                            <input type="hidden" name="interview_id" value="<?= $interview->id ?>">
                                            <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                                <option value="Scheduled" <?= $interview->status == 'Scheduled' ? 'selected' : '' ?>>Scheduled</option>
                                                <option value="Completed" <?= $interview->status == 'Completed' ? 'selected' : '' ?>>Completed</option>
                                                <option value="Cancelled" <?= $interview->status == 'Cancelled' ? 'selected' : '' ?>>Cancelled</option>
                                            </select>
                                            <input type="hidden" name="update_status" value="1">
                                        </form>
                                        <form method="POST" style="display:inline;">
                                            <input type="hidden" name="interview_id" value="<?= $interview->id ?>">
                                            <button type="submit" name="delete_interview" class="btn btn-sm btn-outline-danger" 
                                                    onclick="return confirm('Are you sure you want to delete this interview?')">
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
                                        <i class="fas fa-calendar-alt fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No interviews found</h5>
                                        <p class="text-muted">Try adjusting your search or filter criteria</p>
                                        <a href="manage_interviews.php" class="btn btn-outline-primary">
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

<?php require_once('layout/footer.php'); ?>

<script>
$(document).ready(function() {
    if ($.fn.DataTable.isDataTable('#interviews-table')) {
        $('#interviews-table').DataTable().destroy();
    }
    $('#interviews-table').DataTable({
        responsive: true,
        pageLength: 10,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search interviews..."
        },
        columnDefs: [
            { orderable: false, targets: -1 }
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