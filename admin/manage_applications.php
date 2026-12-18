<?php
require_once __DIR__ . '/_guard.php';
// admin/manage_applications.php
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
if (empty($_SESSION['admin_apps_csrf'])) {
    $_SESSION['admin_apps_csrf'] = bin2hex(random_bytes(32));
}

$tabs = ['' => 'All', 'Pending' => 'Under review', 'Approved' => 'Approved', 'Interview Scheduled' => 'Interview',
         'Declined' => 'Declined', 'Withdrawn' => 'Withdrawn'];
$pillClass = ['Pending' => 'pending', 'Approved' => 'approved', 'Interview Scheduled' => 'interview', 'Declined' => 'declined', 'Withdrawn' => 'declined'];

$wanted = $_GET['status'] ?? (($_GET['filter'] ?? '') === 'pending' ? 'Pending' : '');   // "filter=pending" comes from the overview page
$status = array_key_exists($wanted, $tabs) ? $wanted : '';
$search = trim($_GET['search'] ?? '');
$perPage = 10;

$url = function (array $over = []) use ($status, $search) {
    $args = array_merge(['status' => $status, 'search' => $search, 'p' => 1], $over);
    $args = array_filter($args, fn($v) => $v !== '' && $v !== 1);
    return 'manage_applications.php' . ($args ? '?' . http_build_query($args) : '');
};

// ---------- delete (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_application'])) {
    $result = 'failed';
    if (!hash_equals($_SESSION['admin_apps_csrf'], $_POST['csrf'] ?? '')) {
        $result = 'token';
    } elseif ($db->delete('applications', 'id = ?', [(int) ($_POST['application_id'] ?? 0)])) {
        $result = 'deleted';
    }
    header('Location: ' . $url() . (strpos($url(), '?') === false ? '?' : '&') . 'result=' . $result);
    exit();
}

// ---------- counts (an empty status counts as Pending) ----------
$counts = array_fill_keys(array_keys($tabs), 0);
foreach ($db->select('applications', "COALESCE(NULLIF(status, ''), 'Pending') AS st, COUNT(*) AS n", '', [], 'GROUP BY st') ?: [] as $r) {
    if (isset($counts[$r->st])) { $counts[$r->st] = (int) $r->n; }
    $counts[''] += (int) $r->n;
}

// ---------- filtered list with pages ----------
$where = [];
$params = [];
if ($status === 'Pending')  { $where[] = "(a.status = 'Pending' OR a.status IS NULL OR a.status = '')"; }
elseif ($status !== '')     { $where[] = 'a.status = ?'; $params[] = $status; }
if ($search !== '') {
    $where[] = "(j.title LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR sp.full_name LIKE ?)";
    array_push($params, "%$search%", "%$search%", "%$search%", "%$search%");
}
$whereSql = implode(' AND ', $where);
$from = 'applications a LEFT JOIN jobs j ON a.job_id = j.id LEFT JOIN users u ON a.user_id = u.id LEFT JOIN seeker_profiles sp ON sp.user_id = u.id';

$total  = $db->count($from, $whereSql, $params);
$pages  = max(1, (int) ceil($total / $perPage));
$pageNo = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pageNo - 1) * $perPage;
$apps   = $db->select(
    $from,
    "a.*, j.title AS job_title, j.posted_by, u.email, COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant_name",
    $whereSql, $params,
    'ORDER BY a.applied_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
) ?: [];

$flash = [
    'deleted' => ['success', 'Application deleted.'],
    'missing' => ['warning', 'That application no longer exists.'],
    'token'   => ['danger', 'Your session expired. Please try again.'],
    'failed'  => ['danger', 'The application could not be deleted.'],
][$_GET['result'] ?? ''] ?? null;

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.ma-tab { display: inline-block; padding: 7px 14px; border: 1px solid var(--ad-border); border-radius: 8px; background: #fff; color: var(--ad-text); text-decoration: none; font-size: .85rem; }
.ma-tab.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
.ma-pill { padding: 3px 10px; border-radius: 6px; font-size: .75rem; font-weight: 600; white-space: nowrap; }
.ma-pill.pending { background: #fef3c7; color: #92400e; }
.ma-pill.approved { background: #e7f8f1; color: #047857; }
.ma-pill.interview { background: #e0f2fe; color: #0369a1; }
.ma-pill.declined { background: #fee2e2; color: #991b1b; }
.ma-page { min-width: 34px; height: 34px; border: 1px solid var(--ad-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--ad-text); text-decoration: none; font-size: .85rem; background: #fff; }
.ma-page.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
</style>

<div class="container-fluid p-4">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Application management</h1>
        <p class="text-muted mb-0">Monitor applications across the platform. Employers make the hiring decisions.</p>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?= $flash[0] ?>"><?= $e($flash[1]) ?></div><?php endif; ?>

    <div class="card p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($tabs as $key => $label): ?>
                    <a class="ma-tab <?= $status === $key ? 'active' : '' ?>" href="<?= $e($url(['status' => $key, 'p' => 1])) ?>"><?= $label ?> (<?= $counts[$key] ?>)</a>
                <?php endforeach; ?>
            </div>
            <form method="get" class="d-flex gap-2">
                <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= $e($status) ?>"><?php endif; ?>
                <input type="search" name="search" class="form-control" placeholder="Search applicant or job" value="<?= $e($search) ?>">
                <button class="btn btn-outline-primary" type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
                <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="<?= $e($url(['search' => ''])) ?>">Clear</a><?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 no-dt">
                <thead><tr><th>Applicant</th><th>Job</th><th>Documents</th><th>Status</th><th>Applied</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (!$apps): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No applications match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($apps as $a):
                    $st = $a->status ?: 'Pending';
                ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= $e($a->applicant_name ?? 'Unknown applicant') ?></div>
                            <small class="text-muted"><?= $e($a->email ?? '') ?></small>
                        </td>
                        <td>
                            <div><?= $e($a->job_title ?? 'Deleted job') ?></div>
                            <small class="text-muted"><?= $e($a->posted_by ?? '') ?></small>
                        </td>
                        <td class="small">
                            <div><?= !empty($a->cv_filename) ? '<i class="fas fa-check text-success me-1"></i>CV' : '<span class="text-muted">No CV</span>' ?></div>
                            <div><?= !empty($a->cover_letter) ? '<i class="fas fa-check text-success me-1"></i>Cover letter' : '<span class="text-muted">No cover letter</span>' ?></div>
                        </td>
                        <td><span class="ma-pill <?= $pillClass[$st] ?? 'pending' ?>"><?= $e($tabs[$st] ?? $st) ?></span></td>
                        <td class="text-nowrap"><?= date('M j, Y', strtotime($a->applied_at)) ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="view_application.php?id=<?= (int) $a->id ?>">View</a>
                            <form method="post" class="d-inline" onsubmit="return confirm('Delete this application? This cannot be undone.')">
                                <input type="hidden" name="csrf" value="<?= $e($_SESSION['admin_apps_csrf']) ?>">
                                <input type="hidden" name="application_id" value="<?= (int) $a->id ?>">
                                <button class="btn btn-sm btn-outline-danger" name="delete_application" value="1">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
            <span class="small text-muted"><?= $total ? 'Showing ' . ($offset + 1) . '-' . ($offset + count($apps)) . ' of ' . $total : 'No results' ?></span>
            <?php if ($pages > 1): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="ma-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= $e($url(['p' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>