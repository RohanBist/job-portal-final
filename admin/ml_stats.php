<?php
require_once __DIR__ . '/_guard.php';
// admin/ml_stats.php  -  usage statistics for the resume classification feature

if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}

require('../configs/configs.php');
require_once('../autoload.php');
require_once ROOT . 'helpers/resume_categories.php';

// Ensure only admin can access
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: index.php");
    exit();
}

$db = Database::instantiate();

// ---------- headline numbers ----------
$sum = $db->select(
    'prediction_log',
    "COUNT(*) AS total,
     AVG(confidence_score) AS avg_conf,
     AVG(inference_ms) AS avg_ms,
     SUM(confirmation_status = 'Confirmed')  AS confirmed,
     SUM(confirmation_status = 'Overridden') AS overridden,
     SUM(confirmation_status = 'Pending')    AS pending"
);
$s          = $sum ? $sum[0] : null;
$total      = $s ? (int) $s->total : 0;
$confirmed  = $s ? (int) $s->confirmed : 0;
$overridden = $s ? (int) $s->overridden : 0;
$pending    = $s ? (int) $s->pending : 0;
$reviewed   = $confirmed + $overridden;
$avgConf    = $s && $s->avg_conf !== null ? round((float) $s->avg_conf, 1) : 0;
$avgMs      = $s && $s->avg_ms !== null ? round((float) $s->avg_ms) : 0;
$reviewRate = $total > 0 ? round($reviewed / $total * 100) : 0;
$agreement  = $reviewed > 0 ? round($confirmed / $reviewed * 100) : null;

// ---------- distributions ----------
$perCat = $db->select('prediction_log', 'predicted_category, COUNT(*) AS n', '', [],
                      'GROUP BY predicted_category ORDER BY n DESC');
$perCat = is_array($perCat) ? $perCat : [];

function admin_count_map($db, $column, array $order)
{
    $rows = $db->select('prediction_log', "$column AS k, COUNT(*) AS n", '', [], "GROUP BY $column");
    $map = array_fill_keys($order, 0);
    if (is_array($rows)) {
        foreach ($rows as $r) {
            if ($r->k !== null && isset($map[$r->k])) {
                $map[$r->k] = (int) $r->n;
            }
        }
    }
    return $map;
}
$levelMap = admin_count_map($db, 'match_level', ['High', 'Medium', 'Low']);
$matchMap = admin_count_map($db, 'job_match', ['Match', 'Different', 'Not comparable']);

// ---------- last 30 days ----------
$daily = $db->select('prediction_log', 'DATE(predicted_at) AS d, COUNT(*) AS n', '', [],
                     'GROUP BY DATE(predicted_at) ORDER BY d DESC LIMIT 30');
$daily = is_array($daily) ? array_reverse($daily) : [];

// ---------- where the model was corrected most ----------
$pairs = $db->select('prediction_log', 'predicted_category, confirmed_category, COUNT(*) AS n',
                     "confirmation_status = 'Overridden'", [],
                     'GROUP BY predicted_category, confirmed_category ORDER BY n DESC LIMIT 10');
$pairs = is_array($pairs) ? $pairs : [];

$js = JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;
$catLabels   = json_encode(array_map(function ($r) { return pretty_category($r->predicted_category); }, $perCat), $js);
$catData     = json_encode(array_map(function ($r) { return (int) $r->n; }, $perCat), $js);
$dayLabels   = json_encode(array_map(function ($r) { return $r->d; }, $daily), $js);
$dayData     = json_encode(array_map(function ($r) { return (int) $r->n; }, $daily), $js);
$levelLabels = json_encode(array_keys($levelMap), $js);
$levelData   = json_encode(array_values($levelMap), $js);
$matchLabels = json_encode(array_keys($matchMap), $js);
$matchData   = json_encode(array_values($matchMap), $js);
$catHeight   = max(280, count($perCat) * 28);

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="mb-1 fw-bold">Resume Classification Statistics</h2>
            <p class="text-muted mb-0">How the model is being used and how often employers agree with it.</p>
        </div>
        <a href="prediction_log.php" class="btn btn-outline-primary"><i class="fas fa-list me-1"></i> Prediction Log</a>
    </div>

    <?php if ($total === 0): ?>
        <div class="alert alert-info">No predictions yet. Statistics will appear once job seekers start applying with CVs.</div>
    <?php else: ?>

    <!-- KPI cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Total predictions</div>
                <div class="fs-2 fw-bold"><?= $total ?></div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Average confidence</div>
                <div class="fs-2 fw-bold"><?= $avgConf ?>%</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Average response time</div>
                <div class="fs-2 fw-bold"><?= $avgMs ?> ms</div>
            </div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Reviewed by employers</div>
                <div class="fs-2 fw-bold"><?= $reviewRate ?>%</div>
                <div class="small text-muted"><?= $reviewed ?> of <?= $total ?> (<?= $pending ?> pending)</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <div class="text-muted small">Employer agreement rate</div>
                <div class="fs-1 fw-bold text-success"><?= $agreement === null ? 'n/a' : $agreement . '%' ?></div>
                <div class="small text-muted">
                    <?= $confirmed ?> confirmed, <?= $overridden ?> changed.
                    A live estimate of how often the suggestion is accepted. It is not the same as the test-set accuracy measured during training.
                </div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h6 class="mb-3">Match level (model confidence)</h6>
                <div style="position:relative;height:220px"><canvas id="levelChart"></canvas></div>
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h6 class="mb-3">Resume vs job field</h6>
                <div style="position:relative;height:220px"><canvas id="matchChart"></canvas></div>
            </div></div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-7">
            <div class="card shadow-sm h-100"><div class="card-body">
                <h6 class="mb-3">Predictions per category</h6>
                <div style="position:relative;height:<?= $catHeight ?>px"><canvas id="catChart"></canvas></div>
            </div></div>
        </div>
        <div class="col-lg-5">
            <div class="card shadow-sm mb-3"><div class="card-body">
                <h6 class="mb-3">Predictions per day (last 30 days with activity)</h6>
                <div style="position:relative;height:220px"><canvas id="dayChart"></canvas></div>
            </div></div>
            <div class="card shadow-sm"><div class="card-body">
                <h6 class="mb-3">Most common corrections</h6>
                <?php if (!$pairs): ?>
                    <p class="text-muted mb-0 small">No employer has changed a suggested category yet.</p>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($pairs as $p): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center px-0">
                                <span class="small">
                                    <?= htmlspecialchars(pretty_category($p->predicted_category)) ?>
                                    <i class="fas fa-arrow-right mx-1 text-muted"></i>
                                    <strong><?= htmlspecialchars(pretty_category($p->confirmed_category)) ?></strong>
                                </span>
                                <span class="badge bg-primary rounded-pill"><?= (int) $p->n ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div></div>
        </div>
    </div>

    <?php endif; ?>
</div>

<?php if ($total > 0): ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var colors = {High: '#10b981', Medium: '#f59e0b', Low: '#94a3b8',
                  Match: '#10b981', Different: '#f59e0b', 'Not comparable': '#94a3b8'};

    function doughnut(id, labels, data) {
        new Chart(document.getElementById(id), {
            type: 'doughnut',
            data: {labels: labels, datasets: [{data: data, backgroundColor: labels.map(function (l) { return colors[l]; })}]},
            options: {maintainAspectRatio: false, plugins: {legend: {position: 'bottom'}}}
        });
    }
    doughnut('levelChart', <?= $levelLabels ?>, <?= $levelData ?>);
    doughnut('matchChart', <?= $matchLabels ?>, <?= $matchData ?>);

    new Chart(document.getElementById('catChart'), {
        type: 'bar',
        data: {labels: <?= $catLabels ?>, datasets: [{label: 'Predictions', data: <?= $catData ?>, backgroundColor: '#2563eb'}]},
        options: {indexAxis: 'y', maintainAspectRatio: false, plugins: {legend: {display: false}},
                  scales: {x: {beginAtZero: true, ticks: {precision: 0}}}}
    });

    new Chart(document.getElementById('dayChart'), {
        type: 'line',
        data: {labels: <?= $dayLabels ?>, datasets: [{label: 'Predictions', data: <?= $dayData ?>,
               borderColor: '#2563eb', backgroundColor: 'rgba(37,99,235,0.15)', fill: true, tension: 0.3}]},
        options: {maintainAspectRatio: false, plugins: {legend: {display: false}},
                  scales: {y: {beginAtZero: true, ticks: {precision: 0}}}}
    });
})();
</script>
<?php endif; ?>

<?php require_once('layout/footer.php'); ?>