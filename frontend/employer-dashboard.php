<?php
// frontend/employer-dashboard.php  -  employer overview (rendered inside layout/employer-shell-header.php)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/job_rules.php';
require_once $root . 'helpers/job_match.php';
require_once $root . 'helpers/resume_categories.php';

// Employers only
if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db         = Database::instantiate();
$employerId = (int) $_SESSION['user']['id'];
$today      = job_today();
$tz         = new DateTimeZone('Asia/Kathmandu');
$monthLabel = (new DateTime('now', $tz))->format('F Y');
$companyName = $ekCompany ?? ($_SESSION['user']['username'] ?? 'Your company');
$weekEnd    = (new DateTime('now', $tz))->modify('+7 days')->format('Y-m-d');

// ---------- jobs by status ----------
$jobStatus = [];
$rows = $db->select('jobs', 'status, COUNT(*) AS n', 'employer_id = ?', [$employerId], 'GROUP BY status');
if (is_array($rows)) {
    foreach ($rows as $r) { $jobStatus[$r->status] = (int) $r->n; }
}
$openJobs  = $jobStatus['Open'] ?? 0;
$draftJobs = $jobStatus['Draft'] ?? 0;

// ---------- applications by status ----------
$from = 'applications a JOIN jobs j ON j.id = a.job_id';
$byStatus = [];
$rows = $db->select($from, 'a.status, COUNT(*) AS n', 'j.employer_id = ?', [$employerId], 'GROUP BY a.status');
if (is_array($rows)) {
    foreach ($rows as $r) { $byStatus[$r->status] = (int) $r->n; }
}
$totalApps  = array_sum($byStatus);
$pending    = $byStatus['Pending'] ?? 0;
$approved   = $byStatus['Approved'] ?? 0;
$interview  = $byStatus['Interview Scheduled'] ?? 0;
$declined   = $byStatus['Declined'] ?? 0;
$movedOn    = $approved + $interview;

$new = $db->select($from, 'COUNT(*) AS n', 'j.employer_id = ? AND a.applied_at >= ?',
                   [$employerId, date('Y-m-d H:i:s', strtotime('-7 days'))]);
$newApps = $new ? (int) $new[0]->n : 0;

// ---------- upcoming interviews ----------
$interviews = $db->select(
    'interviews i
     JOIN applications a ON a.id = i.application_id
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = a.user_id
     LEFT JOIN seeker_profiles sp ON sp.user_id = u.id',
    "i.*, j.title AS job_title, COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant",
    "j.employer_id = ? AND i.status = 'Scheduled' AND i.interview_date >= ?",
    [$employerId, $today],
    'ORDER BY i.interview_date ASC, i.interview_time ASC'
);
$interviews = is_array($interviews) ? $interviews : [];
$thisWeek = 0;
foreach ($interviews as $iv) {
    if ($iv->interview_date <= $weekEnd) { $thisWeek++; }
}

// ---------- active vacancies ----------
$vacancies = $db->select(
    'jobs j LEFT JOIN applications a ON a.job_id = j.id',
    "j.id, j.title, j.deadline, j.vacancies, COUNT(a.id) AS apps,
     SUM(a.status IN ('Approved', 'Interview Scheduled')) AS filled",
    "j.employer_id = ? AND j.status = 'Open' GROUP BY j.id",
    [$employerId],
    'ORDER BY (j.deadline IS NULL), j.deadline ASC, j.posted_at DESC LIMIT 5'
);
$vacancies = is_array($vacancies) ? $vacancies : [];

// ---------- recent applications ----------
$recent = $db->select(
    'applications a
     JOIN jobs j ON j.id = a.job_id
     JOIN users u ON u.id = a.user_id
     LEFT JOIN seeker_profiles sp ON sp.user_id = u.id',
    "a.id, a.status, a.applied_at, a.job_match, j.id AS job_id, j.title,
     COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant",
    'j.employer_id = ?', [$employerId], 'ORDER BY a.applied_at DESC LIMIT 5'
);
$recent = is_array($recent) ? $recent : [];

$statusMap = [
    'Pending'             => ['Under review', 'pending'],
    'Approved'            => ['Approved', 'approved'],
    'Interview Scheduled' => ['Interview', 'interview'],
    'Declined'            => ['Declined', 'declined'],
    'Withdrawn'           => ['Withdrawn', 'declined'],
];
$pipeline = [
    ['Under review', $pending],
    ['Approved',     $approved],
    ['Interview',    $interview],
    ['Declined',     $declined],
];
?>

<style>
.ed-table { width: 100%; border: 1px solid var(--sk-border); border-radius: 12px; border-collapse: separate; border-spacing: 0; overflow: hidden; }
.ed-table th { background: #f8f9fb; font-size: .74rem; color: var(--sk-muted); font-weight: 600; padding: 10px 16px; border-bottom: 1px solid var(--sk-border); }
.ed-table td { padding: 13px 16px; font-size: .86rem; border-bottom: 1px solid var(--sk-border); vertical-align: middle; }
.ed-table tr:last-child td { border-bottom: 0; }
.ed-title { color: var(--sk-text); font-weight: 500; text-decoration: none; }
.ed-title:hover { color: var(--sk-primary); }
.ed-bar-label { display: flex; justify-content: space-between; font-size: .82rem; margin-bottom: 5px; }
.ed-bar { height: 6px; background: #eef0f4; border-radius: 6px; overflow: hidden; margin-bottom: 14px; }
.ed-bar > div { height: 100%; background: var(--sk-primary); border-radius: 6px; }
.ed-review { color: var(--sk-primary); font-size: .85rem; font-weight: 500; text-decoration: none; white-space: nowrap; }
.ed-review:hover { text-decoration: underline; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1">Let's build your next great team</h1>
        <p class="sk-sub"><?= htmlspecialchars($companyName) ?> · Your hiring overview for <?= htmlspecialchars($monthLabel) ?></p>
    </div>
    <a href="main.php?page=post_job" class="sk-btn"><i class="bi bi-plus-lg"></i> Post a job</a>
</div>

<!-- Stat cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Active vacancies</span><i class="bi bi-briefcase"></i></div>
            <div class="sk-stat-num"><?= $openJobs ?></div>
            <div class="sk-stat-note"><?= $draftJobs > 0 ? $draftJobs . ' draft' . ($draftJobs > 1 ? 's' : '') . ' ready to finish' : 'No drafts' ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Total applications</span><i class="bi bi-files"></i></div>
            <div class="sk-stat-num"><?= $totalApps ?></div>
            <div class="sk-stat-note"><?= $newApps ?> new in the last 7 days</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Approved</span><i class="bi bi-person-check"></i></div>
            <div class="sk-stat-num"><?= $movedOn ?></div>
            <div class="sk-stat-note">Across all your jobs</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Interviews</span><i class="bi bi-calendar-event"></i></div>
            <div class="sk-stat-num"><?= count($interviews) ?></div>
            <div class="sk-stat-note"><?= $thisWeek ?> scheduled this week</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left -->
    <div class="col-xl-8">
        <div class="sk-card mb-4">
            <h2 class="h6 fw-bold mb-3">Active vacancies</h2>
            <?php if (!$vacancies): ?>
                <div class="text-muted small py-3">
                    You have no open jobs right now.
                    <a href="main.php?page=post_job">Post your first job</a>.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="ed-table">
                        <thead><tr><th>Job title</th><th>Applications</th><th class="d-none d-md-table-cell">Filled</th><th class="d-none d-md-table-cell">Deadline</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php foreach ($vacancies as $v): ?>
                            <?php $soon = !empty($v->deadline) && $v->deadline <= date('Y-m-d', strtotime($today . ' +3 days')); ?>
                            <tr>
                                <td><a class="ed-title" href="main.php?page=view-applicants&job_id=<?= (int) $v->id ?>"><?= htmlspecialchars($v->title) ?></a></td>
                                <td><?= (int) $v->apps ?></td>
                                <td class="d-none d-md-table-cell"><?= (int) $v->filled ?> / <?= (int) $v->vacancies ?></td>
                                <td class="text-muted d-none d-md-table-cell"><?= !empty($v->deadline) ? date('d M Y', strtotime($v->deadline)) : 'No deadline' ?></td>
                                <td><span class="sk-status <?= $soon ? 'pending' : 'approved' ?>"><?= $soon ? 'Closing soon' : 'Active' ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <a class="sk-link-sm d-inline-block mt-3" href="main.php?page=manage-jobs">Manage all vacancies <i class="bi bi-arrow-right"></i></a>
            <?php endif; ?>
        </div>

        <div class="sk-card">
            <h2 class="h6 fw-bold mb-2">Recent applications</h2>
            <?php if (!$recent): ?>
                <div class="text-muted small py-3">No applications yet. They will appear here as seekers apply.</div>
            <?php endif; ?>
            <?php foreach ($recent as $a): ?>
                <?php $st = $statusMap[$a->status] ?? [$a->status, 'pending']; ?>
                <div class="sk-row">
                    <div>
                        <div class="fw-semibold small"><?= htmlspecialchars($a->applicant) ?></div>
                        <div class="small text-muted"><?= htmlspecialchars($a->title) ?> · <?= date('d M, H:i', strtotime($a->applied_at)) ?></div>
                    </div>
                    <div class="d-flex align-items-center gap-3">
                        <?= job_match_badge($a->job_match) ?>
                        <span class="sk-status <?= $st[1] ?>"><?= htmlspecialchars($st[0]) ?></span>
                        <a class="ed-review" href="main.php?page=view-applicants&job_id=<?= (int) $a->job_id ?>">Review <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if ($recent): ?>
                <a class="sk-link-sm d-inline-block mt-2" href="main.php?page=applicants">View all applicants <i class="bi bi-arrow-right"></i></a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Right -->
    <div class="col-xl-4">
        <div class="sk-card mb-4">
            <h2 class="h6 fw-bold mb-1">Candidate pipeline</h2>
            <p class="small text-muted mb-3"><?= $totalApps ?> application<?= $totalApps === 1 ? '' : 's' ?> across all jobs</p>
            <?php foreach ($pipeline as $p): ?>
                <div class="ed-bar-label"><span><?= htmlspecialchars($p[0]) ?></span><strong><?= (int) $p[1] ?></strong></div>
                <div class="ed-bar"><div style="width: <?= $totalApps > 0 ? round($p[1] / $totalApps * 100) : 0 ?>%"></div></div>
            <?php endforeach; ?>
        </div>

        <div class="sk-card">
            <h2 class="h6 fw-bold mb-3">Coming up next</h2>
            <?php if (!$interviews): ?>
                <p class="small text-muted mb-0">No interviews scheduled. Approve an applicant, then schedule an interview.</p>
            <?php endif; ?>
            <?php foreach (array_slice($interviews, 0, 3) as $iv): ?>
                <div class="sk-step">
                    <i class="bi bi-calendar-check"></i>
                    <div>
                        <div class="t"><?= htmlspecialchars($iv->interview_type ?: 'Interview') ?> · <?= htmlspecialchars($iv->applicant) ?></div>
                        <div class="s"><?= date('d M', strtotime($iv->interview_date)) ?> · <?= date('H:i', strtotime($iv->interview_time)) ?> · <?= htmlspecialchars($iv->job_title) ?></div>
                    </div>
                </div>
            <?php endforeach; ?>
            <a class="sk-link-sm" href="main.php?page=applicants">View candidate pipeline <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>