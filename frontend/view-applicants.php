<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/resume_categories.php';
require_once $root . 'helpers/job_match.php';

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

// CSRF token for the review forms
if (empty($_SESSION['review_csrf'])) {
    $_SESSION['review_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['review_csrf'];

$allCategories = resume_categories();
$levelBadge = ['High' => 'success', 'Medium' => 'warning text-dark', 'Low' => 'secondary'];
$statusBadge = ['Approved' => 'success', 'Declined' => 'danger', 'Interview Scheduled' => 'info text-dark','Withdrawn' => 'secondary',];
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3>Applicants for: <?= htmlspecialchars($job->title) ?></h3>
        <p class="text-muted">Vacancies: <?= (int)$job->vacancies ?> | Filled: <?= job_filled_count($db, $job->id) ?></p>
        <a href="main.php?page=employer-dashboard" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left"></i> Back to Dashboard
        </a>
    </div>

    <?php if (isset($_GET['status'])): ?>
        <?php if ($_GET['status'] === 'approved'): ?>
            <div class="alert alert-success">Application approved successfully!</div>
        <?php elseif ($_GET['status'] === 'declined'): ?>
            <div class="alert alert-info">Application declined.</div>
        <?php elseif ($_GET['status'] === 'interview_scheduled'): ?>
            <div class="alert alert-success">Interview scheduled successfully!</div>
        <?php elseif ($_GET['status'] === 'category_saved'): ?>
            <div class="alert alert-success">Category review saved.</div>
        <?php endif; ?>
    <?php endif; ?>

    <?php if ($applications): ?>
        <div class="table-responsive mt-4">
            <table class="table table-hover align-middle">
                <thead class="table-dark">
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Cover Letter</th>
                        <th>CV</th>
                        <th>Suggested Category</th>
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

                            <!-- Suggested category (resume classification) -->
                            <td style="min-width: 210px;">
                                <?php if (!empty($app->predicted_category)): ?>
                                    <?php
                                    $level = in_array($app->match_level ?? '', ['High', 'Medium', 'Low'], true)
                                        ? $app->match_level : 'Low';

                                    $topList = json_decode($app->top_predictions ?? '[]', true);
                                    if (!is_array($topList)) {
                                        $topList = [];
                                    }
                                    $topLabels = [];
                                    foreach ($topList as $t) {
                                        if (is_array($t) && isset($t['category'])
                                            && in_array($t['category'], $allCategories, true)) {
                                            $topLabels[] = $t['category'];
                                        }
                                    }
                                    $otherLabels = array_values(array_diff($allCategories, $topLabels));

                                    $confirmed = $app->confirmed_category ?? null;
                                    $selectedLabel = $confirmed ?: $app->predicted_category;
                                    ?>
                                    <div>
                                        <strong><?= htmlspecialchars(pretty_category($app->predicted_category)) ?></strong>
                                        <span class="badge bg-<?= $levelBadge[$level] ?>"><?= $level ?> match</span>
                                        <?php
$flag = $app->job_match ?? null;
if ($confirmed) {
    // The employer reviewed the category, so judge the match on their choice
    $flag = compute_job_match($db, $confirmed, 'High', $job->category_id);
}
?>
<?php if ($flag): ?>
    <div class="mt-1"><?= job_match_badge($flag) ?></div>
<?php endif; ?>
                                    </div>

                                    <?php if ($confirmed): ?>
                                        <?php if ($confirmed === $app->predicted_category): ?>
                                            <div class="small text-success">Confirmed</div>
                                        <?php else: ?>
                                            <div class="small text-primary">Changed to: <?= htmlspecialchars(pretty_category($confirmed)) ?></div>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <button type="button" class="btn btn-sm btn-outline-secondary mt-1" data-bs-toggle="modal" data-bs-target="#reviewModal<?= $app->id ?>">
                                        Review
                                    </button>

                                    <!-- Review Modal -->
                                    <div class="modal fade" id="reviewModal<?= $app->id ?>" tabindex="-1">
                                        <div class="modal-dialog">
                                            <div class="modal-content">
                                                <form method="post" action="main.php?page=confirm-category">
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Review category - <?= htmlspecialchars($app->username) ?></h5>
                                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                                    </div>
                                                    <div class="modal-body">
                                                        <p class="small text-muted mb-3">
                                                            The system suggests a category from the CV text. It is only a
                                                            suggestion to help screening and does not decide the application.
                                                        </p>

                                                        <p class="mb-1"><strong>Match level:</strong>
                                                            <span class="badge bg-<?= $levelBadge[$level] ?>"><?= $level ?></span>
                                                        </p>

                                                        <?php if ($topLabels): ?>
                                                            <p class="mb-1"><strong>Top suggestions:</strong></p>
                                                            <ol class="mb-3">
                                                                <?php foreach ($topLabels as $label): ?>
                                                                    <li><?= htmlspecialchars(pretty_category($label)) ?></li>
                                                                <?php endforeach; ?>
                                                            </ol>
                                                        <?php endif; ?>

                                                        <label class="form-label" for="newCategory<?= $app->id ?>"><strong>Category to use</strong></label>
                                                        <select class="form-select" name="new_category" id="newCategory<?= $app->id ?>">
                                                            <?php if ($topLabels): ?>
                                                                <optgroup label="Model suggestions">
                                                                    <?php foreach ($topLabels as $label): ?>
                                                                        <option value="<?= htmlspecialchars($label) ?>" <?= $label === $selectedLabel ? 'selected' : '' ?>>
                                                                            <?= htmlspecialchars(pretty_category($label)) ?>
                                                                        </option>
                                                                    <?php endforeach; ?>
                                                                </optgroup>
                                                            <?php endif; ?>
                                                            <optgroup label="Other categories">
                                                                <?php foreach ($otherLabels as $label): ?>
                                                                    <option value="<?= htmlspecialchars($label) ?>" <?= $label === $selectedLabel ? 'selected' : '' ?>>
                                                                        <?= htmlspecialchars(pretty_category($label)) ?>
                                                                    </option>
                                                                <?php endforeach; ?>
                                                            </optgroup>
                                                        </select>

                                                        <input type="hidden" name="application_id" value="<?= (int) $app->id ?>">
                                                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                                    </div>
                                                    <div class="modal-footer">
                                                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                        <button type="submit" name="action" value="confirm" class="btn btn-success">
                                                            Confirm suggestion
                                                        </button>
                                                        <button type="submit" name="action" value="override" class="btn btn-primary">
                                                            Use selected category
                                                        </button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <span class="text-muted">Not available</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge bg-<?= $statusBadge[$app->status] ?? 'warning' ?>">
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