<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Only employers allowed
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit();
}

// Validate job_id
if (!isset($_GET['job_id']) || !is_numeric($_GET['job_id'])) {
    die("Invalid request.");
}
$job_id = (int) $_GET['job_id'];

$db = Database::instantiate();

// Get job info
$jobResult = $db->select("jobs", "*", "id = ?", [$job_id]);
$job = (is_array($jobResult) && count($jobResult) > 0) ? $jobResult[0] : null;

if (!$job || $job->employer_id != $_SESSION['user']['id']) {
    die("Unauthorized access.");
}

// Get applications for this job
$applications = $db->select(
    "applications a JOIN users u ON a.user_id = u.id",
    "a.*, u.username, u.email",
    "a.job_id = ?",
    [$job_id],
    "ORDER BY a.applied_at DESC"
);
if (!is_array($applications)) {
    $applications = [];
}

// Define CV directory
define('CV_UPLOAD_DIR', $root . 'uploads/cvs/');
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Applicants for: <?= htmlspecialchars($job->title) ?></h3>
        <a href="main.php?page=employer-dashboard" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] === 'approved'): ?>
            <div class="alert alert-success">Application approved successfully!</div>
        <?php elseif ($_GET['status'] === 'declined'): ?>
            <div class="alert alert-info">Application declined.</div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($applications): ?>
        <div class="table-responsive mt-4">
            <table class="table table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Cover Letter</th>
                        <th>CV</th>
                        <th>Status</th>
                        <th>Applied At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $app): ?>
                        <tr>
                            <td><?= htmlspecialchars($app->username) ?></td>
                            <td><?= htmlspecialchars($app->email) ?></td>
                            <td>
                                <?php if (!empty($app->cover_letter)): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#coverLetterModal<?= $app->id ?>">
                                        View Cover Letter
                                    </button>
                                    
                                    <!-- Cover Letter Modal -->
                                    <div class="modal fade" id="coverLetterModal<?= $app->id ?>" tabindex="-1">
                                        <div class="modal-dialog modal-lg">
                                            <div class="modal-content">
                                                <div class="modal-header">
                                                    <h5 class="modal-title">Cover Letter - <?= htmlspecialchars($app->username) ?></h5>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                </div>
                                                <div class="modal-body">
                                                    <?= nl2br(htmlspecialchars($app->cover_letter)) ?>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">No cover letter</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($app->cv_filename)): ?>
                                    <a href="main.php?page=download-cv&filename=<?= urlencode($app->cv_filename) ?>&application_id=<?= $app->id ?>" class="btn btn-sm btn-outline-success">
    View CV
</a>
                                <?php else: ?>
                                    <span class="text-muted">No CV</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-<?= 
                                    $app->status === 'Approved' ? 'success' : 
                                    ($app->status === 'Declined' ? 'danger' : 'warning') 
                                ?>">
                                    <?= htmlspecialchars($app->status) ?>
                                </span>
                            </td>
                            <td><?= date("F j, Y", strtotime($app->applied_at)) ?></td>
                            <td>
    <?php if ($app->status === 'Pending'): ?>
        <a href="main.php?page=approve-applicant&id=<?= $app->id ?>&job_id=<?= $job_id ?>" class="btn btn-success btn-sm">Approve</a>
        <a href="main.php?page=decline-applicant&id=<?= $app->id ?>&job_id=<?= $job_id ?>" class="btn btn-danger btn-sm">Decline</a>
    <?php elseif ($app->status === 'Approved'): ?>
        <a href="main.php?page=schedule-interview&id=<?= $app->id ?>" class="btn btn-info btn-sm">Schedule Interview</a>
    <?php else: ?>
        <span class="text-muted">Processed</span>
    <?php endif; ?>
</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <div class="alert alert-info">No applicants yet.</div>
    <?php endif; ?>
</div>

<!-- Bootstrap JS (needed for modals) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<style>
.badge {
    font-size: 0.85em;
}
.btn-sm {
    padding: 0.25rem 0.5rem;
    font-size: 0.75rem;
}
</style>