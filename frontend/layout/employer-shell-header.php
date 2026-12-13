<?php
// frontend/layout/employer-shell-header.php
// App-shell layout (sidebar + top bar) for logged-in employers.
// Loaded by main.php for the pages listed in $employerShellPages.

require_once ROOT . 'helpers/job_rules.php';
auto_close_jobs();

if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$ekUser     = $_SESSION['user'];
$ekId       = (int) $ekUser['id'];
$ekUsername = $ekUser['username'] ?? 'Employer';

$ekDb = Database::instantiate();
$ekCo = $ekDb->select('companies', 'company_name', 'user_id = ?', [$ekId]);
$ekCompany  = ($ekCo && !empty($ekCo[0]->company_name)) ? $ekCo[0]->company_name : $ekUsername;
$ekInitials = strtoupper(mb_substr($ekCompany, 0, 2));

$ekUnread = 0;
try {
    require_once ROOT . 'helpers/notification_helper.php';
    if (function_exists('getUnreadNotificationCount')) {
        $ekUnread = (int) @getUnreadNotificationCount($ekId);
    }
} catch (Throwable $e) {
    error_log('employer-shell-header notifications: ' . $e->getMessage());
}

$ekTitles = [
    'employer-dashboard' => 'Dashboard',
    'post_job'           => 'Post a job',
    'edit-job'           => 'Edit job',
    'manage-jobs'        => 'Manage jobs',
    'applicants'         => 'Applicants',
    'view-applicants'    => 'Applicants',
    'schedule-interview' => 'Schedule interview',
    'edit-company'       => 'Company profile',
];
$ekTitle = $ekTitles[$page] ?? 'Dashboard';

// key, link, icon, label
$ekNav = [
    ['employer-dashboard', 'main.php?page=employer-dashboard', 'bi-grid',          'Dashboard'],
    ['post_job',           'main.php?page=post_job',           'bi-plus-square',   'Post a job'],
    ['manage-jobs',        'main.php?page=manage-jobs',        'bi-briefcase',     'Manage jobs'],
    ['applicants',         'main.php?page=applicants',         'bi-people',        'Applicants'],
    ['edit-company',       'main.php?page=edit-company',       'bi-buildings',     'Company profile'],
];
$ekActiveMap = ['view-applicants' => 'applicants', 'schedule-interview' => 'applicants', 'edit-job' => 'manage-jobs'];
$ekActive = $ekActiveMap[$page] ?? $page;

function ek_render_nav($items, $active)
{
    foreach ($items as $it) {
        list($key, $href, $icon, $label) = $it;
        $cls = ($key === $active) ? 'sk-link active' : 'sk-link';
        echo '<a class="' . $cls . '" href="' . htmlspecialchars($href) . '">';
        echo '<i class="bi ' . $icon . '"></i><span>' . htmlspecialchars($label) . '</span></a>';
    }
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>CareerConnect - <?= htmlspecialchars($ekTitle) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="icon" href="../assets/favicon.ico" type="image/x-icon">
  <style>
    :root {
      --sk-primary: #3355e0;
      --sk-primary-soft: #e8edff;
      --sk-text: #1a2233;
      --sk-muted: #6b7280;
      --sk-border: #e5e7eb;
      --sk-bg: #fafbfc;
      --sk-green: #0f8a5f;
    }
    body.sk-body { font-family: 'Inter', system-ui, -apple-system, 'Segoe UI', sans-serif; color: var(--sk-text); background: var(--sk-bg); }
    .sk-shell { display: flex; min-height: 100vh; }

    /* ---- sidebar ---- */
    .sk-sidebar { width: 240px; flex-shrink: 0; background: #fff; border-right: 1px solid var(--sk-border);
                  padding: 20px; flex-direction: column; position: sticky; top: 0; height: 100vh; }
    .sk-brand { display: flex; align-items: center; gap: 10px; font-weight: 700; font-size: 1.3rem; color: var(--sk-text); text-decoration: none; margin-bottom: 24px; }
    .sk-brand-icon { width: 34px; height: 34px; border-radius: 9px; background: var(--sk-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1rem; }
    .sk-user { background: var(--sk-bg); border-radius: 10px; padding: 12px; margin-bottom: 20px; }
    .sk-user small { display: block; font-size: .65rem; letter-spacing: .06em; color: var(--sk-muted); font-weight: 600; text-transform: uppercase; }
    .sk-user strong { font-size: .9rem; word-break: break-word; }
    .sk-nav { display: flex; flex-direction: column; gap: 4px; }
    .sk-link { display: flex; align-items: center; gap: 12px; padding: 11px 12px; border-radius: 10px; color: var(--sk-muted);
               text-decoration: none; font-size: .9rem; font-weight: 500; }
    .sk-link i { font-size: 1.05rem; }
    .sk-link:hover { background: var(--sk-bg); color: var(--sk-text); }
    .sk-link.active { background: var(--sk-primary-soft); color: var(--sk-primary); font-weight: 600; }
    .sk-badge { margin-left: auto; background: var(--sk-primary); color: #fff; border-radius: 20px; font-size: .68rem; padding: 2px 8px; font-weight: 600; }
    .sk-side-bottom { margin-top: auto; }
    .sk-signout { display: block; padding: 10px 12px; color: var(--sk-muted); text-decoration: none; font-size: .9rem; }
    .sk-signout:hover { color: var(--sk-text); }

    /* ---- top bar / content ---- */
    .sk-main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
    .sk-topbar { height: 72px; background: #fff; border-bottom: 1px solid var(--sk-border); padding: 0 32px;
                 display: flex; align-items: center; justify-content: space-between; position: sticky; top: 0; z-index: 10; }
    .sk-crumb { font-size: .88rem; color: var(--sk-muted); }
    .sk-crumb strong { color: var(--sk-text); font-weight: 500; }
    .sk-crumb i { font-size: .7rem; margin: 0 8px; }
    .sk-top-actions { display: flex; align-items: center; gap: 18px; }
    .sk-top-link { color: var(--sk-primary); text-decoration: none; font-size: .88rem; font-weight: 500; }
    .sk-bell { position: relative; color: var(--sk-muted); font-size: 1.15rem; text-decoration: none; }
    .sk-bell .dot { position: absolute; top: -6px; right: -8px; background: #e5484d; color: #fff; font-size: .6rem; border-radius: 20px; padding: 1px 5px; font-weight: 600; }
    .sk-avatar { width: 36px; height: 36px; border-radius: 50%; background: var(--sk-primary-soft); color: var(--sk-primary);
                 display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: .8rem; }
    .sk-content { padding: 32px; flex: 1; }
    .sk-content > .container { max-width: 100%; padding-left: 0; padding-right: 0; }

    /* ---- dashboard parts ---- */
    .sk-h1 { font-size: 1.9rem; font-weight: 700; margin: 0 0 4px; }
    .sk-sub { color: var(--sk-muted); margin: 0; }
    .sk-btn { background: var(--sk-primary); color: #fff; border: 0; border-radius: 10px; padding: 11px 20px; font-weight: 600; font-size: .92rem; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
    .sk-btn:hover { background: #2845c4; color: #fff; }
    .sk-btn-outline { background: #fff; color: var(--sk-primary); border: 1px solid var(--sk-border); border-radius: 10px; padding: 10px 16px; font-weight: 600; font-size: .88rem; text-decoration: none; display: block; text-align: center; }
    .sk-btn-outline:hover { background: var(--sk-bg); color: var(--sk-primary); }
    .sk-card { background: #fff; border: 1px solid var(--sk-border); border-radius: 14px; padding: 20px; }
    .sk-stat-label { display: flex; justify-content: space-between; color: var(--sk-muted); font-size: .85rem; }
    .sk-stat-label i { color: var(--sk-primary); font-size: 1rem; }
    .sk-stat-num { font-size: 2rem; font-weight: 700; margin: 14px 0 12px; line-height: 1; }
    .sk-stat-note { color: var(--sk-muted); font-size: .78rem; }
    .sk-section-head { display: flex; justify-content: space-between; align-items: baseline; margin-bottom: 4px; }
    .sk-section-head h2 { font-size: 1.15rem; font-weight: 600; margin: 0; }
    .sk-link-sm { color: var(--sk-primary); font-size: .8rem; text-decoration: none; font-weight: 500; }
    .sk-job { display: block; text-decoration: none; color: inherit; margin-bottom: 14px; transition: box-shadow .2s, border-color .2s; }
    .sk-job:hover { border-color: #c7d0f5; box-shadow: 0 4px 14px rgba(51,85,224,.08); color: inherit; }
    .sk-co { width: 40px; height: 40px; border-radius: 10px; background: var(--sk-primary-soft); color: var(--sk-primary);
             display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.1rem; flex-shrink: 0; }
    .sk-job h3 { font-size: 1.02rem; font-weight: 600; margin: 0; }
    .sk-job .meta { color: var(--sk-muted); font-size: .82rem; }
    .sk-chip { display: inline-block; background: #f1f3f6; color: #4b5563; border-radius: 6px; font-size: .74rem; font-weight: 500; padding: 4px 10px; margin: 12px 6px 0 0; }
    .sk-chip.blue { background: var(--sk-primary-soft); color: var(--sk-primary); }
    .sk-why { color: var(--sk-green); font-size: .8rem; margin-top: 12px; }
    .sk-progress { height: 6px; background: #eef0f4; border-radius: 6px; overflow: hidden; margin: 8px 0 16px; }
    .sk-progress > div { height: 100%; background: var(--sk-primary); border-radius: 6px; }
    .sk-check { display: flex; align-items: center; gap: 10px; font-size: .85rem; margin-bottom: 8px; color: var(--sk-muted); }
    .sk-check.done { color: var(--sk-text); }
    .sk-check i { font-size: 1rem; color: #c3c8d2; }
    .sk-check.done i { color: var(--sk-green); }
    .sk-step { display: flex; gap: 12px; margin-bottom: 16px; text-decoration: none; color: inherit; }
    .sk-step i { font-size: 1.15rem; color: var(--sk-primary); margin-top: 2px; }
    .sk-step .t { font-weight: 600; font-size: .9rem; }
    .sk-step .s { color: var(--sk-muted); font-size: .8rem; }
    .sk-step .when { color: var(--sk-primary); font-size: .8rem; }
    .sk-status { font-size: .72rem; font-weight: 600; padding: 4px 10px; border-radius: 20px; white-space: nowrap; }
    .sk-status.pending  { background: #fff4db; color: #8a5a00; }
    .sk-status.approved { background: #dcf5ea; color: #0a6b49; }
    .sk-status.interview{ background: #e0f2fe; color: #075985; }
    .sk-status.declined { background: #fde8e8; color: #9b1c1c; }
    .sk-row { display: flex; justify-content: space-between; align-items: center; padding: 12px 0; border-top: 1px solid var(--sk-border); }
    .sk-row:first-of-type { border-top: 0; }


    /* ---- layout safety: never let content push the page sideways ---- */
    .sk-main { overflow-x: clip; }
    .sk-content { min-width: 0; padding: 32px 40px; }
    .sk-content img, .sk-content canvas { max-width: 100%; }
    .sk-card { min-width: 0; }

    /* rows with a name on the left and badges / actions on the right wrap instead of overflowing */
    .sk-row { flex-wrap: wrap; gap: 8px 16px; }
    .sk-row > div { min-width: 0; }
    .sk-row > div:first-child { flex: 1 1 180px; overflow-wrap: anywhere; }
    .sk-row > div:last-child { flex-wrap: wrap; row-gap: 8px; }

    @media (max-width: 991.98px) {
      .sk-topbar { padding: 0 16px; }
      .sk-content { padding: 20px 16px; }
      .sk-h1 { font-size: 1.5rem; }
    }
  </style>
   <link rel="stylesheet" href="<?php echo HTTP; ?>assets/css/chatbot.css">
</head>
<body class="sk-body">
<div class="sk-shell">

  <!-- Sidebar (desktop) -->
  <aside class="sk-sidebar d-none d-lg-flex">
    <a class="sk-brand" href="main.php?page=employer-dashboard">
      <span class="sk-brand-icon"><i class="bi bi-briefcase-fill"></i></span> CareerConnect
    </a>
    <div class="sk-user"><small>Hiring workspace</small><strong><?= htmlspecialchars($ekCompany) ?></strong></div>
    <nav class="sk-nav"><?php ek_render_nav($ekNav, $ekActive); ?></nav>
    <div class="sk-side-bottom">
      <a class="sk-signout" href="main.php?page=edit-profileee"><i class="bi bi-gear me-2"></i>Account settings</a>
      <a class="sk-signout" href="main.php?page=logout"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a>
    </div>
  </aside>

  <!-- Sidebar (mobile) -->
  <div class="offcanvas offcanvas-start" tabindex="-1" id="ekMenu" style="width:260px;">
    <div class="offcanvas-header">
      <span class="sk-brand mb-0"><span class="sk-brand-icon"><i class="bi bi-briefcase-fill"></i></span> CareerConnect</span>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
      <nav class="sk-nav"><?php ek_render_nav($ekNav, $ekActive); ?></nav>
      <a class="sk-signout mt-3" href="main.php?page=edit-profileee"><i class="bi bi-gear me-2"></i>Account settings</a>
      <a class="sk-signout" href="main.php?page=logout"><i class="bi bi-box-arrow-right me-2"></i>Sign out</a>
    </div>
  </div>

  <div class="sk-main">
    <header class="sk-topbar">
      <div class="d-flex align-items-center gap-3">
        <button class="btn btn-light d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#ekMenu" aria-label="Open menu">
          <i class="bi bi-list fs-5"></i>
        </button>
        <div class="sk-crumb d-none d-sm-block">Employer workspace <i class="bi bi-chevron-right"></i> <strong><?= htmlspecialchars($ekTitle) ?></strong></div>
      </div>
      <div class="sk-top-actions">
        <a class="sk-top-link d-none d-sm-inline" href="main.php?page=company&id=<?= $ekId ?>">View company page <i class="bi bi-arrow-up-right"></i></a>
        <a class="sk-bell" href="main.php?page=notifications" aria-label="Notifications">
          <i class="bi bi-bell"></i>
          <?php if ($ekUnread > 0): ?><span class="dot"><?= $ekUnread > 99 ? '99+' : $ekUnread ?></span><?php endif; ?>
        </a>
        <div class="sk-avatar" title="<?= htmlspecialchars($ekCompany) ?>"><?= htmlspecialchars($ekInitials) ?></div>
      </div>
    </header>
    <main class="sk-content">