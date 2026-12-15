<?php
require_once __DIR__ . '/_guard.php';
// admin/manage_jobs.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}
require('../configs/configs.php');
require_once('../autoload.php');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

$db = Database::instantiate();
if (empty($_SESSION['admin_jobs_csrf'])) {
    $_SESSION['admin_jobs_csrf'] = bin2hex(random_bytes(32));
}

$tabs    = ['' => 'All', 'Open' => 'Open', 'Closed' => 'Closed', 'Draft' => 'Drafts'];
$status  = array_key_exists($_GET['status'] ?? '', $tabs) ? ($_GET['status'] ?? '') : '';
$search  = trim($_GET['search'] ?? '');
$perPage = 10;

$url = function (array $over = []) use ($status, $search) {
    $args = array_merge(['status' => $status, 'search' => $search, 'p' => 1], $over);
    $args = array_filter($args, fn($v) => $v !== '' && $v !== 1);
    return 'manage_jobs.php' . ($args ? '?' . http_build_query($args) : '');
};

// ---------- actions (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jobId  = (int) ($_POST['job_id'] ?? 0);
    $result = 'failed';
    $job    = $db->select('jobs', 'id, status, deadline', 'id = ?', [$jobId]);
    $job    = $job ? $job[0] : null;
    $today  = (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d');

    if (!hash_equals($_SESSION['admin_jobs_csrf'], $_POST['csrf'] ?? '')) {
        $result = 'token';
    } elseif (!$job) {
        $result = 'missing';
    } elseif (isset($_POST['delete_job'])) {
        $result = $db->delete('jobs', 'id = ?', [$jobId]) ? 'deleted' : 'failed';
    } elseif (isset($_POST['close_job']) && $job->status === 'Open') {
        $result = $db->update('jobs', ['status' => 'Closed'], 'id = ?', [$jobId]) ? 'closed' : 'failed';
    } elseif (isset($_POST['reopen_job']) && $job->status === 'Closed') {
        // A closed job can only reopen while its deadline has not passed
        $result = ($job->deadline && $job->deadline < $today)
            ? 'expired'
            : ($db->update('jobs', ['status' => 'Open'], 'id = ?', [$jobId]) ? 'reopened' : 'failed');
    }
    header('Location: ' . $url() . (strpos($url(), '?') === false ? '?' : '&') . 'result=' . $result);
    exit();
}

// ---------- counts ----------
$counts = ['' => 0, 'Open' => 0, 'Closed' => 0, 'Draft' => 0];
foreach ($db->select('jobs', 'status, COUNT(*) AS n', '', [], 'GROUP BY status') ?: [] as $r) {
    if (isset($counts[$r->status])) { $counts[$r->status] = (int) $r->n; }
    $counts[''] += (int) $r->n;
}

// ---------- filtered list with pages ----------
$where = [];
$params = [];
if ($status !== '') { $where[] = 'j.status = ?'; $params[] = $status; }
if ($search !== '') { $where[] = '(j.title LIKE ? OR j.posted_by LIKE ?)'; array_push($params, "%$search%", "%$search%"); }
$whereSql = implode(' AND ', $where);
$from = 'jobs j LEFT JOIN job_categories c ON j.category_id = c.id';

$total  = $db->count($from, $whereSql, $params);
$pages  = max(1, (int) ceil($total / $perPage));
$pageNo = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pageNo - 1) * $perPage;
$jobs   = $db->select(
    $from,
    'j.*, c.name AS category_name, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicant_count',
    $whereSql, $params,
    'ORDER BY j.posted_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
) ?: [];

$flash = [
    'deleted'  => ['success', 'Job deleted.'],
    'closed'   => ['success', 'Job closed.'],
    'reopened' => ['success', 'Job reopened.'],
    'expired'  => ['warning', 'This job cannot be reopened because its deadline has passed. Ask the employer to set a new deadline.'],
    'missing'  => ['warning', 'That job no longer exists.'],
    'token'    => ['danger', 'Your session expired. Please try again.'],
    'failed'   => ['danger', 'The action failed. If you were deleting, the job may still have applications linked to it.'],
][$_GET['result'] ?? ''] ?? null;

$pill = ['Open' => 'open', 'Closed' => 'closed', 'Draft' => 'draft'];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$salary = function ($j) {
    if (empty($j->salary) || !is_numeric($j->salary)) return 'Negotiable';
    $text = 'Rs. ' . number_format((float) $j->salary);
    return (!empty($j->salary_max) && is_numeric($j->salary_max)) ? $text . ' - ' . number_format((float) $j->salary_max) : $text;
};

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.mj-tab { display: inline-block; padding: 7px 14px; border: 1px solid var(--ad-border); border-radius: 8px; background: #fff; color: var(--ad-text); text-decoration: none; font-size: .85rem; }
.mj-tab.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
.mj-pill { padding: 3px 10px; border-radius: 6px; font-size: .75rem; font-weight: 600; }
.mj-pill.open { background: #e7f8f1; color: #047857; }
.mj-pill.closed { background: #f1f5f9; color: #475569; }
.mj-pill.draft { background: #fef3c7; color: #92400e; }
.mj-page { min-width: 34px; height: 34px; border: 1px solid var(--ad-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--ad-text); text-decoration: none; font-size: .85rem; background: #fff; }
.mj-page.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Job management</h1>
            <p class="text-muted mb-0">All job postings across the platform.</p>
        </div>
        <a href="add_job.php" class="btn btn-primary"><i class="fas fa-plus me-2"></i>Add job</a>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?= $flash[0] ?>"><?= $e($flash[1]) ?></div><?php endif; ?>

    <div class="card p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($tabs as $key => $label): ?>
                    <a class="mj-tab <?= $status === $key ? 'active' : '' ?>" href="<?= $e($url(['status' => $key, 'p' => 1])) ?>"><?= $label ?> (<?= $counts[$key] ?>)</a>
                <?php endforeach; ?>
            </div>
            <form method="get" class="d-flex gap-2">
                <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= $e($status) ?>"><?php endif; ?>
                <input type="search" name="search" class="form-control" placeholder="Search title or company" value="<?= $e($search) ?>">
                <button class="btn btn-outline-primary" type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
                <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="<?= $e($url(['search' => ''])) ?>">Clear</a><?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 no-dt">
                <thead><tr><th>Job</th><th>Location</th><th>Salary (NPR)</th><th>Applicants</th><th>Status</th><th>Posted</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (!$jobs): ?>
                    <tr><td colspan="7" class="text-center text-muted py-5">No jobs match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($jobs as $j): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= $e($j->title) ?></div>
                            <small class="text-muted"><?= $e($j->posted_by) ?> &middot; <?= $e($j->category_name ?? 'Uncategorized') ?></small>
                        </td>
                        <td><?= $e($j->location ?: 'Not set') ?></td>
                        <td class="text-nowrap"><?= $e($salary($j)) ?></td>
                        <td><?= (int) $j->applicant_count ?></td>
                        <td>
                            <span class="mj-pill <?= $pill[$j->status] ?? 'closed' ?>"><?= $e($j->status) ?></span>
                            <?php if (!empty($j->deadline)): ?><div class="small text-muted">Due <?= date('M j, Y', strtotime($j->deadline)) ?></div><?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= date('M j, Y', strtotime($j->posted_at)) ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="view_job.php?id=<?= (int) $j->id ?>">View</a>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf" value="<?= $e($_SESSION['admin_jobs_csrf']) ?>">
                                <input type="hidden" name="job_id" value="<?= (int) $j->id ?>">
                                <?php if ($j->status === 'Open'): ?>
                                    <button class="btn btn-sm btn-outline-secondary" name="close_job" value="1" onclick="return confirm('Close this job?')">Close</button>
                                <?php elseif ($j->status === 'Closed'): ?>
                                    <button class="btn btn-sm btn-outline-success" name="reopen_job" value="1">Reopen</button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" name="delete_job" value="1" onclick="return confirm('Delete this job? This cannot be undone.')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
            <span class="small text-muted"><?= $total ? 'Showing ' . ($offset + 1) . '-' . ($offset + count($jobs)) . ' of ' . $total : 'No results' ?></span>
            <?php if ($pages > 1): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="mj-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= $e($url(['p' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>