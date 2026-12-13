<?php
// frontend/my_applications.php  -  every application and its status in one place
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Seekers only
if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'seeker') {
    header('Location: main.php?page=login');
    exit();
}

$db     = Database::instantiate();
$userId = (int) ($_SESSION['user_id'] ?? $_SESSION['user']['id']);

if (empty($_SESSION['apps_csrf'])) {
    $_SESSION['apps_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['apps_csrf'];

// ---------- withdraw (POST + CSRF, own Pending applications only) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'withdraw') {
    $flash = ['type' => 'danger', 'text' => 'Your session expired. Please try again.'];
    if (hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $appId = (int) ($_POST['application_id'] ?? 0);
        $app   = $db->select('applications', 'id, status', 'id = ? AND user_id = ?', [$appId, $userId]);
        if (!$app) {
            $flash = ['type' => 'danger', 'text' => 'Application not found.'];
        } elseif ($app[0]->status !== 'Pending') {
            $flash = ['type' => 'warning', 'text' => 'Only applications that are still under review can be withdrawn.'];
        } else {
            $db->update('applications', ['status' => 'Withdrawn'], 'id = ? AND user_id = ?', [$appId, $userId]);
            $flash = ['type' => 'success', 'text' => 'Application withdrawn.'];
        }
    }
    $_SESSION['apps_flash'] = $flash;
    header('Location: main.php?page=my_applications');
    exit();
}
$flash = $_SESSION['apps_flash'] ?? null;
unset($_SESSION['apps_flash']);

// ---------- filters ----------
$tabs = [
    'all'      => ['All applications', null],
    'progress' => ['In progress', ['Pending', 'Approved', 'Interview Scheduled']],
    'archived' => ['Archived', ['Declined', 'Withdrawn']],
];
$statusMap = [
    'Pending'             => ['Under review', 'pending'],
    'Approved'            => ['Approved', 'approved'],
    'Interview Scheduled' => ['Interview', 'interview'],
    'Declined'            => ['Declined', 'declined'],
    'Withdrawn'           => ['Withdrawn', 'declined'],
];

$tab    = array_key_exists($_GET['tab'] ?? '', $tabs) ? $_GET['tab'] : 'all';
$fStat  = array_key_exists($_GET['status'] ?? '', $statusMap) ? $_GET['status'] : '';
$q      = trim($_GET['q'] ?? '');
$perPage = 8;
$pageNo  = max(1, (int) ($_GET['p'] ?? 1));

// tab counts
$byStatus = [];
$rows = $db->select('applications', 'status, COUNT(*) AS n', 'user_id = ?', [$userId], 'GROUP BY status');
if (is_array($rows)) {
    foreach ($rows as $r) {
        $byStatus[$r->status] = (int) $r->n;
    }
}
$tabCount = [];
foreach ($tabs as $key => $def) {
    $tabCount[$key] = 0;
    foreach ($byStatus as $st => $n) {
        if ($def[1] === null || in_array($st, $def[1], true)) {
            $tabCount[$key] += $n;
        }
    }
}

// where clause
$where  = 'a.user_id = ?';
$params = [$userId];
if ($tabs[$tab][1] !== null) {
    $where .= ' AND a.status IN (' . implode(',', array_fill(0, count($tabs[$tab][1]), '?')) . ')';
    $params = array_merge($params, $tabs[$tab][1]);
}
if ($fStat !== '') {
    $where .= ' AND a.status = ?';
    $params[] = $fStat;
}
if ($q !== '') {
    $where .= ' AND (j.title LIKE ? OR COALESCE(c.company_name, j.posted_by) LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}

$from = 'applications a
         JOIN jobs j ON j.id = a.job_id
         LEFT JOIN companies c ON c.user_id = j.employer_id';

$cnt   = $db->select($from, 'COUNT(*) AS n', $where, $params);
$total = $cnt ? (int) $cnt[0]->n : 0;
$pages = max(1, (int) ceil($total / $perPage));
$pageNo = min($pageNo, $pages);
$offset = ($pageNo - 1) * $perPage;

$apps = $db->select(
    $from,
    "a.id, a.status, a.applied_at, a.cover_letter, j.id AS job_id, j.title,
     COALESCE(c.company_name, j.posted_by) AS company_name,
     (SELECT CONCAT(i.interview_date, ' ', i.interview_time, '||', i.interview_type, '||', i.location)
        FROM interviews i
       WHERE i.application_id = a.id AND i.status = 'Scheduled'
       ORDER BY i.interview_date DESC, i.interview_time DESC LIMIT 1) AS next_interview",
    $where, $params,
    'ORDER BY a.applied_at DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset
);
$apps = is_array($apps) ? $apps : [];

function apps_next_step($a)
{
    switch ($a->status) {
        case 'Pending':
            return 'Your application is being reviewed';
        case 'Approved':
            return 'Watch for interview details from the employer';
        case 'Interview Scheduled':
            if (!empty($a->next_interview)) {
                $parts = explode('||', $a->next_interview, 3);
                $when  = date('M j', strtotime($parts[0])) . ' · ' . date('g:i A', strtotime($parts[0]));
                return $when . (!empty($parts[1]) ? ' · ' . $parts[1] : '') . (!empty($parts[2]) ? ' · ' . $parts[2] : '');
            }
            return 'Interview scheduled. Check your notifications';
        case 'Declined':
            return 'The employer did not move forward';
        case 'Withdrawn':
            return 'You withdrew this application';
    }
    return '';
}

function apps_url($over = [])
{
    global $tab, $fStat, $q, $pageNo;
    $args = array_merge(['page' => 'my_applications', 'tab' => $tab, 'status' => $fStat, 'q' => $q, 'p' => $pageNo], $over);
    if ($args['tab'] === 'all') { unset($args['tab']); }
    foreach (['status', 'q'] as $k) { if ($args[$k] === '') { unset($args[$k]); } }
    if ((int) $args['p'] <= 1) { unset($args['p']); }
    return 'main.php?' . http_build_query($args);
}
?>

<style>
.ap-tabs { display: flex; gap: 22px; border-bottom: 1px solid var(--sk-border); margin-bottom: 18px; flex-wrap: wrap; }
.ap-tab { padding: 10px 2px; color: var(--sk-muted); text-decoration: none; font-size: .9rem; font-weight: 500; border-bottom: 2px solid transparent; margin-bottom: -1px; }
.ap-tab.active { color: var(--sk-primary); border-bottom-color: var(--sk-primary); }
.ap-table { width: 100%; border: 1px solid var(--sk-border); border-radius: 12px; border-collapse: separate; border-spacing: 0; overflow: hidden; }
.ap-table th { background: #f8f9fb; font-size: .76rem; color: var(--sk-muted); font-weight: 600; padding: 12px 16px; border-bottom: 1px solid var(--sk-border); white-space: nowrap; }
.ap-table td { padding: 14px 16px; border-bottom: 1px solid var(--sk-border); font-size: .86rem; vertical-align: middle; }
.ap-table tr:last-child td { border-bottom: 0; }
.ap-role { font-weight: 600; color: var(--sk-text); text-decoration: none; }
.ap-role:hover { color: var(--sk-primary); }
.ap-act { background: none; border: 0; padding: 0; color: var(--sk-primary); font-size: .82rem; font-weight: 500; text-decoration: none; }
.ap-act.danger { color: #c0392b; }
.ap-act:hover { text-decoration: underline; }
.ap-page { min-width: 34px; height: 34px; border: 1px solid var(--sk-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--sk-text); text-decoration: none; font-size: .85rem; background: #fff; }
.ap-page.active { background: var(--sk-primary); border-color: var(--sk-primary); color: #fff; }
.ap-page.disabled { opacity: .45; pointer-events: none; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1">My applications</h1>
        <p class="sk-sub">Every application, every update, in one place.</p>
    </div>
    <a href="main.php?page=jobs" class="sk-btn-outline" style="display:inline-block"><i class="bi bi-search me-1"></i> Find more jobs</a>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show">
        <?= htmlspecialchars($flash['text']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="sk-card">
    <div class="ap-tabs">
        <?php foreach ($tabs as $key => $def): ?>
            <a class="ap-tab <?= $tab === $key ? 'active' : '' ?>" href="<?= htmlspecialchars(apps_url(['tab' => $key, 'p' => 1])) ?>">
                <?= htmlspecialchars($def[0]) ?> (<?= $tabCount[$key] ?>)
            </a>
        <?php endforeach; ?>
    </div>

    <form method="get" action="main.php" class="row g-2 mb-3">
        <input type="hidden" name="page" value="my_applications">
        <?php if ($tab !== 'all'): ?><input type="hidden" name="tab" value="<?= htmlspecialchars($tab) ?>"><?php endif; ?>
        <div class="col-md-8">
            <input type="text" class="form-control" name="q" placeholder="Search role or employer" value="<?= htmlspecialchars($q) ?>">
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($statusMap as $st => $label): ?>
                    <option value="<?= htmlspecialchars($st) ?>" <?= $fStat === $st ? 'selected' : '' ?>><?= htmlspecialchars($label[0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1 d-grid"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button></div>
    </form>

    <?php if (!$apps): ?>
        <div class="text-center text-muted py-5">
            <?= $tabCount['all'] === 0 ? 'You have not applied to any jobs yet.' : 'No applications match these filters.' ?>
            <div class="mt-3"><a class="sk-btn" href="main.php?page=jobs">Browse jobs</a></div>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="ap-table">
                <thead>
                    <tr><th>Role / company</th><th>Applied on</th><th>Status</th><th>Next step</th><th>Action</th></tr>
                </thead>
                <tbody>
                <?php foreach ($apps as $a): ?>
                    <?php $st = $statusMap[$a->status] ?? [$a->status, 'pending']; ?>
                    <tr>
                        <td>
                            <a class="ap-role" href="main.php?page=job_details&id=<?= (int) $a->job_id ?>"><?= htmlspecialchars($a->title) ?></a>
                            <div class="small text-muted"><?= htmlspecialchars($a->company_name ?: '') ?></div>
                        </td>
                        <td class="text-nowrap"><?= date('M j, Y', strtotime($a->applied_at)) ?></td>
                        <td><span class="sk-status <?= $st[1] ?>"><?= htmlspecialchars($st[0]) ?></span></td>
                        <td class="text-muted"><?= htmlspecialchars(apps_next_step($a)) ?></td>
                        <td class="text-nowrap">
                            <a class="ap-act" href="main.php?page=job_details&id=<?= (int) $a->job_id ?>">View</a>
                            <?php if (!empty($a->cover_letter)): ?>
                                <button type="button" class="ap-act ms-2 js-cover"
                                        data-title="<?= htmlspecialchars($a->title) ?>"
                                        data-letter="<?= htmlspecialchars($a->cover_letter) ?>">Cover letter</button>
                            <?php endif; ?>
                            <?php if ($a->status === 'Pending'): ?>
                                <form method="post" class="d-inline ms-2" onsubmit="return confirm('Withdraw this application?')">
                                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                    <input type="hidden" name="action" value="withdraw">
                                    <input type="hidden" name="application_id" value="<?= (int) $a->id ?>">
                                    <button type="submit" class="ap-act danger">Withdraw</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <div class="small text-muted">
                Showing <?= $offset + 1 ?>-<?= $offset + count($apps) ?> of <?= $total ?> application<?= $total === 1 ? '' : 's' ?>
            </div>
            <?php if ($pages > 1): ?>
                <div class="d-flex gap-1">
                    <a class="ap-page <?= $pageNo <= 1 ? 'disabled' : '' ?>" href="<?= htmlspecialchars(apps_url(['p' => $pageNo - 1])) ?>">&lsaquo;</a>
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="ap-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= htmlspecialchars(apps_url(['p' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <a class="ap-page <?= $pageNo >= $pages ? 'disabled' : '' ?>" href="<?= htmlspecialchars(apps_url(['p' => $pageNo + 1])) ?>">&rsaquo;</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <p class="small text-muted mt-3 mb-0">Statuses are updated by employers. Category suggestions never automatically accept or reject an application.</p>
</div>

<!-- Cover letter modal -->
<div class="modal fade" id="coverModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="coverModalTitle">Cover letter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="coverModalBody" style="white-space: pre-wrap;"></div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modal = new bootstrap.Modal(document.getElementById('coverModal'));
    document.querySelectorAll('.js-cover').forEach(function (b) {
        b.addEventListener('click', function () {
            document.getElementById('coverModalTitle').textContent = 'Cover letter for ' + b.dataset.title;
            document.getElementById('coverModalBody').textContent = b.dataset.letter;   // textContent: no HTML injection
            modal.show();
        });
    });
});
</script>