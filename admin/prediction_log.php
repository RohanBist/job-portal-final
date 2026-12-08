<?php
// admin/prediction_log.php  -  every resume classification, with filters and CSV export

if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

require('../configs/configs.php');
require_once('../autoload.php');
require_once ROOT . 'helpers/resume_categories.php';
require_once ROOT . 'helpers/job_match.php';

// Ensure only admin can access
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$db = Database::instantiate();

// ---------- filters (whitelisted) ----------
$levels        = ['High', 'Medium', 'Low'];
$statuses      = ['Pending', 'Confirmed', 'Overridden'];
$matches       = ['Match', 'Different', 'Not comparable'];
$allCategories = resume_categories();

$fLevel    = in_array($_GET['level'] ?? '', $levels, true)        ? $_GET['level']    : '';
$fStatus   = in_array($_GET['status'] ?? '', $statuses, true)     ? $_GET['status']   : '';
$fMatch    = in_array($_GET['job_match'] ?? '', $matches, true)   ? $_GET['job_match'] : '';
$fCategory = in_array($_GET['category'] ?? '', $allCategories, true) ? $_GET['category'] : '';

$conds  = [];
$params = [];
if ($fLevel !== '')    { $conds[] = 'p.match_level = ?';        $params[] = $fLevel; }
if ($fStatus !== '')   { $conds[] = 'p.confirmation_status = ?'; $params[] = $fStatus; }
if ($fMatch !== '')    { $conds[] = 'p.job_match = ?';           $params[] = $fMatch; }
if ($fCategory !== '') { $conds[] = 'p.predicted_category = ?';  $params[] = $fCategory; }

$rows = $db->select(
    "prediction_log p
     LEFT JOIN applications a ON a.id = p.application_id
     LEFT JOIN jobs j         ON j.id = a.job_id
     LEFT JOIN users u        ON u.id = p.user_id
     LEFT JOIN users r        ON r.id = p.confirmed_by",
    "p.*, j.title AS job_title, u.username AS applicant, r.username AS reviewer",
    implode(' AND ', $conds),
    $params,
    "ORDER BY p.id DESC LIMIT 2000"
);
if (!is_array($rows)) {
    $rows = [];
}

// "Name 27%, Name 20%, ..." from the stored top_predictions JSON (confidence is 0-1)
function admin_fmt_top($json)
{
    $list = json_decode($json ?? '[]', true);
    if (!is_array($list)) {
        return '';
    }
    $out = [];
    foreach (array_slice($list, 0, 3) as $t) {
        if (is_array($t) && isset($t['category'], $t['confidence'])) {
            $out[] = pretty_category($t['category']) . ' ' . round($t['confidence'] * 100) . '%';
        }
    }
    return implode(', ', $out);
}

// ---------- CSV export (same filters) ----------
if (($_GET['export'] ?? '') === 'csv') {
    $safe = function ($v) {
        $v = (string) $v;
        // stop spreadsheet formula injection from user-controlled text
        return preg_match('/^[=+\-@\t\r]/', $v) ? "'" . $v : $v;
    };

    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="prediction_log_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Application ID', 'Applicant', 'Job', 'Predicted category', 'Confidence %',
                   'Match level', 'Job match', 'Review status', 'Final category', 'Reviewed by',
                   'Reviewed at', 'Model', 'Inference ms', 'Predicted at'], ',', '"', '\\');
    foreach ($rows as $r) {
        fputcsv($out, [
            $r->id, $r->application_id, $safe($r->applicant), $safe($r->job_title),
            $r->predicted_category, $r->confidence_score, $r->match_level, $r->job_match,
            $r->confirmation_status, $r->confirmed_category, $safe($r->reviewer),
            $r->confirmed_at, $r->model_name, $r->inference_ms, $r->predicted_at,
        ], ',', '"', '\\');
    }
    fclose($out);
    exit();
}

$levelBadge  = ['High' => 'success', 'Medium' => 'warning text-dark', 'Low' => 'secondary'];
$statusBadge = ['Pending' => 'secondary', 'Confirmed' => 'success', 'Overridden' => 'primary'];

$exportQuery = http_build_query(array_filter([
    'export'    => 'csv',
    'level'     => $fLevel,
    'status'    => $fStatus,
    'job_match' => $fMatch,
    'category'  => $fCategory,
]));

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1 fw-bold">Prediction Log</h2>
            <p class="text-muted mb-0">Every resume classification made by the model, with the employer's review result.</p>
        </div>
        <div>
            <a href="ml_stats.php" class="btn btn-outline-primary me-2"><i class="fas fa-chart-bar me-1"></i> Usage Statistics</a>
            <a href="prediction_log.php?<?= htmlspecialchars($exportQuery) ?>" class="btn btn-success"><i class="fas fa-file-csv me-1"></i> Export CSV</a>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4 shadow-sm">
        <div class="card-body">
            <form method="get" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Predicted category</label>
                    <select name="category" class="form-select">
                        <option value="">All</option>
                        <?php foreach ($allCategories as $c): ?>
                            <option value="<?= htmlspecialchars($c) ?>" <?= $fCategory === $c ? 'selected' : '' ?>><?= htmlspecialchars(pretty_category($c)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Match level</label>
                    <select name="level" class="form-select">
                        <option value="">All</option>
                        <?php foreach ($levels as $l): ?>
                            <option value="<?= $l ?>" <?= $fLevel === $l ? 'selected' : '' ?>><?= $l ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Review status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <?php foreach ($statuses as $s): ?>
                            <option value="<?= $s ?>" <?= $fStatus === $s ? 'selected' : '' ?>><?= $s ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Job match</label>
                    <select name="job_match" class="form-select">
                        <option value="">All</option>
                        <?php foreach ($matches as $m): ?>
                            <option value="<?= $m ?>" <?= $fMatch === $m ? 'selected' : '' ?>><?= $m ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Filter</button>
                    <a href="prediction_log.php" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body">
            <p class="text-muted small mb-3"><?= count($rows) ?> prediction<?= count($rows) === 1 ? '' : 's' ?> shown</p>

            <?php if (!$rows): ?>
                <div class="alert alert-info mb-0">No predictions match these filters.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle" data-order='[[0,"desc"]]'>
                        <thead class="table-dark">
                            <tr>
                                <th>ID</th>
                                <th>Applicant</th>
                                <th>Job</th>
                                <th>Predicted</th>
                                <th>Confidence</th>
                                <th>Level</th>
                                <th>Job match</th>
                                <th>Top 3</th>
                                <th>Review</th>
                                <th>Final category</th>
                                <th>Time</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($rows as $r): ?>
                            <?php $lvl = in_array($r->match_level, $levels, true) ? $r->match_level : 'Low'; ?>
                            <tr>
                                <td><?= (int) $r->id ?></td>
                                <td><?= htmlspecialchars($r->applicant ?? 'Deleted user') ?></td>
                                <td><?= htmlspecialchars($r->job_title ?? 'Deleted job') ?></td>
                                <td><strong><?= htmlspecialchars(pretty_category($r->predicted_category)) ?></strong></td>
                                <td><?= number_format((float) $r->confidence_score, 1) ?>%</td>
                                <td><span class="badge bg-<?= $levelBadge[$lvl] ?>"><?= $lvl ?></span></td>
                                <td><?= job_match_badge($r->job_match) ?></td>
                                <td class="small text-muted"><?= htmlspecialchars(admin_fmt_top($r->top_predictions)) ?></td>
                                <td>
                                    <span class="badge bg-<?= $statusBadge[$r->confirmation_status] ?? 'secondary' ?>"><?= htmlspecialchars($r->confirmation_status) ?></span>
                                    <?php if (!empty($r->reviewer)): ?>
                                        <div class="small text-muted">by <?= htmlspecialchars($r->reviewer) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= !empty($r->confirmed_category) ? htmlspecialchars(pretty_category($r->confirmed_category)) : '<span class="text-muted">-</span>' ?></td>
                                <td class="small" data-order="<?= htmlspecialchars($r->predicted_at) ?>">
                                    <?= date('M j, Y H:i', strtotime($r->predicted_at)) ?>
                                    <div class="text-muted"><?= $r->inference_ms !== null ? (int) $r->inference_ms . ' ms' : '' ?></div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>