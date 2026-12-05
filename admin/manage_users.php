<?php
// admin/manage_users.php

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
$filter_type = $_GET['type'] ?? '';
$search_query = $_GET['search'] ?? '';

// Build WHERE clause
$where = "";
$params = [];

if (!empty($filter_type)) {
    $where = "user_type = ?";
    $params[] = $filter_type;
}

if (!empty($search_query)) {
    if (!empty($where)) $where .= " AND ";
    $where .= "(username LIKE ? OR email LIKE ?)";
    $params[] = "%$search_query%";
    $params[] = "%$search_query%";
}

// Get all users with filters
$users = $db->select("users", "*", $where, $params, "ORDER BY created_at DESC");

// Get user counts for stats
$totalUsers = $db->count("users");
$employerCount = $db->count("users", "user_type = ?", ["employer"]);
$seekerCount = $db->count("users", "user_type = ?", ["seeker"]);
$adminCount = $db->count("users", "user_type = ?", ["admin"]);

// Handle user actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['delete_user'])) {
        $userId = $_POST['user_id'];
        $db->delete("users", "id = ?", [$userId]);
        header("Location: manage_users.php?success=User deleted successfully" . (!empty($filter_type) ? "&type=$filter_type" : "") . (!empty($search_query) ? "&search=$search_query" : ""));
        exit();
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
                    <h2 class="mb-2 fw-bold">User Management</h2>
                    <p class="text-muted mb-0">Manage system users and permissions</p>
                </div>
                <a href="add_user.php" class="btn btn-primary">
                    <i class="fas fa-user-plus me-2"></i>Add New User
                </a>
            </div>
        </div>
    </div>

    <!-- Stats Cards -->
    <div class="row mb-4 g-4">
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-primary text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-users"></i>
                    </div>
                    <h6 class="card-title mb-1">Total Users</h6>
                    <h3 class="mb-0 fw-bold"><?= $totalUsers ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-success text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <h6 class="card-title mb-1">Job Seekers</h6>
                    <h3 class="mb-0 fw-bold"><?= $seekerCount ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-info text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-building"></i>
                    </div>
                    <h6 class="card-title mb-1">Employers</h6>
                    <h3 class="mb-0 fw-bold"><?= $employerCount ?></h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card dashboard-card border-0 bg-dark text-white p-3">
                <div class="card-body text-center">
                    <div class="card-icon mb-2">
                        <i class="fas fa-user-shield"></i>
                    </div>
                    <h6 class="card-title mb-1">Admins</h6>
                    <h3 class="mb-0 fw-bold"><?= $adminCount ?></h3>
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
                        <input type="text" name="search" class="form-control me-2" placeholder="Search users..." 
                               value="<?= htmlspecialchars($search_query) ?>">
                        <button type="submit" class="btn btn-outline-primary">
                            <i class="fas fa-search"></i>
                        </button>
                    </form>
                </div>
                <div class="col-md-6">
                    <div class="d-flex gap-2 justify-content-md-end">
                        <a href="manage_users.php" class="btn btn-outline-secondary">
                            <i class="fas fa-sync"></i> Reset
                        </a>
                        <div class="dropdown" style="position: static;">
                            <button class="btn btn-outline-primary dropdown-toggle" type="button" 
                                    id="filterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fas fa-filter me-1"></i>Filter: <?= !empty($filter_type) ? ucfirst($filter_type) : 'All' ?>
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="filterDropdown" style="position: absolute; left: auto; right: 0; transform: translateY(10px); z-index: 1000;">
                                <li><a class="dropdown-item <?= empty($filter_type) ? 'active' : '' ?>" href="manage_users.php">All Users</a></li>
                                <li><a class="dropdown-item <?= $filter_type === 'seeker' ? 'active' : '' ?>" href="manage_users.php?type=seeker">Job Seekers</a></li>
                                <li><a class="dropdown-item <?= $filter_type === 'employer' ? 'active' : '' ?>" href="manage_users.php?type=employer">Employers</a></li>
                                <li><a class="dropdown-item <?= $filter_type === 'admin' ? 'active' : '' ?>" href="manage_users.php?type=admin">Admins</a></li>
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

    <!-- Users Table -->
   <div class="card dashboard-card border-0" style="position: relative; z-index: 1;">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0">Users List</h5>
            <span class="badge bg-primary"><?= count($users) ?> users</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table admin-table table-hover mb-0" id="users-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Type</th>
                            <th>Joined</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($users)): ?>
                            <?php foreach ($users as $user): ?>
                            <?php
                                // Handle empty user_type
                                $userType = !empty($user->user_type) ? $user->user_type : 'unknown';
                                $badgeClass = $userType == 'admin' ? 'dark' : ($userType == 'employer' ? 'info' : ($userType == 'seeker' ? 'success' : 'secondary'));
                                $iconClass = $userType == 'admin' ? 'user-shield' : ($userType == 'employer' ? 'building' : ($userType == 'seeker' ? 'user' : 'question'));
                            ?>
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="avatar me-3">
                                            <div class="bg-<?= $badgeClass ?> 
                                                rounded-circle d-flex align-items-center justify-content-center"
                                                style="width: 40px; height: 40px;">
                                                <span class="text-white fw-bold">
                                                    <?= strtoupper(substr($user->username, 0, 1)) ?>
                                                </span>
                                            </div>
                                        </div>
                                        <div>
                                            <h6 class="mb-0"><?= htmlspecialchars($user->username) ?></h6>
                                            <small class="text-muted">ID: <?= $user->id ?></small>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div>
                                        <div><?= htmlspecialchars($user->email) ?></div>
                                        <small class="text-muted">Last login: Recently</small>
                                    </div>
                                </td>
                                <td>
                                    <span class="status-badge badge-<?= $badgeClass ?>">
                                        <i class="fas fa-<?= $iconClass ?> me-1"></i>
                                        <?= ucfirst($userType) ?>
                                    </span>
                                </td>
                                <td>
                                    <div>
                                        <div><?= date('M j, Y', strtotime($user->created_at)) ?></div>
                                        <small class="text-muted"><?= date('g:i A', strtotime($user->created_at)) ?></small>
                                    </div>
                                </td>
                                <td>
                                    <div class="btn-group">
                                        <button class="btn btn-sm btn-outline-primary dropdown-toggle" 
                                                type="button" data-bs-toggle="dropdown">
                                            <i class="fas fa-cog"></i>
                                        </button>
                                        <ul class="dropdown-menu">
                                            <li>
                                                <a class="dropdown-item" href="edit_user.php?id=<?= $user->id ?>">
                                                    <i class="fas fa-edit me-2"></i>Edit User
                                                </a>
                                            </li>
                                            
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form method="POST" class="d-inline">
                                                    <input type="hidden" name="user_id" value="<?= $user->id ?>">
                                                    <button type="submit" name="delete_user" class="dropdown-item text-danger" 
                                                            onclick="return confirm('Are you sure you want to delete this user? This action cannot be undone.')">
                                                        <i class="fas fa-trash me-2"></i>Delete User
                                                    </button>
                                                </form>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center py-5">
                                    <div class="py-4">
                                        <i class="fas fa-users fa-3x text-muted mb-3"></i>
                                        <h5 class="text-muted">No users found</h5>
                                        <p class="text-muted">Try adjusting your search or filter criteria</p>
                                        <a href="manage_users.php" class="btn btn-outline-primary">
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
$(document).ready(function() {
    // Destroy existing DataTable instance if it exists
    if ($.fn.DataTable.isDataTable('#users-table')) {
        $('#users-table').DataTable().destroy();
    }
    
    // Initialize DataTable
    $('#users-table').DataTable({
        responsive: true,
        pageLength: 10,
        language: {
            search: "_INPUT_",
            searchPlaceholder: "Search users..."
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

/* Ensure the filter card has higher z-index than the users card */
.dashboard-card.mb-4 {
    z-index: 100;
}

/* Ensure the users card has lower z-index */
.dashboard-card:not(.mb-4) {
    z-index: 1;
}
</style>