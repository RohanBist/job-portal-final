<?php
require_once __DIR__ . '/_guard.php';
// admin/view_application.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}
require('../configs/configs.php');
require_once('../autoload.php');
foreach (['resume_categories', 'job_match'] as $helper) {
    if (is_file("../helpers/$helper.php")) { require_once("../helpers/$helper.php"); }
}

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

$application_id = (int) ($_GET['id'] ?? 0);
$db = Database::instantiate();
$found = $db->select(
    'applications a
     LEFT JOIN jobs j ON a.job_id = j.id
     LEFT JOIN users u ON a.user_id = u.id
     LEFT JOIN seeker_profiles sp ON sp.user_id = u.id',
    "a.*, j.title AS job_title, j.posted_by, u.email AS applicant_email,
     COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant_name",
    'a.id = ?', [$application_id]
);
if (!$found) {
    header('Location: manage_applications.php?result=missing');
    exit();
}
$app = $found[0];

// ---------- CV: served through this page, only to a logged-in admin ----------
if (isset($_GET['cv']) && !empty($app->cv_filename)) {
    $dir  = realpath(__DIR__ . '/../uploads/cvs');
    $path = $dir ? realpath($dir . '/' . basename($app->cv_filename)) : false;
    if (!$path || strpos($path, $dir . DIRECTORY_SEPARATOR) !== 0 || !is_file($path)) {
        http_response_code(404);
        exit('CV file not found on the server.');
    }
    $ext  = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    $type = ['pdf' => 'application/pdf', 'doc' => 'application/msword',
             'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'][$ext] ?? 'application/octet-stream';
    while (ob_get_level() > 0) { ob_end_clean(); }
    header('Content-Type: ' . $type);
    header('Content-Disposition: ' . ($ext === 'pdf' ? 'inline' : 'attachment') . '; filename="' . basename($path) . '"');
    header('X-Content-Type-Options: nosniff');
    header('Content-Length: ' . filesize($path));
    readfile($path);
    exit();
}

$interview = $db->select('interviews', 'id, interview_date, interview_time, interview_type, location, notes, status', 'application_id = ?', [$application_id]);
$interview = $interview ? $interview[0] : null;

$st = $app->status ?: 'Pending';
$statusLabel = ['Pending' => 'Under review', 'Approved' => 'Approved', 'Interview Scheduled' => 'Interview', 'Declined' => 'Declined', 'Withdrawn' => 'Withdrawn'];
$pillClass   = ['Pending' => 'pending', 'Approved' => 'approved', 'Interview Scheduled' => 'interview', 'Declined' => 'declined', 'Withdrawn' => 'declined'];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$pretty = fn($c) => function_exists('pretty_category') ? pretty_category($c) : $c;

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.va-pill { padding: 3px 12px; border-radius: 6px; font-size: .78rem; font-weight: 600; }
.va-pill.pending { background: #fef3c7; color: #92400e; }
.va-pill.approved { background: #e7f8f1; color: #047857; }
.va-pill.interview { background: #e0f2fe; color: #0369a1; }
.va-pill.declined { background: #fee2e2; color: #991b1b; }
.va-label { font-size: .75rem; color: var(--ad-muted); margin-bottom: 2px; }
.va-text { white-space: pre-line; overflow-wrap: anywhere; }
.va-row { display: flex; justify-content: space-between; gap: 12px; padding: 6px 0; font-size: .88rem; }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1"><?= $e($app->applicant_name ?? 'Unknown applicant') ?></h1>
            <p class="text-muted mb-0">Applied for <?= $e($app->job_title ?? 'a deleted job') ?><?= !empty($app->posted_by) ? ' at ' . $e($app->posted_by) : '' ?></p>
        </div>
        <a href="manage_applications.php" class="btn btn-outline-primary">Back to applications</a>
    </div>

    <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success"><?= $e($_GET['success']) ?></div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-xl-8">
            <div class="card p-4 mb-3">
                <div class="row g-3">
                    <div class="col-6 col-md-3"><div class="va-label">Status</div><span class="va-pill <?= $pillClass[$st] ?? 'pending' ?>"><?= $e($statusLabel[$st] ?? $st) ?></span></div>
                    <div class="col-6 col-md-3"><div class="va-label">Email</div><?= $e($app->applicant_email ?? 'N/A') ?></div>
                    <div class="col-6 col-md-3"><div class="va-label">Applied</div><?= date('M j, Y, g:i A', strtotime($app->applied_at)) ?></div>
                    <div class="col-6 col-md-3"><div class="va-label">CV</div>
                        <?php if (!empty($app->cv_filename)): ?>
                            <a class="btn btn-sm btn-outline-primary" href="view_application.php?id=<?= $application_id ?>&cv=1" target="_blank" rel="noopener">Open CV</a>
                        <?php else: ?>No CV<?php endif; ?>
                    </div>
                </div>
            </div>

            <div class="card p-4 mb-3">
                <h2 class="h6 fw-bold mb-3">Cover letter</h2>
                <div class="va-text"><?= !empty($app->cover_letter) ? $e($app->cover_letter) : '<span class="text-muted">No cover letter provided.</span>' ?></div>
            </div>
        </div>

        <div class="col-xl-4">
            <?php if (!empty($app->predicted_category)): ?>
            <div class="card p-4 mb-3">
                <h2 class="h6 fw-bold mb-2">Resume category</h2>
                <div class="va-row"><span class="text-muted">Suggested</span><strong><?= $e($pretty($app->predicted_category)) ?></strong></div>
                <?php if (!empty($app->match_level)): ?><div class="va-row"><span class="text-muted">Confidence</span><span><?= $e($app->match_level) ?></span></div><?php endif; ?>
                <?php if (!empty($app->confirmed_category)): ?><div class="va-row"><span class="text-muted">Employer chose</span><span><?= $e($pretty($app->confirmed_category)) ?></span></div><?php endif; ?>
                <div class="small text-muted mt-2">A suggestion only. It never decides an application.</div>
            </div>
            <?php endif; ?>

            <div class="card p-4">
                <h2 class="h6 fw-bold mb-2">Interview</h2>
                <?php if ($interview): ?>
                    <div class="va-row"><span class="text-muted">Date</span><span><?= date('M j, Y', strtotime($interview->interview_date)) ?></span></div>
                    <div class="va-row"><span class="text-muted">Time</span><span><?= date('g:i A', strtotime($interview->interview_time)) ?></span></div>
                    <div class="va-row"><span class="text-muted">Type</span><span><?= $e($interview->interview_type) ?></span></div>
                    <div class="va-row"><span class="text-muted">Location</span><span class="text-end"><?= $e($interview->location) ?></span></div>
                    <div class="va-row"><span class="text-muted">Status</span><span><?= $e($interview->status) ?></span></div>
                    <?php if (!empty($interview->notes)): ?><div class="small text-muted mt-2 va-text"><?= $e($interview->notes) ?></div><?php endif; ?>
                    <a href="view_interview.php?id=<?= (int) $interview->id ?>" class="btn btn-sm btn-outline-primary mt-3">View interview</a>
                <?php else: ?>
                    <p class="small text-muted mb-0">No interview scheduled. The employer schedules interviews for approved applicants.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>