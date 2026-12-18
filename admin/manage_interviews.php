<?php
require_once __DIR__ . '/_guard.php';
// admin/manage_interviews.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}
require('../configs/configs.php');
require_once('../autoload.php');
if (is_file('../helpers/notification_helper.php')) { require_once('../helpers/notification_helper.php'); }

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

$db = Database::instantiate();
if (empty($_SESSION['admin_iv_csrf'])) {
    $_SESSION['admin_iv_csrf'] = bin2hex(random_bytes(32));
}

$tabs    = ['' => 'All', 'Scheduled' => 'Scheduled', 'Completed' => 'Completed', 'Cancelled' => 'Cancelled'];
$status  = array_key_exists($_GET['status'] ?? '', $tabs) ? ($_GET['status'] ?? '') : '';
$search  = trim($_GET['search'] ?? '');
$perPage = 10;

$url = function (array $over = []) use ($status, $search) {
    $args = array_merge(['status' => $status, 'search' => $search, 'p' => 1], $over);
    $args = array_filter($args, fn($v) => $v !== '' && $v !== 1);
    return 'manage_interviews.php' . ($args ? '?' . http_build_query($args) : '');
};

// ---------- actions (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id     = (int) ($_POST['interview_id'] ?? 0);
    $result = 'failed';
    $row    = $db->select(
        'interviews i JOIN applications a ON a.id = i.application_id JOIN jobs j ON j.id = a.job_id',
        'i.id, i.status, a.id AS application_id, a.user_id, j.title',
        'i.id = ?', [$id]
    );
    $row = $row ? $row[0] : null;

    if (!hash_equals($_SESSION['admin_iv_csrf'], $_POST['csrf'] ?? '')) {
        $result = 'token';
    } elseif (!$row) {
        $result = 'missing';
    } elseif (isset($_POST['delete_interview'])) {
        $result = $db->delete('interviews', 'id = ?', [$id]) ? 'deleted' : 'failed';
    } elseif (isset($_POST['complete_interview']) && $row->status === 'Scheduled') {
        $result = $db->update('interviews', ['status' => 'Completed'], 'id = ?', [$id]) ? 'completed' : 'failed';
    } elseif (isset($_POST['cancel_interview']) && $row->status === 'Scheduled') {
        if ($db->update('interviews', ['status' => 'Cancelled'], 'id = ?', [$id])) {
            $title = 'Interview Cancelled';
            $text  = "Your interview for '" . strip_tags($row->title) . "' has been cancelled.";
            if (function_exists('sendNotification')) {
                sendNotification($row->user_id, $title, $text, $row->application_id, 'interview_cancelled');
            } else {
                $db->insert('notifications', ['user_id' => $row->user_id, 'title' => $title, 'message' => $text,
                                              'related_id' => $row->application_id, 'type' => 'interview_cancelled']);
            }
            $result = 'cancelled';
        }
    }
    header('Location: ' . $url() . (strpos($url(), '?') === false ? '?' : '&') . 'result=' . $result);
    exit();
}

// ---------- counts ----------
$counts = array_fill_keys(array_keys($tabs), 0);
foreach ($db->select('interviews', "COALESCE(NULLIF(status, ''), 'Scheduled') AS st, COUNT(*) AS n", '', [], 'GROUP BY st') ?: [] as $r) {
    if (isset($counts[$r->st])) { $counts[$r->st] = (int) $r->n; }
    $counts[''] += (int) $r->n;
}

// ---------- filtered list with pages ----------
$where = [];
$params = [];
if ($status === 'Scheduled') { $where[] = "(i.status = 'Scheduled' OR i.status IS NULL OR i.status = '')"; }
elseif ($status !== '')      { $where[] = 'i.status = ?'; $params[] = $status; }
if ($search !== '') {
    $where[] = '(j.title LIKE ? OR u.username LIKE ? OR sp.full_name LIKE ?)';
    array_push($params, "%$search%", "%$search%", "%$search%");
}
$whereSql = implode(' AND ', $where);
$from = 'interviews i LEFT JOIN applications a ON i.application_id = a.id LEFT JOIN jobs j ON a.job_id = j.id
         LEFT JOIN users u ON a.user_id = u.id LEFT JOIN seeker_profiles sp ON sp.user_id = u.id';

$total  = $db->count($from, $whereSql, $params);
$pages  = max(1, (int) ceil($total / $perPage));
$pageNo = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pageNo - 1) * $perPage;
$rows   = $db->select(
    $from,
    "i.*, j.title AS job_title, j.posted_by, COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant_name",
    $whereSql, $params,
    'ORDER BY i.interview_date DESC, i.interview_time DESC LIMIT ' . $perPage . ' OFFSET ' . $offset
) ?: [];

$now = new DateTime('now', new DateTimeZone('Asia/Kathmandu'));
$flash = [
    'deleted'   => ['success', 'Interview deleted.'],
    'completed' => ['success', 'Interview marked as completed.'],
    'cancelled' => ['success', 'Interview cancelled and the candidate was notified.'],
    'missing'   => ['warning', 'That interview no longer exists.'],
    'token'     => ['danger', 'Your session expired. Please try again.'],
    'failed'    => ['danger', 'The action could not be completed.'],
][$_GET['result'] ?? ''] ?? null;

$pill = ['Scheduled' => 'scheduled', 'Completed' => 'completed', 'Cancelled' => 'cancelled'];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.mi-tab { display: inline-block; padding: 7px 14px; border: 1px solid var(--ad-border); border-radius: 8px; background: #fff; color: var(--ad-text); text-decoration: none; font-size: .85rem; }
.mi-tab.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
.mi-pill { padding: 3px 10px; border-radius: 6px; font-size: .75rem; font-weight: 600; white-space: nowrap; }
.mi-pill.scheduled { background: #e0f2fe; color: #0369a1; }
.mi-pill.completed { background: #e7f8f1; color: #047857; }
.mi-pill.cancelled { background: #fee2e2; color: #991b1b; }
.mi-page { min-width: 34px; height: 34px; border: 1px solid var(--ad-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--ad-text); text-decoration: none; font-size: .85rem; background: #fff; }
.mi-page.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
</style>

<div class="container-fluid p-4">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Interview management</h1>
        <p class="text-muted mb-0">Interviews scheduled by employers across the platform.</p>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?= $flash[0] ?>"><?= $e($flash[1]) ?></div><?php endif; ?>

    <div class="card p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($tabs as $key => $label): ?>
                    <a class="mi-tab <?= $status === $key ? 'active' : '' ?>" href="<?= $e($url(['status' => $key, 'p' => 1])) ?>"><?= $label ?> (<?= $counts[$key] ?>)</a>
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
                <thead><tr><th>Applicant</th><th>Job</th><th>When</th><th>Type and location</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No interviews match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r):
                    $st = $r->status ?: 'Scheduled';
                    $at = DateTime::createFromFormat('Y-m-d H:i:s', $r->interview_date . ' ' . $r->interview_time, $now->getTimezone())
                       ?: DateTime::createFromFormat('Y-m-d H:i', $r->interview_date . ' ' . $r->interview_time, $now->getTimezone());
                    $overdue = $st === 'Scheduled' && $at && $at < $now;
                ?>
                    <tr>
                        <td class="fw-semibold"><?= $e($r->applicant_name ?? 'Unknown applicant') ?></td>
                        <td>
                            <div><?= $e($r->job_title ?? 'Deleted job') ?></div>
                            <small class="text-muted"><?= $e($r->posted_by ?? '') ?></small>
                        </td>
                        <td class="text-nowrap">
                            <div><?= date('M j, Y', strtotime($r->interview_date)) ?></div>
                            <small class="text-muted"><?= date('g:i A', strtotime($r->interview_time)) ?></small>
                        </td>
                        <td>
                            <div><?= $e($r->interview_type) ?></div>
                            <small class="text-muted"><?= $e($r->location) ?></small>
                        </td>
                        <td>
                            <span class="mi-pill <?= $pill[$st] ?? 'scheduled' ?>"><?= $e($st) ?></span>
                            <?php if ($overdue): ?><div class="small text-danger">Time has passed</div><?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="view_interview.php?id=<?= (int) $r->id ?>">View</a>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf" value="<?= $e($_SESSION['admin_iv_csrf']) ?>">
                                <input type="hidden" name="interview_id" value="<?= (int) $r->id ?>">
                                <?php if ($st === 'Scheduled'): ?>
                                    <button class="btn btn-sm btn-outline-success" name="complete_interview" value="1">Complete</button>
                                    <button class="btn btn-sm btn-outline-secondary" name="cancel_interview" value="1" onclick="return confirm('Cancel this interview? The candidate will be notified.')">Cancel</button>
                                <?php endif; ?>
                                <button class="btn btn-sm btn-outline-danger" name="delete_interview" value="1" onclick="return confirm('Delete this interview record? This cannot be undone.')">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
            <span class="small text-muted"><?= $total ? 'Showing ' . ($offset + 1) . '-' . ($offset + count($rows)) . ' of ' . $total : 'No results' ?></span>
            <?php if ($pages > 1): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="mi-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= $e($url(['p' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>