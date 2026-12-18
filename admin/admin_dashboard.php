<?php
require_once __DIR__ . '/_guard.php';
// admin/admin_dashboard.php  -  platform overview (content only; layout comes from admin/layout/*)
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
$e  = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$one = function ($table, $col, $where = '', $params = []) use ($db) {
    $r = $db->select($table, $col . ' AS n', $where, $params);
    return $r ? (int) $r[0]->n : 0;
};

// ---------- headline numbers ----------
$byType = ['seeker' => 0, 'employer' => 0, 'admin' => 0];
foreach ($db->select('users', 'user_type, COUNT(*) AS n', '', [], 'GROUP BY user_type') ?: [] as $r) {
    $byType[$r->user_type] = (int) $r->n;
}
$totalUsers = array_sum($byType);

$activeJobs = $one('jobs', 'COUNT(*)', "status = 'Open' AND (deadline IS NULL OR deadline >= ?)", [date('Y-m-d')]);
$draftJobs  = $one('jobs', 'COUNT(*)', "status = 'Draft'");
$totalApps  = $one('applications', 'COUNT(*)');
$weekApps   = $one('applications', 'COUNT(*)', 'applied_at >= ?', [date('Y-m-d', strtotime('monday this week'))]);
$pendingApps = $one('applications', 'COUNT(*)', "status = 'Pending'");
$todayPred  = $one('prediction_log', 'COUNT(*)', 'DATE(predicted_at) = CURDATE()');
$lowPred    = $one('prediction_log', 'COUNT(*)', "match_level = 'Low'");

// ---------- applications per month (last 6 months) ----------
$months = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i month"));
    $months[$key] = ['label' => date('M', strtotime($key . '-01')), 'n' => 0];
}
$from = array_key_first($months) . '-01';
foreach ($db->select('applications', "DATE_FORMAT(applied_at, '%Y-%m') AS ym, COUNT(*) AS n", 'applied_at >= ?', [$from], 'GROUP BY ym') ?: [] as $r) {
    if (isset($months[$r->ym])) { $months[$r->ym]['n'] = (int) $r->n; }
}
$maxMonth = max(1, max(array_column($months, 'n')));

// ---------- classification summary ----------
$levels = ['High' => 0, 'Medium' => 0, 'Low' => 0];
foreach ($db->select('prediction_log', 'match_level, COUNT(*) AS n', '', [], 'GROUP BY match_level') ?: [] as $r) {
    if (isset($levels[$r->match_level])) { $levels[$r->match_level] = (int) $r->n; }
}
$totalPred = array_sum($levels);

// ---------- recent activity ----------
$activity = [];
foreach ($db->select('applications a JOIN users u ON u.id = a.user_id JOIN jobs j ON j.id = a.job_id',
        'u.username, j.title, a.applied_at AS at', '', [], 'ORDER BY a.applied_at DESC LIMIT 5') ?: [] as $r) {
    $activity[] = [$r->at, $e($r->username) . ' applied for ' . $e($r->title)];
}
foreach ($db->select('jobs', 'title, posted_by, posted_at AS at', "status <> 'Draft'", [], 'ORDER BY posted_at DESC LIMIT 5') ?: [] as $r) {
    $activity[] = [$r->at, $e($r->posted_by) . ' posted ' . $e($r->title)];
}
foreach ($db->select('users', 'username, user_type, created_at AS at', "user_type <> 'admin'", [], 'ORDER BY created_at DESC LIMIT 5') ?: [] as $r) {
    $activity[] = [$r->at, $e($r->username) . ' registered as ' . $e($r->user_type)];
}
usort($activity, fn($a, $b) => strcmp($b[0], $a[0]));
$activity = array_slice($activity, 0, 6);
?>

<style>
.ov-h1 { font-size: 1.7rem; font-weight: 700; margin: 0; }
.ov-card { background: #fff; border: 1px solid var(--ad-border); border-radius: 12px; padding: 20px; height: 100%; }
.ov-label { display: flex; justify-content: space-between; color: var(--ad-muted); font-size: .85rem; }
.ov-num { font-size: 2rem; font-weight: 700; margin: 6px 0 2px; }
.ov-note { font-size: .78rem; color: var(--ad-muted); }
.ov-chart { display: flex; align-items: flex-end; gap: 4%; height: 190px; margin-top: 18px; }
.ov-bar { flex: 1; display: flex; flex-direction: column; justify-content: flex-end; align-items: center; height: 100%; font-size: .75rem; color: var(--ad-muted); }
.ov-bar div { width: 100%; max-width: 56px; background: var(--primary-color); border-radius: 4px 4px 0 0; margin: 4px 0; min-height: 2px; }
.ov-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; text-decoration: none; color: var(--ad-text); font-size: .9rem; }
.ov-count { background: #fef3c7; color: #92400e; border-radius: 6px; padding: 2px 10px; font-size: .78rem; font-weight: 600; }
.ov-act { display: flex; justify-content: space-between; gap: 12px; padding: 7px 0; font-size: .86rem; }
.ov-act span:last-child { color: var(--ad-muted); white-space: nowrap; }
.ov-level { display: flex; justify-content: space-between; font-size: .85rem; padding: 4px 0; }
</style>

<div class="container-fluid p-4">
    <div class="mb-4">
        <h1 class="ov-h1">Platform overview</h1>
        <p class="text-muted mb-0">Platform health, applications and resume classification at a glance.</p>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3"><div class="ov-card">
            <div class="ov-label"><span>Registered users</span><i class="fas fa-users"></i></div>
            <div class="ov-num"><?= number_format($totalUsers) ?></div>
            <div class="ov-note"><?= $byType['seeker'] ?> seekers · <?= $byType['employer'] ?> employers · <?= $byType['admin'] ?> admins</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="ov-card">
            <div class="ov-label"><span>Active jobs</span><i class="fas fa-briefcase"></i></div>
            <div class="ov-num"><?= number_format($activeJobs) ?></div>
            <div class="ov-note"><?= $draftJobs ?> drafts not published</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="ov-card">
            <div class="ov-label"><span>Applications</span><i class="fas fa-file-lines"></i></div>
            <div class="ov-num"><?= number_format($totalApps) ?></div>
            <div class="ov-note"><?= $weekApps ?> submitted this week</div>
        </div></div>
        <div class="col-6 col-xl-3"><div class="ov-card">
            <div class="ov-label"><span>Resumes classified today</span><i class="fas fa-robot"></i></div>
            <div class="ov-num"><?= number_format($todayPred) ?></div>
            <div class="ov-note"><?= $totalPred ?> in total</div>
        </div></div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-xl-8"><div class="ov-card">
            <h2 class="h6 fw-bold mb-0">Recruitment activity</h2>
            <div class="ov-note">New applications by month</div>
            <div class="ov-chart">
                <?php foreach ($months as $m): ?>
                    <div class="ov-bar"><?= $m['n'] ?><div style="height: <?= round($m['n'] / $maxMonth * 100) ?>%"></div><?= $e($m['label']) ?></div>
                <?php endforeach; ?>
            </div>
        </div></div>

        <div class="col-xl-4"><div class="ov-card">
            <h2 class="h6 fw-bold mb-0">Needs attention</h2>
            <div class="ov-note mb-2">Items that wait for a person</div>
            <a class="ov-row" href="manage_applications.php?filter=pending"><span><i class="fas fa-clock me-2 text-muted"></i>Pending applications</span><span class="ov-count"><?= $pendingApps ?></span></a>
            <a class="ov-row" href="manage_jobs.php"><span><i class="fas fa-briefcase me-2 text-muted"></i>Draft jobs</span><span class="ov-count"><?= $draftJobs ?></span></a>
            <a class="ov-row" href="prediction_log.php"><span><i class="fas fa-robot me-2 text-muted"></i>Low-confidence resumes</span><span class="ov-count"><?= $lowPred ?></span></a>
            <a class="btn btn-outline-primary w-100 mt-2" href="manage_users.php">Open management</a>
        </div></div>
    </div>

    <div class="row g-3">
        <div class="col-xl-8"><div class="ov-card">
            <h2 class="h6 fw-bold mb-2">Recent activity</h2>
            <?php if (!$activity): ?><div class="text-muted small">Nothing yet.</div><?php endif; ?>
            <?php foreach ($activity as $a): ?>
                <div class="ov-act"><span><?= $a[0] ? $a[1] : '' ?></span><span><?= date('j M · H:i', strtotime($a[0])) ?></span></div>
            <?php endforeach; ?>
        </div></div>

        <div class="col-xl-4"><div class="ov-card">
            <h2 class="h6 fw-bold mb-2">Resume classification</h2>
            <?php foreach ($levels as $name => $n): ?>
                <div class="ov-level"><span><?= $name ?> confidence</span><strong><?= $n ?></strong></div>
            <?php endforeach; ?>
            <p class="ov-note mt-2 mb-2">Low confidence leaves the candidate free to pick a category manually.</p>
            <a class="small text-decoration-none" href="ml_stats.php">View usage statistics &rarr;</a>
        </div></div>
    </div>
</div>