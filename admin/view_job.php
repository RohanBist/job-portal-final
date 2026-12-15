<?php
require_once __DIR__ . '/_guard.php';
// admin/view_job.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}
require('../configs/configs.php');
require_once('../autoload.php');
if (is_file('../helpers/job_rules.php')) { require_once('../helpers/job_rules.php'); }

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

$db     = Database::instantiate();
$job_id = (int) ($_GET['id'] ?? 0);
$found  = $db->select(
    'jobs j LEFT JOIN job_categories c ON j.category_id = c.id',
    'j.*, c.name AS category_name',
    'j.id = ?', [$job_id]
);
if (!$found) {
    header('Location: manage_jobs.php?result=missing');
    exit();
}
$job = $found[0];

if (empty($_SESSION['admin_jobs_csrf'])) {
    $_SESSION['admin_jobs_csrf'] = bin2hex(random_bytes(32));
}

// Applications for this job, grouped by status
$byStatus = [];
foreach ($db->select('applications', "COALESCE(NULLIF(status, ''), 'Pending') AS st, COUNT(*) AS n", 'job_id = ?', [$job_id], 'GROUP BY st') ?: [] as $r) {
    $byStatus[$r->st] = (int) $r->n;
}
$totalApps = array_sum($byStatus);
$recent = $db->select(
    'applications a JOIN users u ON u.id = a.user_id LEFT JOIN seeker_profiles sp ON sp.user_id = u.id',
    "a.id, a.status, a.applied_at, COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant",
    'a.job_id = ?', [$job_id], 'ORDER BY a.applied_at DESC LIMIT 5'
) ?: [];
$filled = function_exists('job_filled_count') ? job_filled_count($db, $job_id) : null;

$statusLabel = ['Pending' => 'Under review', 'Approved' => 'Approved', 'Interview Scheduled' => 'Interview', 'Declined' => 'Declined', 'Withdrawn' => 'Withdrawn'];
$pillClass   = ['Open' => 'open', 'Closed' => 'closed', 'Draft' => 'draft'];
$skills      = array_filter(array_map('trim', explode(',', (string) ($job->skills ?? ''))));
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$salary = 'Negotiable';
if (!empty($job->salary) && is_numeric($job->salary)) {
    $salary = 'Rs. ' . number_format((float) $job->salary);
    if (!empty($job->salary_max) && is_numeric($job->salary_max)) { $salary .= ' - ' . number_format((float) $job->salary_max); }
    $salary .= ' / month';
}

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.vj-pill { padding: 3px 12px; border-radius: 6px; font-size: .78rem; font-weight: 600; }
.vj-pill.open { background: #e7f8f1; color: #047857; }
.vj-pill.closed { background: #f1f5f9; color: #475569; }
.vj-pill.draft { background: #fef3c7; color: #92400e; }
.vj-label { font-size: .75rem; color: var(--ad-muted); margin-bottom: 2px; }
.vj-chip { display: inline-block; background: #f1f3f6; border-radius: 6px; padding: 4px 10px; font-size: .78rem; margin: 0 6px 6px 0; }
.vj-desc { white-space: pre-line; overflow-wrap: anywhere; }
.vj-row { display: flex; justify-content: space-between; padding: 6px 0; font-size: .88rem; }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><?= $e($job->title) ?></h1>
            <p class="text-muted mb-0"><?= $e($job->posted_by) ?> &middot; <?= $e($job->category_name ?? 'Uncategorized') ?></p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($job->status === 'Open'): ?>
                <a class="btn btn-outline-secondary" href="../main.php?page=job_details&id=<?= $job_id ?>" target="_blank" rel="noopener">View public page</a>
            <?php endif; ?>
            <a href="manage_jobs.php" class="btn btn-outline-primary">Back to jobs</a>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card p-4 mb-3">
                <div class="row g-3">
                    <div class="col-6 col-md-3"><div class="vj-label">Status</div><span class="vj-pill <?= $pillClass[$job->status] ?? 'closed' ?>"><?= $e($job->status) ?></span></div>
                    <div class="col-6 col-md-3"><div class="vj-label">Location</div><?= $e($job->location ?: 'Not set') ?></div>
                    <div class="col-6 col-md-3"><div class="vj-label">Work mode</div><?= $e($job->work_mode ?: 'Not set') ?></div>
                    <div class="col-6 col-md-3"><div class="vj-label">Employment type</div><?= $e($job->type ?: 'Not set') ?></div>
                    <div class="col-6 col-md-3"><div class="vj-label">Salary</div><?= $e($salary) ?></div>
                    <div class="col-6 col-md-3"><div class="vj-label">Experience</div><?= $e($job->experience ?: 'Not set') ?></div>
                    <div class="col-6 col-md-3"><div class="vj-label">Deadline</div><?= !empty($job->deadline) ? date('M j, Y', strtotime($job->deadline)) : 'None' ?></div>
                    <div class="col-6 col-md-3"><div class="vj-label">Posted</div><?= date('M j, Y, g:i A', strtotime($job->posted_at)) ?></div>
                </div>
            </div>

            <div class="card p-4 mb-3">
                <h2 class="h6 fw-bold mb-3">Description</h2>
                <div class="vj-desc"><?= $job->description !== '' && $job->description !== null ? $e($job->description) : '<span class="text-muted">No description.</span>' ?></div>
                <?php if ($skills): ?>
                    <h2 class="h6 fw-bold mt-4 mb-2">Required skills</h2>
                    <div><?php foreach ($skills as $s): ?><span class="vj-chip"><?= $e($s) ?></span><?php endforeach; ?></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="card p-4 mb-3">
                <h2 class="h6 fw-bold mb-2">Applications</h2>
                <div class="vj-row"><span>Total</span><strong><?= $totalApps ?></strong></div>
                <?php foreach ($statusLabel as $key => $label): if (empty($byStatus[$key])) continue; ?>
                    <div class="vj-row"><span class="text-muted"><?= $label ?></span><span><?= $byStatus[$key] ?></span></div>
                <?php endforeach; ?>
                <div class="vj-row border-top mt-2 pt-2"><span>Vacancies</span><strong><?= $filled !== null ? (int) $filled . ' of ' : '' ?><?= (int) $job->vacancies ?></strong></div>
            </div>

            <div class="card p-4 mb-3">
                <h2 class="h6 fw-bold mb-2">Latest applicants</h2>
                <?php if (!$recent): ?><div class="small text-muted">No applications yet.</div><?php endif; ?>
                <?php foreach ($recent as $r): ?>
                    <div class="vj-row">
                        <a class="text-decoration-none" href="view_application.php?id=<?= (int) $r->id ?>"><?= $e($r->applicant) ?></a>
                        <span class="small text-muted"><?= $e($statusLabel[$r->status ?: 'Pending'] ?? $r->status) ?></span>
                    </div>
                <?php endforeach; ?>
                <?php if ($totalApps > 5): ?><a class="small text-decoration-none" href="manage_applications.php?search=<?= urlencode($job->title) ?>">See all <?= $totalApps ?> &rarr;</a><?php endif; ?>
            </div>

            <?php if (in_array($job->status, ['Open', 'Closed'], true)): ?>
            <div class="card p-4">
                <h2 class="h6 fw-bold mb-3">Admin actions</h2>
                <form method="post" action="manage_jobs.php" class="d-flex flex-wrap gap-2">
                    <input type="hidden" name="csrf" value="<?= $e($_SESSION['admin_jobs_csrf']) ?>">
                    <input type="hidden" name="job_id" value="<?= $job_id ?>">
                    <?php if ($job->status === 'Open'): ?>
                        <button class="btn btn-outline-secondary" name="close_job" value="1" onclick="return confirm('Close this job?')">Close job</button>
                    <?php else: ?>
                        <button class="btn btn-outline-success" name="reopen_job" value="1">Reopen job</button>
                    <?php endif; ?>
                    <button class="btn btn-outline-danger" name="delete_job" value="1" onclick="return confirm('Delete this job? This cannot be undone.')">Delete job</button>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>