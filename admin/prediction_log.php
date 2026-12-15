<?php
require_once __DIR__ . '/_guard.php';
// admin/prediction_log.php  -  every resume classification, with filters and CSV export
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}
require('../configs/configs.php');
require_once('../autoload.php');
require_once ROOT . 'helpers/resume_categories.php';
require_once ROOT . 'helpers/job_match.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

$db = Database::instantiate();

// ---------- filters (whitelisted) ----------
$levels        = ['High', 'Medium', 'Low'];
$statuses      = ['Pending', 'Confirmed', 'Overridden'];
$matches       = ['Match', 'Different', 'Not comparable'];
$allCategories = resume_categories();

$fLevel    = in_array($_GET['level'] ?? '', $levels, true)           ? $_GET['level']     : '';
$fStatus   = in_array($_GET['status'] ?? '', $statuses, true)        ? $_GET['status']    : '';
$fMatch    = in_array($_GET['job_match'] ?? '', $matches, true)      ? $_GET['job_match'] : '';
$fCategory = in_array($_GET['category'] ?? '', $allCategories, true) ? $_GET['category']  : '';

$conds = [];
$params = [];
if ($fLevel !== '')    { $conds[] = 'p.match_level = ?';         $params[] = $fLevel; }
if ($fStatus !== '')   { $conds[] = 'p.confirmation_status = ?'; $params[] = $fStatus; }
if ($fMatch !== '')    { $conds[] = 'p.job_match = ?';           $params[] = $fMatch; }
if ($fCategory !== '') { $conds[] = 'p.predicted_category = ?';  $params[] = $fCategory; }
$whereSql = implode(' AND ', $conds);

$joins = "prediction_log p
     LEFT JOIN applications a ON a.id = p.application_id
     LEFT JOIN jobs j         ON j.id = a.job_id
     LEFT JOIN users u        ON u.id = p.user_id
     LEFT JOIN users r        ON r.id = p.confirmed_by";
$cols = 'p.*, j.title AS job_title, u.username AS applicant, r.username AS reviewer';

$isExport = ($_GET['export'] ?? '') === 'csv';
$perPage  = 15;
$total    = $db->count('prediction_log p', $whereSql, $params);
$pages    = max(1, (int) ceil($total / $perPage));
$pageNo   = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset   = ($pageNo - 1) * $perPage;

$rows = $db->select($joins, $cols, $whereSql, $params,
    $isExport ? 'ORDER BY p.id DESC LIMIT 5000' : 'ORDER BY p.id DESC LIMIT ' . $perPage . ' OFFSET ' . $offset);
$rows = is_array($rows) ? $rows : [];

// ---------- CSV export (same filters) ----------
if ($isExport) {
    $safe = function ($v) {
        $v = (string) $v;
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;   // stops spreadsheet formula injection
    };
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="prediction_log_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Application ID', 'Applicant', 'Job', 'Predicted category', 'Confidence %', 'Match level', 'Job match',
                   'Review status', 'Final category', 'Reviewed by', 'Reviewed at', 'Model', 'Inference ms', 'Predicted at'], ',', '"', '\\');
    foreach ($rows as $r) {
        fputcsv($out, [$r->id, $r->application_id, $safe($r->applicant), $safe($r->job_title), $r->predicted_category,
                       $r->confidence_score, $r->match_level, $r->job_match, $r->confirmation_status, $r->confirmed_category,
                       $safe($r->reviewer), $r->confirmed_at, $r->model_name, $r->inference_ms, $r->predicted_at], ',', '"', '\\');
    }
    fclose($out);
    exit();
}

// ---------- summary over the whole log ----------
$sum = ['total' => 0, 'High' => 0, 'Medium' => 0, 'Low' => 0, 'reviewed' => 0, 'changed' => 0];
foreach ($db->select('prediction_log', 'match_level, confirmation_status, COUNT(*) AS n', '', [], 'GROUP BY match_level, confirmation_status') ?: [] as $r) {
    $sum['total'] += (int) $r->n;
    if (isset($sum[$r->match_level])) { $sum[$r->match_level] += (int) $r->n; }
    if ($r->confirmation_status !== 'Pending') { $sum['reviewed'] += (int) $r->n; }
    if ($r->confirmation_status === 'Overridden') { $sum['changed'] += (int) $r->n; }
}
$changedPct = $sum['reviewed'] ? round($sum['changed'] / $sum['reviewed'] * 100) : 0;

function admin_fmt_top($json)
{
    $out = [];
    foreach (array_slice(json_decode($json ?? '[]', true) ?: [], 0, 3) as $t) {
        if (is_array($t) && isset($t['category'], $t['confidence'])) {
            $out[] = pretty_category($t['category']) . ' ' . round($t['confidence'] * 100) . '%';
        }
    }
    return implode(', ', $out);
}

$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$keep = array_filter(['category' => $fCategory, 'level' => $fLevel, 'status' => $fStatus, 'job_match' => $fMatch]);
$pageUrl = fn($p) => $e('prediction_log.php?' . http_build_query($keep + ($p > 1 ? ['p' => $p] : [])));
$exportUrl = $e('prediction_log.php?' . http_build_query(['export' => 'csv'] + $keep));
$statusText = ['Pending' => 'Not reviewed yet', 'Confirmed' => 'Employer agreed', 'Overridden' => 'Employer changed it'];

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.pl-card { background: #fff; border: 1px solid var(--ad-border); border-radius: 12px; padding: 18px; height: 100%; }
.pl-num { font-size: 1.7rem; font-weight: 700; }
.pl-note { font-size: .78rem; color: var(--ad-muted); }
.pl-pill { padding: 3px 10px; border-radius: 6px; font-size: .75rem; font-weight: 600; white-space: nowrap; }
.pl-pill.High, .pl-pill.Confirmed { background: #e7f8f1; color: #047857; }
.pl-pill.Medium, .pl-pill.Overridden { background: #fef3c7; color: #92400e; }
.pl-pill.Low, .pl-pill.Pending { background: #f1f5f9; color: #475569; }
.pl-bar { height: 6px; border-radius: 3px; background: #e5e7eb; width: 110px; margin-top: 6px; }
.pl-bar div { height: 100%; border-radius: 3px; background: var(--primary-color); }
.pl-help { background: #eef2ff; border-radius: 10px; padding: 12px 16px; font-size: .84rem; color: #3b4a8a; }
.pl-page { min-width: 34px; height: 34px; border: 1px solid var(--ad-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--ad-text); text-decoration: none; font-size: .85rem; background: #fff; }
.pl-page.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
.pl-more summary { cursor: pointer; color: var(--primary-color); font-size: .78rem; }
.pl-more div { font-size: .78rem; color: var(--ad-muted); margin-top: 4px; }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">Prediction log</h1>
            <p class="text-muted mb-0">Every resume the system classified, and what the employer decided.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="ml_stats.php" class="btn btn-outline-primary">Usage statistics</a>
            <a href="<?= $exportUrl ?>" class="btn btn-primary"><i class="fas fa-file-csv me-1"></i>Export CSV</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="pl-card"><div class="pl-note">Resumes classified</div><div class="pl-num"><?= number_format($sum['total']) ?></div><div class="pl-note">All time</div></div></div>
        <div class="col-6 col-xl-3"><div class="pl-card"><div class="pl-note">High confidence</div><div class="pl-num"><?= $sum['High'] ?></div><div class="pl-note"><?= $sum['Medium'] ?> medium &middot; <?= $sum['Low'] ?> low</div></div></div>
        <div class="col-6 col-xl-3"><div class="pl-card"><div class="pl-note">Reviewed by employers</div><div class="pl-num"><?= $sum['reviewed'] ?></div><div class="pl-note"><?= $sum['total'] - $sum['reviewed'] ?> not reviewed yet</div></div></div>
        <div class="col-6 col-xl-3"><div class="pl-card"><div class="pl-note">Changed by employers</div><div class="pl-num"><?= $changedPct ?>%</div><div class="pl-note"><?= $sum['changed'] ?> of <?= $sum['reviewed'] ?> reviewed</div></div></div>
    </div>

    <div class="pl-help mb-3">
        <strong>How to read this:</strong> the model suggests one category for each CV. <em>Confidence</em> shows how sure it was.
        The employer can agree or pick another category. <em>Job match</em> tells whether the final category fits the job's field.
        Suggestions only help screening and never decide an application.
    </div>

    <div class="card p-3 mb-3">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small mb-1">Predicted category</label>
                <select name="category" class="form-select">
                    <option value="">All</option>
                    <?php foreach ($allCategories as $c): ?>
                        <option value="<?= $e($c) ?>" <?= $fCategory === $c ? 'selected' : '' ?>><?= $e(pretty_category($c)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Confidence</label>
                <select name="level" class="form-select"><option value="">All</option>
                    <?php foreach ($levels as $l): ?><option <?= $fLevel === $l ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Review</label>
                <select name="status" class="form-select"><option value="">All</option>
                    <?php foreach ($statuses as $s): ?><option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= $e($statusText[$s]) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small mb-1">Job match</label>
                <select name="job_match" class="form-select"><option value="">All</option>
                    <?php foreach ($matches as $m): ?><option <?= $fMatch === $m ? 'selected' : '' ?>><?= $m ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3 d-flex gap-2">
                <button class="btn btn-primary flex-grow-1" type="submit">Apply filters</button>
                <a class="btn btn-outline-secondary" href="prediction_log.php">Reset</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 no-dt">
                <thead><tr><th>Applicant and job</th><th>Model suggestion</th><th>Job match</th><th>Employer review</th><th>When</th></tr></thead>
                <tbody>
                <?php if (!$rows): ?>
                    <tr><td colspan="5" class="text-center text-muted py-5">No predictions match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($rows as $r):
                    $lvl = in_array($r->match_level, $levels, true) ? $r->match_level : 'Low';
                    $conf = max(0, min(100, (float) $r->confidence_score));
                    $st = array_key_exists($r->confirmation_status, $statusText) ? $r->confirmation_status : 'Pending';
                ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= $e($r->applicant ?? 'Deleted user') ?></div>
                            <small class="text-muted"><?= $e($r->job_title ?? 'Deleted job') ?></small>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= $e(pretty_category($r->predicted_category)) ?></div>
                            <span class="pl-pill <?= $lvl ?>"><?= $lvl ?> confidence</span> <span class="small text-muted"><?= round($conf) ?>%</span>
                            <div class="pl-bar"><div style="width: <?= $conf ?>%"></div></div>
                            <details class="pl-more mt-2"><summary>More details</summary>
                                <div>Top 3: <?= $e(admin_fmt_top($r->top_predictions)) ?: 'not recorded' ?></div>
                                <div>Model: <?= $e($r->model_name ?: 'n/a') ?><?= $r->inference_ms !== null ? ' &middot; ' . (int) $r->inference_ms . ' ms' : '' ?></div>
                            </details>
                        </td>
                        <td><?= job_match_badge($r->job_match) ?></td>
                        <td>
                            <span class="pl-pill <?= $st ?>"><?= $e($statusText[$st]) ?></span>
                            <?php if (!empty($r->confirmed_category)): ?><div class="small mt-1">Final: <strong><?= $e(pretty_category($r->confirmed_category)) ?></strong></div><?php endif; ?>
                            <?php if (!empty($r->reviewer)): ?><div class="small text-muted">by <?= $e($r->reviewer) ?></div><?php endif; ?>
                        </td>
                        <td class="small text-nowrap"><?= date('M j, Y', strtotime($r->predicted_at)) ?><div class="text-muted"><?= date('H:i', strtotime($r->predicted_at)) ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
            <span class="small text-muted"><?= $total ? 'Showing ' . ($offset + 1) . '-' . ($offset + count($rows)) . ' of ' . $total : 'No results' ?></span>
            <?php if ($pages > 1): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php for ($i = 1; $i <= $pages; $i++): ?><a class="pl-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= $pageUrl($i) ?>"><?= $i ?></a><?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>