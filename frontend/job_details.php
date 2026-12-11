<?php
// frontend/job-details.php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/job_display.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    echo "<div class='alert alert-danger'>Invalid Job ID.</div>";
    exit;
}

$db = Database::instantiate();
// FIX: Use select instead of selectOne
$jobs = $db->select('jobs', '*', 'id = ?', [$_GET['id']]);

if (!$jobs) {
    echo "<div class='alert alert-warning'>Job not found.</div>";
    exit;
}

$job = $jobs[0]; // Get the first job from the array
if ($job->status === 'Draft' && (int) ($_SESSION['user']['id'] ?? 0) !== (int) $job->employer_id) {
    echo "<div class='alert alert-warning'>Job not found.</div>";
    exit;
}

// Get category name
$categoryResult = $db->select('job_categories', 'name', 'id = ?', [$job->category_id]);
$categoryName = $categoryResult ? $categoryResult[0]->name : 'Uncategorized';
?>

<div class="container py-5">
    <div class="card shadow-sm">
        <div class="card-body">
            <!-- Job Title and Status -->
            <div class="d-flex justify-content-between align-items-start mb-3">
                <h2><?= htmlspecialchars($job->title) ?></h2>
                <span class="badge bg-<?= $job->status === 'Open' ? 'success' : ($job->status === 'Closed' ? 'danger' : 'secondary') ?> fs-6">
                    <?= htmlspecialchars(job_status_text($job))?>
                </span>
            </div>

            <!-- Category Badge -->
            <span class="badge bg-primary mb-3"><?= htmlspecialchars($categoryName) ?></span>

            <!-- Job Meta Information -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <p class="text-muted mb-2">
                        <i class="bi bi-person-circle me-2"></i><strong>Posted by:</strong> <?= htmlspecialchars($job->posted_by) ?>
                    </p>
                    <p class="text-muted mb-2">
                        <i class="bi bi-geo-alt me-2"></i><strong>Location:</strong> <?= htmlspecialchars($job->location ?? 'Not specified') ?>
                    </p>
                    <p class="text-muted mb-2">
                        <i class="bi bi-clock me-2"></i><strong>Type:</strong> <?= htmlspecialchars($job->type ?? 'Not specified') ?>
                    </p>
                    <?php if (!empty($job->work_mode)): ?>
                    <p class="text-muted mb-2"><i class="bi bi-building me-2"></i><strong>Work mode:</strong> <?= htmlspecialchars($job->work_mode) ?></p>
                    <?php endif; ?>
                    <?php if (!empty($job->experience)): ?>
                    <p class="text-muted mb-2"><i class="bi bi-award me-2"></i><strong>Experience:</strong> <?= htmlspecialchars($job->experience) ?></p>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <p class="text-muted mb-2">
                        <?= htmlspecialchars(job_salary_text($job)) ?>
                    </p>
                    <p class="text-muted mb-2">
                        <i class="bi bi-calendar me-2"></i><strong>Posted at:</strong> <?= date('F j, Y', strtotime($job->posted_at)) ?>
                    </p>
                </div>
            </div>

            <hr>

            <!-- Job Description -->
            <div class="mb-4">
                <h5 class="mb-3">Job Description</h5>
                <p class="lead"><?= nl2br(htmlspecialchars($job->description)) ?></p>
            </div>

            <?php $skillList = job_skills_list($job); if ($skillList): ?>
            <div class="mb-4">
                <h5 class="mb-3">Required skills</h5>
                <?php foreach ($skillList as $s): ?>
                    <span class="badge bg-light text-dark border me-2 mb-2"><?= htmlspecialchars($s) ?></span>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <hr>

            <!-- Apply Button (only show if job is open) -->
            <?php if ($job->status === 'Open'): ?>
                <a href="main.php?page=apply_job&id=<?= (int)$job->id ?>" class="btn btn-primary btn-lg">
                    <i class="bi bi-send me-2"></i>Apply for this Job
                </a>
            <?php else: ?>
                <div class="alert alert-warning">
                    <i class="bi bi-exclamation-circle me-2"></i>This job is currently <?= strtolower($job->status) ?>. Applications are not being accepted at this time.
                </div>
            <?php endif; ?>

            <!-- Back Button -->
            <a href="main.php?page=jobs" class="btn btn-outline-secondary ms-2">
                <i class="bi bi-arrow-left me-2"></i>Back to Jobs
            </a>
        </div>
    </div>
</div>

<style>
.card {
    border: none;
    border-radius: 12px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.1);
}

.card-body {
    padding: 2rem;
}

.badge {
    font-size: 0.8rem;
    padding: 0.5rem 1rem;
}

.lead {
    line-height: 1.8;
    font-size: 1.1rem;
}
</style>