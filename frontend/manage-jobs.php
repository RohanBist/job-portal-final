<?php
// frontend/employer-dashboard.php
//if (session_status() === PHP_SESSION_NONE) session_start();

require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Block access if not logged in or not employer
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit();
}

$db = Database::instantiate();

// Fetch jobs posted by this employer (latest first, with category name)
$jobs = $db->select(
    "jobs j JOIN job_categories c ON j.category_id = c.id",
    "j.*, c.name AS category_name",
    "j.employer_id = ?",
    [$_SESSION['user']['id']],
    "ORDER BY j.posted_at DESC"
);
?>

<div class="container py-5">
    <h2 class="mb-4">Employer Dashboard</h2>

    <!-- Summary Card -->
    <div class="mb-4">
        <div class="card shadow-sm">
            <div class="card-body d-flex justify-content-between align-items-center">
                <h5 class="mb-0">Total Jobs Posted</h5>
                <span class="badge bg-primary fs-6"><?= count($jobs) ?></span>
            </div>
        </div>
    </div>

    <a href="main.php?page=post_job" class="btn btn-success mb-3">+ Post New Job</a>

    <?php if ($jobs): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Job Title</th>
                        <th>Category</th>
                        <th>Posted At</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($jobs as $job): ?>
                        <tr>
                            <td>
                                <span title="<?= htmlspecialchars($job->title) ?>">
                                    <?= strlen($job->title) > 40 ? htmlspecialchars(substr($job->title, 0, 40)) . '…' : htmlspecialchars($job->title) ?>
                                </span>
                            </td>
                            <td><?= htmlspecialchars($job->category_name) ?></td>
                            <td><?= date("F j, Y", strtotime($job->posted_at)) ?></td>
                            <td>
                                <select class="form-select form-select-sm status-dropdown" data-job-id="<?= $job->id ?>">
                                    <option value="Open" <?= ($job->status === 'Open') ? 'selected' : '' ?>>Open</option>
                                    <option value="Closed" <?= ($job->status === 'Closed') ? 'selected' : '' ?>>Closed</option>
                                    <option value="Draft" <?= ($job->status === 'Draft') ? 'selected' : '' ?>>Draft</option>
                                </select>
                            </td>
                            <td>
                                <a href="main.php?page=edit-job&id=<?= $job->id ?>" class="btn btn-sm btn-warning">Edit</a>
                                <a href="main.php?page=delete-job&id=<?= $job->id ?>" 
                                   class="btn btn-sm btn-danger"
                                   onclick="return confirm('Are you sure you want to delete this job?')">
                                   Delete
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">You haven’t posted any jobs yet.</div>
    <?php endif; ?>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
$(document).ready(function() {
    $('.status-dropdown').change(function() {
        let jobId = $(this).data('job-id');
        let newStatus = $(this).val();

        $.post('update-job-status.php', { id: jobId, status: newStatus })
        .done(function() {
            alert('Job status updated to ' + newStatus);
        })
        .fail(function() {
            alert('Failed to update job status.');
        });
    });
});
</script>
