<?php
// Sidebar and top bar. Opens <div class="ad-main"> and <main class="ad-content">; footer.php closes them.
$adCur = basename($_SERVER['SCRIPT_NAME'], '.php');
if ($adCur === 'index') { $adCur = $_GET['page'] ?? 'admin_dashboard'; }

$adNav = [
    ['Overview',     'fa-table-columns', 'index.php',               ['admin_dashboard']],
    ['Users',        'fa-users',         'manage_users.php',        ['manage_users', 'add_user', 'edit_user', 'view_user']],
    ['Jobs',         'fa-briefcase',     'manage_jobs.php',         ['manage_jobs', 'add_job', 'view_job']],
    ['Applications', 'fa-file-lines',    'manage_applications.php', ['manage_applications', 'view_application']],
    ['Interviews',   'fa-calendar-check','manage_interviews.php',   ['manage_interviews', 'add_interview', 'view_interview']],
    ['Employers',    'fa-user-check',    'manage_employers.php',    ['manage_employers']],
];
$adAi = [
    ['Prediction log',    'fa-robot',      'prediction_log.php', ['prediction_log']],
    ['Usage statistics',  'fa-chart-line', 'ml_stats.php',       ['ml_stats']],
];
$adPendingEmployers = 0;
$pr = Database::instantiate()->select('users', 'COUNT(*) AS n', "user_type = 'employer' AND COALESCE(employer_status, 'Pending') = 'Pending'");
if ($pr) { $adPendingEmployers = (int) $pr[0]->n; }
$adName    = $_SESSION['admin_name'] ?? 'Admin';
$adInitial = strtoupper(mb_substr($adName, 0, 1));
$adTitle   = '';
foreach (array_merge($adNav, $adAi) as $item) {
    if (in_array($adCur, $item[3], true)) { $adTitle = $item[0]; }
}
$adTitle = $adTitle ?: 'Overview';
?>
<aside class="ad-side" id="sidebar">
    <a class="ad-brand" href="index.php"><span class="ad-logo"><i class="fas fa-briefcase"></i></span>JobConnect</a>
    <div class="ad-who"><small>Administration</small><strong><?= htmlspecialchars($adName) ?></strong></div>

    <nav>
        <?php foreach ($adNav as $item): ?>
            <a class="ad-link <?= in_array($adCur, $item[3], true) ? 'active' : '' ?>" href="<?= $item[2] ?>"><i class="fas <?= $item[1] ?>"></i><?= $item[0] ?>
        <?php if ($item[2] === 'manage_employers.php' && $adPendingEmployers > 0): ?><span class="badge bg-warning text-dark ms-auto"><?= $adPendingEmployers ?></span><?php endif; ?></a>
        <?php endforeach; ?>
        <div class="ad-label">Classification</div>
        <?php foreach ($adAi as $item): ?>
            <a class="ad-link <?= in_array($adCur, $item[3], true) ? 'active' : '' ?>" href="<?= $item[2] ?>"><i class="fas <?= $item[1] ?>"></i><?= $item[0] ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="ad-foot">
        <form method="post" action="index.php?page=logout">
            <button type="submit"><i class="fas fa-arrow-right-from-bracket me-2"></i>Sign out</button>
        </form>
    </div>
</aside>

<div class="ad-main">
    <header class="ad-top">
        <button class="btn btn-sm btn-outline-secondary" id="sidebarToggle" type="button" aria-label="Menu"><i class="fas fa-bars"></i></button>
        <div class="ad-crumb">Administration &nbsp;&rsaquo;&nbsp; <b><?= htmlspecialchars($adTitle) ?></b></div>
        <div class="ms-auto d-flex align-items-center gap-2">
            <span class="small text-muted d-none d-sm-inline"><?= htmlspecialchars($adName) ?></span>
            <span class="ad-avatar"><?= htmlspecialchars($adInitial) ?></span>
        </div>
    </header>
    <main class="ad-content">