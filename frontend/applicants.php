<?php
// frontend/applicants.php  -  all applicants across the employer's jobs
// URL: main.php?page=applicants   (per-job review and decisions stay in view-applicants)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/job_match.php';
require_once $root . 'helpers/resume_categories.php';

// Employers only
if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db         = Database::instantiate();
$employerId = (int) $_SESSION['user']['id'];

$statusMap = [
    'Pending'             => ['Under review', 'pending'],
    'Approved'            => ['Approved', 'approved'],
    'Interview Scheduled' => ['Interview', 'interview'],
    'Declined'            => ['Declined', 'declined'],
    'Withdrawn'           => ['Withdrawn', 'declined'],
];

// ---------- filters ----------
$fStatus = array_key_exists($_GET['status'] ?? '', $statusMap) ? $_GET['status'] : '';
$fJob    = (int) ($_GET['job'] ?? 0);
$q       = trim($_GET['q'] ?? '');
$perPage = 10;
$pageNo  = max(1, (int) ($_GET['p'] ?? 1));

$myJobs = $db->select('jobs', 'id, title', 'employer_id = ?', [$employerId], 'ORDER BY posted_at DESC');
$myJobs = is_array($myJobs) ? $myJobs : [];
$validJob = false;
foreach ($myJobs as $mj) { if ((int) $mj->id === $fJob) { $validJob = true; } }
if (!$validJob) { $fJob = 0; }

$from = 'applications a
         JOIN jobs j ON j.id = a.job_id
         JOIN users u ON u.id = a.user_id
         LEFT JOIN seeker_profiles sp ON sp.user_id = u.id';
$where  = 'j.employer_id = ?';
$params = [$employerId];
if ($fStatus !== '') { $where .= ' AND a.status = ?'; $params[] = $fStatus; }
if ($fJob)           { $where .= ' AND j.id = ?';     $params[] = $fJob; }
if ($q !== '') {
    $where .= " AND (u.username LIKE ? OR u.email LIKE ? OR sp.full_name LIKE ?)";
    $like = '%' . $q . '%';
    array_push($params, $like, $like, $like);
}

$cnt    = $db->select($from, 'COUNT(*) AS n', $where, $params);
$total  = $cnt ? (int) $cnt[0]->n : 0;
$pages  = max(1, (int) ceil($total / $perPage));
$pageNo = min($pageNo, $pages);
$offset = ($pageNo - 1) * $perPage;

$rows = $db->select(
    $from,
    "a.id, a.status, a.applied_at, a.predicted_category, a.match_level, a.job_match,
     j.id AS job_id, j.title, u.email,
     COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant",
    $where, $params,
    'ORDER BY a.applied_at DESC LIMIT ' . (int) $perPage . ' OFFSET ' . (int) $offset
);
$rows = is_array($rows) ? $rows : [];

function apl_url($over = [])
{
    global $fStatus, $fJob, $q, $pageNo;
    $args = array_merge(['page' => 'applicants', 'status' => $fStatus, 'job' => $fJob, 'q' => $q, 'p' => $pageNo], $over);
    foreach (['status', 'q'] as $k) { if ($args[$k] === '') { unset($args[$k]); } }
    if (!$args['job']) { unset($args['job']); }
    if ((int) $args['p'] <= 1) { unset($args['p']); }
    return 'main.php?' . http_build_query($args);
}
?>

<style>
.ap-table { width: 100%; border: 1px solid var(--sk-border); border-radius: 12px; border-collapse: separate; border-spacing: 0; overflow: hidden; }
.ap-table th { background: #f8f9fb; font-size: .76rem; color: var(--sk-muted); font-weight: 600; padding: 12px 16px; border-bottom: 1px solid var(--sk-border); white-space: nowrap; }
.ap-table td { padding: 14px 16px; border-bottom: 1px solid var(--sk-border); font-size: .86rem; vertical-align: middle; }
.ap-table tr:last-child td { border-bottom: 0; }
.ap-page { min-width: 34px; height: 34px; border: 1px solid var(--sk-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--sk-text); text-decoration: none; font-size: .85rem; background: #fff; }
.ap-page.active { background: var(--sk-primary); border-color: var(--sk-primary); color: #fff; }
.ap-page.disabled { opacity: .45; pointer-events: none; }
</style>

<div class="mb-4">
    <h1 class="sk-h1">Applicants</h1>
    <p class="sk-sub">Everyone who applied to your jobs. Open a job's applicant list to approve, decline or schedule interviews.</p>
</div>

<div class="sk-card">
    <form method="get" action="main.php" class="row g-2 mb-3">
        <input type="hidden" name="page" value="applicants">
        <div class="col-md-4">
            <input type="text" class="form-control" name="q" placeholder="Search name or email" value="<?= htmlspecialchars($q) ?>">
        </div>
        <div class="col-md-4">
            <select name="job" class="form-select" onchange="this.form.submit()">
                <option value="0">All jobs</option>
                <?php foreach ($myJobs as $mj): ?>
                    <option value="<?= (int) $mj->id ?>" <?= $fJob === (int) $mj->id ? 'selected' : '' ?>><?= htmlspecialchars($mj->title) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <select name="status" class="form-select" onchange="this.form.submit()">
                <option value="">All statuses</option>
                <?php foreach ($statusMap as $st => $label): ?>
                    <option value="<?= htmlspecialchars($st) ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= htmlspecialchars($label[0]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-1 d-grid"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search"></i></button></div>
    </form>

    <?php if (!$rows): ?>
        <div class="text-center text-muted py-5">No applicants match these filters.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="ap-table">
                <thead><tr><th>Applicant</th><th>Job</th><th>Applied on</th><th>Status</th><th>Resume category</th><th>Action</th></tr></thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                    <?php $st = $statusMap[$r->status] ?? [$r->status, 'pending']; ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= htmlspecialchars($r->applicant) ?></div>
                            <div class="small text-muted"><?= htmlspecialchars($r->email) ?></div>
                        </td>
                        <td><?= htmlspecialchars($r->title) ?></td>
                        <td class="text-nowrap"><?= date('M j, Y', strtotime($r->applied_at)) ?></td>
                        <td><span class="sk-status <?= $st[1] ?>"><?= htmlspecialchars($st[0]) ?></span></td>
                        <td>
                            <?php if (!empty($r->predicted_category)): ?>
                                <div class="small fw-semibold"><?= htmlspecialchars(pretty_category($r->predicted_category)) ?></div>
                                <?= job_match_badge($r->job_match) ?>
                            <?php else: ?>
                                <span class="text-muted small">Not available</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="sk-link-sm" href="main.php?page=view-applicants&job_id=<?= (int) $r->job_id ?>">Review <i class="bi bi-arrow-right"></i></a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
            <div class="small text-muted">Showing <?= $offset + 1 ?>-<?= $offset + count($rows) ?> of <?= $total ?></div>
            <?php if ($pages > 1): ?>
                <div class="d-flex gap-1">
                    <a class="ap-page <?= $pageNo <= 1 ? 'disabled' : '' ?>" href="<?= htmlspecialchars(apl_url(['p' => $pageNo - 1])) ?>">&lsaquo;</a>
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="ap-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= htmlspecialchars(apl_url(['p' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                    <a class="ap-page <?= $pageNo >= $pages ? 'disabled' : '' ?>" href="<?= htmlspecialchars(apl_url(['p' => $pageNo + 1])) ?>">&rsaquo;</a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>