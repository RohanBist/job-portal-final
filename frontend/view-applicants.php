<?php
// frontend/view-applicants.php  -  review applicants for one job
// (rendered inside layout/employer-shell-header.php)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/resume_categories.php';
require_once $root . 'helpers/job_match.php';
require_once $root . 'helpers/job_rules.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db     = Database::instantiate();
$job_id = (int) ($_GET['job_id'] ?? 0);
$found  = $db->select('jobs', '*', 'id = ? AND employer_id = ?', [$job_id, (int) $_SESSION['user']['id']]);
if (!$found) {
    echo '<div class="alert alert-danger">Job not found. <a href="main.php?page=manage-jobs" class="alert-link">Back to Manage jobs</a></div>';
    return;
}
$job = $found[0];

// Filter tabs and pages
$tabs = ['' => 'All', 'Pending' => 'Under review', 'Approved' => 'Approved', 'Interview Scheduled' => 'Interview', 'Declined' => 'Declined', 'Withdrawn' => 'Withdrawn'];
$filter = array_key_exists($_GET['filter'] ?? '', $tabs) ? ($_GET['filter'] ?? '') : '';

$counts = ['' => 0];
foreach ($db->select('applications', 'status, COUNT(*) AS n', 'job_id = ?', [$job_id], 'GROUP BY status') ?: [] as $c) {
    $counts[$c->status] = (int) $c->n;
    $counts[''] += (int) $c->n;
}

$perPage = 6;
$total   = $counts[$filter] ?? 0;
$pages   = max(1, (int) ceil($total / $perPage));
$pageNo  = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset  = ($pageNo - 1) * $perPage;

$where  = 'a.job_id = ?';
$params = [$job_id];
if ($filter !== '') { $where .= ' AND a.status = ?'; $params[] = $filter; }

$applications = $db->select(
    'applications a JOIN users u ON a.user_id = u.id LEFT JOIN seeker_profiles sp ON sp.user_id = u.id',
    "a.*, u.email, COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant",
    $where, $params,
    'ORDER BY a.applied_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
) ?: [];

$csrf = Session::csrfToken();

$allCategories = resume_categories();
$statusClass = ['Pending' => 'pending', 'Approved' => 'approved', 'Interview Scheduled' => 'interview', 'Declined' => 'declined', 'Withdrawn' => 'declined'];
$flash = [
    'approved' => 'Application approved.', 'declined' => 'Application declined.',
    'interview_scheduled' => 'Interview scheduled.', 'category_saved' => 'Category review saved.',
][$_GET['status'] ?? ''] ?? null;

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$url = fn($f, $p = 1) => $e('main.php?' . http_build_query(['page' => 'view-applicants', 'job_id' => $job_id, 'filter' => $f, 'p' => $p]));
?>

<style>
.va-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 20px; }
.va-tab, .va-page { border: 1px solid var(--sk-border); border-radius: 8px; padding: 7px 14px; background: #fff; color: var(--sk-text); text-decoration: none; font-size: .85rem; }
.va-tab.active, .va-page.active { background: var(--sk-primary); border-color: var(--sk-primary); color: #fff; }
.va-card { margin-bottom: 16px; }
.va-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
.va-match { background: #f8f9fb; border-radius: 10px; padding: 12px 16px; margin: 16px 0; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; font-size: .86rem; }
.va-actions { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.va-actions .va-end { margin-left: auto; display: flex; gap: 8px; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1"><?= $e($job->title) ?></h1>
        <p class="sk-sub"><?= job_filled_count($db, $job->id) ?> of <?= (int) $job->vacancies ?> vacancies filled</p>
    </div>
    <a href="main.php?page=manage-jobs" class="btn btn-outline-secondary">Back to Manage jobs</a>
</div>

<?php if ($flash): ?><div class="alert alert-success"><?= $e($flash) ?></div><?php endif; ?>

<nav class="va-tabs" aria-label="Filter by status">
    <?php foreach ($tabs as $key => $label): ?>
        <a class="va-tab <?= $filter === $key ? 'active' : '' ?>" href="<?= $url($key) ?>"><?= $label ?> (<?= $counts[$key] ?? 0 ?>)</a>
    <?php endforeach; ?>
</nav>

<?php if (!$applications): ?>
    <div class="sk-card text-center text-muted py-5">No applicants here yet.</div>
<?php endif; ?>

<?php foreach ($applications as $app):
    $id = (int) $app->id;
    $predicted = $app->predicted_category ?? '';
    $confirmed = $app->confirmed_category ?? null;
    $level = in_array($app->match_level ?? '', ['High', 'Medium', 'Low'], true) ? $app->match_level : 'Low';
    $flag = $confirmed ? compute_job_match($db, $confirmed, 'High', $job->category_id) : ($app->job_match ?? null);
    $topLabels = [];
    foreach (json_decode($app->top_predictions ?? '[]', true) ?: [] as $t) {
        if (isset($t['category']) && in_array($t['category'], $allCategories, true)) $topLabels[] = $t['category'];
    }
?>
    <div class="sk-card va-card">
        <div class="va-top">
            <div>
                <h2 class="h6 fw-bold mb-1"><?= $e($app->applicant) ?></h2>
                <div class="small text-muted"><?= $e($app->email) ?>, applied <?= date('M j, Y', strtotime($app->applied_at)) ?></div>
            </div>
            <span class="sk-status <?= $statusClass[$app->status] ?? 'pending' ?>"><?= $e($tabs[$app->status] ?? $app->status) ?></span>
        </div>

        <div class="va-match">
            <?php if ($predicted): ?>
                <span>Suggested category: <strong><?= $e(pretty_category($predicted)) ?></strong> (<?= $level ?> confidence)</span>
                <?php if ($flag) echo job_match_badge($flag); ?>
                <?php if ($confirmed): ?>
                    <span class="text-primary"><?= $confirmed === $predicted ? 'Confirmed by you' : 'Changed to ' . $e(pretty_category($confirmed)) ?></span>
                <?php endif; ?>
                <button type="button" class="btn btn-sm btn-link ms-auto" data-bs-toggle="modal" data-bs-target="#review<?= $id ?>">Review category</button>
            <?php else: ?>
                <span class="text-muted">No category suggestion for this CV.</span>
            <?php endif; ?>
        </div>

        <div class="va-actions">
            <?php if (!empty($app->cv_filename)): ?>
                <a class="btn btn-sm btn-outline-primary" href="main.php?page=download-cv&filename=<?= urlencode($app->cv_filename) ?>&application_id=<?= $id ?>">View CV</a>
            <?php endif; ?>
            <?php if (!empty($app->cover_letter)): ?>
                <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#cover<?= $id ?>">Cover letter</button>
            <?php endif; ?>
            <div class="va-end">
                <?php if ($app->status === 'Pending'): ?>
                   <?php foreach (['decline' => ['Decline', 'btn-outline-danger'], 'approve' => ['Approve', 'btn-success']] as $act => [$text, $class]): ?>
    <form method="post" action="main.php?page=<?= $act ?>-applicant" <?= $act === 'decline' ? 'onsubmit="return confirm(\'Decline this application?\')"' : '' ?>>
        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
        <input type="hidden" name="id" value="<?= $id ?>">
        <button class="btn btn-sm <?= $class ?>"><?= $text ?></button>
    </form>
<?php endforeach; ?>
                <?php elseif ($app->status === 'Approved'): ?>
                    <a class="btn btn-sm btn-primary" href="main.php?page=schedule-interview&id=<?= $id ?>">Schedule interview</a>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <?php if (!empty($app->cover_letter)): ?>
        <div class="modal fade" id="cover<?= $id ?>" tabindex="-1">
            <div class="modal-dialog modal-lg modal-dialog-scrollable"><div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Cover letter from <?= $e($app->applicant) ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body"><?= nl2br($e($app->cover_letter)) ?></div>
            </div></div>
        </div>
    <?php endif; ?>

    <?php if ($predicted): ?>
        <div class="modal fade" id="review<?= $id ?>" tabindex="-1">
            <div class="modal-dialog"><form class="modal-content" method="post" action="main.php?page=confirm-category">
                <div class="modal-header">
                    <h5 class="modal-title">Review category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">This is only a suggestion from the CV text. It does not decide the application.</p>
                    <label class="form-label" for="cat<?= $id ?>">Category to use</label>
                    <select class="form-select" name="new_category" id="cat<?= $id ?>">
                        <?php foreach (['Model suggestions' => $topLabels, 'Other categories' => array_diff($allCategories, $topLabels)] as $group => $list): ?>
                            <optgroup label="<?= $group ?>">
                                <?php foreach ($list as $label): ?>
                                    <option value="<?= $e($label) ?>" <?= $label === ($confirmed ?: $predicted) ? 'selected' : '' ?>><?= $e(pretty_category($label)) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="application_id" value="<?= $id ?>">
                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                </div>
                <div class="modal-footer">
                    <button type="submit" name="action" value="confirm" class="btn btn-outline-success">Confirm suggestion</button>
                    <button type="submit" name="action" value="override" class="btn btn-primary">Use selected category</button>
                </div>
            </form></div>
        </div>
    <?php endif; ?>
<?php endforeach; ?>

<?php if ($pages > 1): ?>
    <nav class="d-flex justify-content-between align-items-center flex-wrap gap-2" aria-label="Pages">
        <span class="small text-muted">Showing <?= $offset + 1 ?>-<?= $offset + count($applications) ?> of <?= $total ?></span>
        <div class="d-flex flex-wrap gap-1">
            <?php for ($i = 1; $i <= $pages; $i++): ?>
                <a class="va-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= $url($filter, $i) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </div>
    </nav>
<?php endif; ?>

<script>
// Load Bootstrap JS only if the layout has not already loaded it (needed for the pop-ups)
window.addEventListener('load', function () {
    if (window.bootstrap) return;
    var s = document.createElement('script');
    s.src = 'https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js';
    document.body.appendChild(s);
});
</script>