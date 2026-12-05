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
    "jobs j 
     JOIN job_categories c ON j.category_id = c.id
     LEFT JOIN applications a ON j.id = a.job_id",
    "j.*, c.name AS category_name, COUNT(a.id) AS applicant_count",
    "j.employer_id = ? GROUP BY j.id",
    [$_SESSION['user']['id']],
    "ORDER BY j.posted_at DESC"
);
?>

<div class="container py-5">
    <h2 class="mb-4">Employer Dashboard</h2>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-primary">
                <div class="card-body text-center">
                    <h5 class="card-title">Total Jobs</h5>
                    <span class="badge bg-primary fs-4"><?= count($jobs) ?></span>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-success">
                <div class="card-body text-center">
                    <h5 class="card-title">Open Jobs</h5>
                    <span class="badge bg-success fs-4">
                        <?= array_reduce($jobs, function($carry, $job) {
                            return $carry + ($job->status === 'Open' ? 1 : 0);
                        }, 0) ?>
                    </span>
                </div>
            </div>
        </div>
        <div class="col-md-4 mb-3">
            <div class="card shadow-sm border-info">
                <div class="card-body text-center">
                    <h5 class="card-title">Total Applicants</h5>
                    <span class="badge bg-info fs-4">
                        <?= array_reduce($jobs, function($carry, $job) {
                            return $carry + $job->applicant_count;
                        }, 0) ?>
                    </span>
                </div>
            </div>
        </div>
    </div>

    <a href="main.php?page=post_job" class="btn btn-success mb-3">
        <i class="bi bi-plus-circle"></i> Post New Job
    </a>

    <?php if ($jobs): ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Job Title</th>
                        <th>Category</th>
                        <th>Posted At</th>
                        <th>Applicants</th>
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
                                <span class="badge bg-<?= $job->applicant_count > 0 ? 'success' : 'secondary' ?>">
                                    <?= $job->applicant_count ?>
                                </span>
                                <a href="main.php?page=view-applicants&job_id=<?= $job->id ?>" class="btn btn-sm btn-info">
                                    <i class="bi bi-eye"></i> View
                                </a>
                            </td>
                            <td>
                                <select class="form-select form-select-sm status-dropdown" data-job-id="<?= $job->id ?>">
                                    <option value="Open" <?= ($job->status === 'Open') ? 'selected' : '' ?>>Open</option>
                                    <option value="Closed" <?= ($job->status === 'Closed') ? 'selected' : '' ?>>Closed</option>
                                    <option value="Draft" <?= ($job->status === 'Draft') ? 'selected' : '' ?>>Draft</option>
                                </select>
                            </td>
                            <td>
                                <div class="btn-group" role="group">
                                    <a href="main.php?page=edit-job&id=<?= $job->id ?>" class="btn btn-sm btn-warning">
                                        <i class="bi bi-pencil"></i> Edit
                                    </a>
                                    <button type="button" class="btn btn-sm btn-danger delete-job" data-job-id="<?= $job->id ?>" data-job-title="<?= htmlspecialchars($job->title) ?>">
                                        <i class="bi bi-trash"></i> Delete
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info text-center">
            <i class="bi bi-info-circle"></i> You haven't posted any jobs yet.
            <a href="main.php?page=post_job" class="alert-link">Post your first job</a>
        </div>
    <?php endif; ?>
</div>


<?php
// Include footer - update path to correct location

?>