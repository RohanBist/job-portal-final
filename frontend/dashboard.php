<?php
// frontend/dashboard.php  -  job seeker dashboard
// URL: main.php?page=dashboard   (rendered inside layout/seeker-header.php + seeker-footer.php)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/resume_categories.php';
require_once $root . 'helpers/job_rules.php';

// Seekers only
if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'seeker') {
    header('Location: main.php?page=login');
    exit();
}

$db     = Database::instantiate();
$userId = (int) ($_SESSION['user_id'] ?? $_SESSION['user']['id']);
$name   = $_SESSION['user']['username'] ?? 'there';
$today  = job_today();

// ---------- greeting (Nepal time) ----------
$hour = (int) (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('G');
$greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');

// ---------- application counts ----------
$byStatus = [];
$rows = $db->select('applications', 'status, COUNT(*) AS n', 'user_id = ?', [$userId], 'GROUP BY status');
if (is_array($rows)) {
    foreach ($rows as $r) {
        $byStatus[$r->status] = (int) $r->n;
    }
}
$totalApps   = array_sum($byStatus);
$pendingApps = $byStatus['Pending'] ?? 0;
$forwardApps = ($byStatus['Approved'] ?? 0) + ($byStatus['Interview Scheduled'] ?? 0);

$last = $db->select('applications', 'MAX(applied_at) AS last_at', 'user_id = ?', [$userId]);
$lastApplied = ($last && $last[0]->last_at) ? $last[0]->last_at : null;

// ---------- upcoming interviews ----------
$interviews = $db->select(
    'interviews i
     JOIN applications a ON a.id = i.application_id
     JOIN jobs j ON j.id = a.job_id
     LEFT JOIN companies c ON c.user_id = j.employer_id',
    'i.*, j.title AS job_title, j.employer_id, COALESCE(c.company_name, j.posted_by) AS company_name',
    "a.user_id = ? AND i.status = 'Scheduled' AND i.interview_date >= ?",
    [$userId, $today],
    'ORDER BY i.interview_date ASC, i.interview_time ASC'
);
$interviews = is_array($interviews) ? $interviews : [];

// ---------- latest usable resume category suggestion (High / Medium only) ----------
$pred = $db->select(
    'prediction_log', '*',
    "user_id = ? AND match_level IN ('High', 'Medium')",
    [$userId], 'ORDER BY id DESC LIMIT 1'
);
$pred = $pred ? $pred[0] : null;
$career = $db->select('seeker_career', '*', 'user_id = ?', [$userId]);
$career = $career ? $career[0] : null;
$recCategory = ($career && !empty($career->career_category)) ? $career->career_category : ($pred ? $pred->predicted_category : null);
$recSource   = ($career && !empty($career->career_category)) ? 'career' : 'resume';

// ---------- recommended jobs ----------
$jobSelect = 'j.*, jc.name AS category_name, COALESCE(c.company_name, j.posted_by) AS company_name';
$jobFrom   = 'jobs j
              LEFT JOIN job_categories jc ON jc.id = j.category_id
              LEFT JOIN companies c ON c.user_id = j.employer_id';
$openWhere = "j.status = 'Open' AND (j.deadline IS NULL OR j.deadline >= ?)
              AND j.id NOT IN (SELECT job_id FROM applications WHERE user_id = ?)";

$recommended   = [];
$recommendedBy = 'latest';
$portalCat     = null;

if ($recCategory) {
    $map = $db->select('category_map', '*', 'model_category = ?', [strtoupper($recCategory)]);
    if ($map) {
        $portalCat = $map[0]->portal_category;
        $recommended = $db->select($jobFrom, $jobSelect, $openWhere . ' AND jc.name = ?',
                                   [$today, $userId, $portalCat], 'ORDER BY j.posted_at DESC LIMIT 4');
        $recommended = is_array($recommended) ? $recommended : [];
        if ($recommended) {
            $recommendedBy = 'category';
        }
    }
}
if (!$recommended) {
    $recommended = $db->select($jobFrom, $jobSelect, $openWhere, [$today, $userId], 'ORDER BY j.posted_at DESC LIMIT 4');
    $recommended = is_array($recommended) ? $recommended : [];
}

// ---------- recent applications ----------
$recent = $db->select(
    'applications a
     JOIN jobs j ON j.id = a.job_id
     LEFT JOIN companies c ON c.user_id = j.employer_id',
    'a.status, a.applied_at, j.id AS job_id, j.title, COALESCE(c.company_name, j.posted_by) AS company_name',
    'a.user_id = ?', [$userId], 'ORDER BY a.applied_at DESC LIMIT 4'
);
$recent = is_array($recent) ? $recent : [];

// ---------- application readiness checklist ----------
$cvRow  = $db->select('user_cvs', 'COUNT(*) AS c, SUM(is_default = 1) AS d', 'user_id = ?', [$userId]);
$hasCv  = $cvRow && (int) $cvRow[0]->c > 0;
$hasDef = $cvRow && (int) $cvRow[0]->d > 0;
$hasApp = $totalApps > 0;
$readiness = ($hasCv ? 50 : 0) + ($hasDef ? 25 : 0) + ($hasApp ? 25 : 0);

// ---------- notifications ----------
$unread = $skUnread ?? 0;
$latestNote = null;
if ($unread > 0) {
    $n = $db->select('notifications', 'title', 'user_id = ? AND is_read = 0', [$userId], 'ORDER BY created_at DESC LIMIT 1');
    $latestNote = $n ? $n[0]->title : null;
}

// ---------- next steps ----------
$steps = [];
foreach (array_slice($interviews, 0, 2) as $iv) {
    $steps[] = [
        'icon'  => 'bi-calendar-check',
        'title' => 'Prepare for your interview',
        'sub'   => $iv->job_title . ' · ' . $iv->company_name,
        'when'  => date('M j, Y', strtotime($iv->interview_date)) . ' · ' . date('g:i A', strtotime($iv->interview_time))
                   . ' · ' . $iv->interview_type . ($iv->location ? ' · ' . $iv->location : ''),
        'href'  => 'main.php?page=my_applications',
    ];
}
if ($unread > 0) {
    $steps[] = ['icon' => 'bi-bell', 'title' => $unread . ' unread notification' . ($unread > 1 ? 's' : ''),
                'sub' => $latestNote ?: 'Open your notifications', 'when' => '', 'href' => 'main.php?page=notifications'];
}
if (!$hasCv) {
    $steps[] = ['icon' => 'bi-file-earmark-arrow-up', 'title' => 'Upload your CV',
                'sub' => 'Employers need a CV to review your application', 'when' => '', 'href' => 'main.php?page=profile'];
}
if (!$hasApp) {
    $steps[] = ['icon' => 'bi-send', 'title' => 'Apply to your first job',
                'sub' => 'Browse open positions and apply', 'when' => '', 'href' => 'main.php?page=jobs'];
}
$steps = array_slice($steps, 0, 4);

// ---------- small helpers ----------
function dash_ago($ts)
{
    $days = (int) floor((time() - strtotime($ts)) / 86400);
    if ($days <= 0) return 'Today';
    if ($days === 1) return '1 day ago';
    if ($days < 30) return $days . ' days ago';
    return date('M j, Y', strtotime($ts));
}
function dash_salary($s)
{
    return (!empty($s) && is_numeric($s)) ? 'NPR ' . number_format((float) $s) . ' / month' : 'Salary negotiable';
}
$statusMap = [
    'Pending'             => ['Under review', 'pending'],
    'Approved'            => ['Approved', 'approved'],
    'Interview Scheduled' => ['Interview scheduled', 'interview'],
    'Declined'            => ['Declined', 'declined'],
    'Withdrawn' => ['Withdrawn', 'declined'],
];
?>

<!-- Heading -->
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1"><?= $greeting ?>, <?= htmlspecialchars($name) ?> &#128075;</h1>
        <p class="sk-sub">
            <?php if ($totalApps === 0): ?>
                Welcome. Upload your CV and apply to your first job to get started.
            <?php else: ?>
                Here is where your applications stand today.
            <?php endif; ?>
        </p>
    </div>
    <a href="main.php?page=jobs" class="sk-btn"><i class="bi bi-search"></i> Explore jobs</a>
</div>

<!-- Stat cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Applications sent</span><i class="bi bi-send"></i></div>
            <div class="sk-stat-num"><?= $totalApps ?></div>
            <div class="sk-stat-note"><?= $lastApplied ? 'Latest: ' . date('M j, Y', strtotime($lastApplied)) : 'No applications yet' ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Under review</span><i class="bi bi-hourglass-split"></i></div>
            <div class="sk-stat-num"><?= $pendingApps ?></div>
            <div class="sk-stat-note"><?= $pendingApps > 0 ? 'Employers are reviewing' : 'Nothing pending' ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Approved</span><i class="bi bi-person-check"></i></div>
            <div class="sk-stat-num"><?= $forwardApps ?></div>
            <div class="sk-stat-note"><?= $forwardApps > 0 ? "You're moving forward" : 'No approvals yet' ?></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="sk-card h-100">
            <div class="sk-stat-label"><span>Upcoming interviews</span><i class="bi bi-calendar-event"></i></div>
            <div class="sk-stat-num"><?= count($interviews) ?></div>
            <div class="sk-stat-note">
                <?= $interviews
                    ? htmlspecialchars(date('M j', strtotime($interviews[0]->interview_date)) . ' · ' . date('g:i A', strtotime($interviews[0]->interview_time)))
                    : 'None scheduled' ?>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <!-- Left column -->
    <div class="col-xl-8">
        <div class="sk-section-head">
            <h2><?= $recommendedBy === 'category' ? 'Recommended for you' : 'Latest openings' ?></h2>
            <a class="sk-link-sm" href="main.php?page=jobs">See all <i class="bi bi-arrow-right"></i></a>
        </div>
        <p class="sk-sub small mb-3">
            <?php if ($recommendedBy === 'category'): ?>
                Based on your <?= $recSource === 'career' ? 'career' : 'resume' ?> category: <?= htmlspecialchars(pretty_category($recCategory)) ?>. Jobs you already applied to are hidden.
            <?php else: ?>
                Apply with your CV to get recommendations based on your resume category.
            <?php endif; ?>
        </p>

        <?php if (!$recommended): ?>
            <div class="sk-card text-muted">No open jobs to show right now. Check back soon.</div>
        <?php endif; ?>

        <?php foreach ($recommended as $j): ?>
            <a class="sk-card sk-job" href="main.php?page=job_details&id=<?= (int) $j->id ?>">
                <div class="d-flex justify-content-between">
                    <div class="d-flex gap-3">
                        <div class="sk-co"><?= htmlspecialchars(strtoupper(mb_substr($j->company_name ?: '?', 0, 1))) ?></div>
                        <div>
                            <h3><?= htmlspecialchars($j->title) ?></h3>
                            <div class="meta">
                                <?= htmlspecialchars($j->company_name ?: 'Company') ?>
                                <?= !empty($j->location) ? ' · ' . htmlspecialchars($j->location) : '' ?>
                            </div>
                        </div>
                    </div>
                    <span class="meta small"><?= dash_ago($j->posted_at) ?></span>
                </div>
                <div>
                    <?php if (!empty($j->type)): ?><span class="sk-chip"><?= htmlspecialchars($j->type) ?></span><?php endif; ?>
                    <?php if (!empty($j->category_name)): ?><span class="sk-chip blue"><?= htmlspecialchars($j->category_name) ?></span><?php endif; ?>
                    <?php if ((int) $j->vacancies > 1): ?><span class="sk-chip"><?= (int) $j->vacancies ?> vacancies</span><?php endif; ?>
                    <?php if (!empty($j->deadline)): ?><span class="sk-chip">Apply by <?= date('M j', strtotime($j->deadline)) ?></span><?php endif; ?>
                </div>
                <div class="d-flex justify-content-between align-items-end mt-3">
                    <span class="fw-semibold small"><?= htmlspecialchars(dash_salary($j->salary)) ?></span>
                </div>
                <?php if ($recommendedBy === 'category'): ?>
                    <div class="sk-why"><i class="bi bi-stars me-1"></i>Matches your resume category &middot; <?= htmlspecialchars($portalCat) ?></div>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>

        <!-- Recent applications -->
        <div class="sk-section-head mt-4 mb-2">
            <h2>Recent applications</h2>
            <a class="sk-link-sm" href="main.php?page=profile#applications">View all <i class="bi bi-arrow-right"></i></a>
        </div>
        <div class="sk-card py-2">
            <?php if (!$recent): ?>
                <div class="text-muted small py-3">You haven't applied to any jobs yet.</div>
            <?php endif; ?>
            <?php foreach ($recent as $a): ?>
                <?php $st = $statusMap[$a->status] ?? [$a->status, 'pending']; ?>
                <div class="sk-row">
                    <div>
                        <a href="main.php?page=job_details&id=<?= (int) $a->job_id ?>" class="fw-semibold text-decoration-none text-dark">
                            <?= htmlspecialchars($a->title) ?>
                        </a>
                        <div class="small text-muted"><?= htmlspecialchars($a->company_name ?: '') ?> &middot; Applied <?= date('M j, Y', strtotime($a->applied_at)) ?></div>
                    </div>
                    <span class="sk-status <?= $st[1] ?>"><?= htmlspecialchars($st[0]) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Right column -->
    <div class="col-xl-4">
<!-- Resume category -->
<div class="sk-card mb-3">
    <h2 class="h6 fw-bold mb-3">Your resume category</h2>
    <?php
    $cardCat = null; $cardLevel = null; $cardNote = '';
    if ($career && !empty($career->career_category)) {
        $cardCat  = $career->career_category;
        $cardNote = 'Chosen by you. You can change it on the Resume classification page.';
    } elseif ($career && !empty($career->suggested_category) && in_array($career->suggested_level, ['High', 'Medium'], true)) {
        $cardCat   = $career->suggested_category;
        $cardLevel = $career->suggested_level;
        $cardNote  = 'Suggested from ' . $career->analyzed_cv_name . ' on ' . date('M j, Y', strtotime($career->analyzed_at)) . '. It is only a suggestion.';
    } elseif ($pred) {
        $cardCat   = $pred->predicted_category;
        $cardLevel = $pred->match_level;
        $cardNote  = 'Suggested from the CV you applied with on ' . date('M j, Y', strtotime($pred->predicted_at)) . '. It never affects your applications.';
    }
    ?>
    <?php if ($cardCat): ?>
        <div class="fs-5 fw-semibold mb-1"><?= htmlspecialchars(pretty_category($cardCat)) ?></div>
        <?php if ($cardLevel): ?>
            <span class="sk-status <?= $cardLevel === 'High' ? 'approved' : 'pending' ?>"><?= htmlspecialchars($cardLevel) ?> match</span>
        <?php endif; ?>
        <p class="small text-muted mt-3 mb-0"><?= htmlspecialchars($cardNote) ?></p>
    <?php else: ?>
        <p class="small text-muted mb-3">Analyze your CV to see which field it fits best.</p>
        <a class="sk-btn-outline" href="main.php?page=resume_classification">Analyze my CV</a>
    <?php endif; ?>
</div>

        <!-- Readiness -->
        <div class="sk-card mb-3">
            <h2 class="h6 fw-bold mb-3"><?= $readiness >= 100 ? "You're application-ready" : 'Get application-ready' ?></h2>
            <div class="d-flex justify-content-between small fw-semibold">
                <span>Profile completeness</span><span style="color:var(--sk-primary)"><?= $readiness ?>%</span>
            </div>
            <div class="sk-progress"><div style="width: <?= $readiness ?>%"></div></div>
            <div class="sk-check <?= $hasCv ? 'done' : '' ?>"><i class="bi <?= $hasCv ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i>Upload a CV</div>
            <div class="sk-check <?= $hasDef ? 'done' : '' ?>"><i class="bi <?= $hasDef ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i>Set a default CV</div>
            <div class="sk-check <?= $hasApp ? 'done' : '' ?>"><i class="bi <?= $hasApp ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i>Apply to a job</div>
            <?php if ($readiness < 100): ?>
                <a class="sk-btn-outline mt-3" href="main.php?page=profile">Manage my CVs</a>
            <?php endif; ?>
        </div>

        <!-- Next steps -->
        <div class="sk-card">
            <h2 class="h6 fw-bold mb-3">Your next steps</h2>
            <?php if (!$steps): ?>
                <p class="small text-muted mb-0">You're all caught up. New updates will show up here.</p>
            <?php endif; ?>
            <?php foreach ($steps as $st): ?>
                <a class="sk-step" href="<?= htmlspecialchars($st['href']) ?>">
                    <i class="bi <?= $st['icon'] ?>"></i>
                    <div>
                        <div class="t"><?= htmlspecialchars($st['title']) ?></div>
                        <div class="s"><?= htmlspecialchars($st['sub']) ?></div>
                        <?php if ($st['when'] !== ''): ?><div class="when"><?= htmlspecialchars($st['when']) ?></div><?php endif; ?>
                    </div>
                </a>
            <?php endforeach; ?>
            <a class="sk-link-sm" href="main.php?page=profile#applications">Review my applications <i class="bi bi-arrow-right"></i></a>
        </div>
    </div>
</div>