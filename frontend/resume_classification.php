<?php
// frontend/resume_classification.php  -  try the resume classifier before applying
// URL: main.php?page=resume_classification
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
if (!defined('CV_UPLOAD_DIR')) { define('CV_UPLOAD_DIR', $root . 'uploads/cvs/'); }

if (empty($_SESSION['rc_csrf'])) {
    $_SESSION['rc_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['rc_csrf'];

function rc_flash($type, $text)
{
    $_SESSION['rc_flash'] = ['type' => $type, 'text' => $text];
    header('Location: main.php?page=resume_classification');
    exit();
}

$allCategories = resume_categories();

$career = $db->select('seeker_career', '*', 'user_id = ?', [$userId]);
$career = $career ? $career[0] : null;

function rc_save($db, $userId, $career, array $data)
{
    if ($career) {
        $db->update('seeker_career', $data, 'user_id = ?', [$userId]);
    } else {
        $db->insert('seeker_career', ['user_id' => $userId] + $data);
    }
}

// ---------- actions (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        rc_flash('danger', 'Your session expired. Please try again.');
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'analyze') {
        if (isset($_SESSION['rc_last']) && time() - $_SESSION['rc_last'] < 5) {
            rc_flash('warning', 'Please wait a few seconds before analyzing again.');
        }
        $cvId = (int) ($_POST['cv_id'] ?? 0);
        $cv   = $db->select('user_cvs', '*', 'id = ? AND user_id = ?', [$cvId, $userId]);
        if (!$cv) {
            rc_flash('danger', 'CV not found.');
        }
        $cv  = $cv[0];
        $ext = strtolower(pathinfo($cv->cv_filename, PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'docx'], true)) {
            rc_flash('warning', 'Only PDF and DOCX CVs can be analyzed. Upload your CV in one of those formats from your profile.');
        }
        $path = CV_UPLOAD_DIR . $cv->cv_filename;
        if (!is_file($path)) {
            rc_flash('danger', 'The CV file could not be found. Please upload it again.');
        }

        $_SESSION['rc_last'] = time();
        $res = ResumeClassifier::predict($path, $cv->cv_filename);
        if ($res === null) {
            rc_flash('danger', 'The analysis service could not read this CV or is not running right now. Please try again later.');
        }

        $topNames = [];
        foreach ($res['top_predictions'] as $t) {
            $topNames[] = $t['category'];
        }
        rc_save($db, $userId, $career, [
            'suggested_category' => $res['category'],
            'suggested_level'    => $res['match_level'],
            'suggested_top'      => json_encode($topNames),
            'analyzed_cv_id'     => (int) $cv->id,
            'analyzed_cv_name'   => $cv->cv_original_name,
            'analyzed_at'        => date('Y-m-d H:i:s'),
        ]);
        rc_flash('success', 'Analysis complete.');
    }

    if ($action === 'save_category') {
        $c = $_POST['category'] ?? '';
        if (!in_array($c, $allCategories, true)) {
            rc_flash('danger', 'Please choose a category from the list.');
        }
        rc_save($db, $userId, $career, ['career_category' => $c]);
        rc_flash('success', 'Your career category is saved.');
    }

    if ($action === 'clear_category') {
        rc_save($db, $userId, $career, ['career_category' => null]);
        rc_flash('success', 'Your career category was cleared.');
    }
}

// ---------- data for display ----------
$flash = $_SESSION['rc_flash'] ?? null;
unset($_SESSION['rc_flash']);

$cvs = $db->select('user_cvs', '*', 'user_id = ?', [$userId], 'ORDER BY is_default DESC, uploaded_at DESC');
$cvs = is_array($cvs) ? $cvs : [];

// Selected CV: ?cv=ID if valid, otherwise the default CV, otherwise the newest
$selectedCvId = 0;
foreach ($cvs as $cv) {
    if ((int) ($_GET['cv'] ?? 0) === (int) $cv->id) { $selectedCvId = (int) $cv->id; }
}
if (!$selectedCvId && $cvs) {
    $selectedCvId = (int) $cvs[0]->id;   // default CV sorts first
}

$hasAnalysis    = $career && !empty($career->suggested_category);
$level          = $hasAnalysis ? $career->suggested_level : null;
$showSuggestion = $hasAnalysis && in_array($level, ['High', 'Medium'], true);
$topNames       = $hasAnalysis ? (json_decode($career->suggested_top ?? '[]', true) ?: []) : [];
$alsoNames      = array_slice($topNames, 1, 2);
$stale          = $hasAnalysis && (int) $career->analyzed_cv_id !== $selectedCvId;

$chosen    = $career && !empty($career->career_category) ? $career->career_category : null;
$effective = $chosen ?: ($showSuggestion ? $career->suggested_category : null);
$selectVal = $chosen ?: ($showSuggestion ? $career->suggested_category : '');

$skills = $db->select('seeker_skills', 'skill', 'user_id = ?', [$userId], 'ORDER BY id ASC');
$skills = is_array($skills) ? $skills : [];

// jobs in the effective category
$jobs = [];
$portalCat = null;
if ($effective) {
    $map = $db->select('category_map', '*', 'model_category = ?', [strtoupper($effective)]);
    if ($map) {
        $portalCat = $map[0]->portal_category;
        $jobs = $db->select(
            'jobs j
             LEFT JOIN job_categories jc ON jc.id = j.category_id
             LEFT JOIN companies c ON c.user_id = j.employer_id',
            'j.*, jc.name AS category_name, COALESCE(c.company_name, j.posted_by) AS company_name',
            "j.status = 'Open' AND (j.deadline IS NULL OR j.deadline >= ?)
             AND j.id NOT IN (SELECT job_id FROM applications WHERE user_id = ?) AND jc.name = ?",
            [job_today(), $userId, $portalCat],
            'ORDER BY j.posted_at DESC LIMIT 2'
        );
        $jobs = is_array($jobs) ? $jobs : [];
    }
}

// stepper
$step1 = count($cvs) > 0;
$step2 = $hasAnalysis;
$step3 = $chosen !== null;
?>

<style>
.rc-steps { display: flex; flex-wrap: wrap; gap: 8px 28px; background: #fff; border: 1px solid var(--sk-border); border-radius: 12px; padding: 12px 18px; margin-bottom: 22px; }
.rc-step { display: flex; align-items: center; gap: 8px; font-size: .84rem; color: var(--sk-muted); }
.rc-step i { font-size: 1rem; color: #c3c8d2; }
.rc-step.done { color: var(--sk-text); }
.rc-step.done i { color: var(--sk-green); }
.rc-step.now { color: var(--sk-primary); font-weight: 600; }
.rc-step.now i { color: var(--sk-primary); }
.rc-hero { background: var(--sk-primary-soft); border-radius: 12px; padding: 18px 20px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px; }
.rc-hero .name { font-size: 1.25rem; font-weight: 700; }
.rc-hero .lvl { color: var(--sk-primary); font-weight: 700; font-size: 1.1rem; }
.rc-tag { display: inline-block; background: #f1f3f6; color: #374151; border-radius: 6px; font-size: .76rem; font-weight: 500; padding: 5px 10px; margin: 0 6px 6px 0; }
.rc-note { background: #eef2ff; border-radius: 10px; padding: 14px 16px; font-size: .82rem; color: #3b4a8a; }
.rc-cv { border: 1px solid var(--sk-border); border-radius: 12px; padding: 12px 14px; }
</style>

<div class="mb-4">
    <h1 class="sk-h1">Turn your experience into a direction</h1>
    <p class="sk-sub">Analyze a CV, see a suggested category, then choose the one that fits you.</p>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show">
        <?= htmlspecialchars($flash['text']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="rc-steps">
    <div class="rc-step <?= $step1 ? 'done' : 'now' ?>"><i class="bi <?= $step1 ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i> CV uploaded</div>
    <div class="rc-step <?= $step2 ? 'done' : ($step1 ? 'now' : '') ?>"><i class="bi <?= $step2 ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i> CV analyzed</div>
    <div class="rc-step <?= $step3 ? 'done' : ($step2 ? 'now' : '') ?>"><i class="bi <?= $step3 ? 'bi-check-circle-fill' : 'bi-circle' ?>"></i> Category chosen</div>
</div>

<div class="row g-4">
    <!-- ============ Left ============ -->
    <div class="col-xl-5">
        <div class="sk-card mb-4">
            <h2 class="h6 fw-bold mb-1">Your resume</h2>
            <p class="small text-muted mb-3">PDF or DOCX, up to 2 MB. Your default CV is selected first.</p>

            <?php if (!$cvs): ?>
                <div class="alert alert-info mb-0">
                    You have not uploaded a CV yet. <a href="main.php?page=profile">Upload one in your profile</a>, then come back here.
                </div>
            <?php else: ?>
                <form method="post" class="mb-0">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="analyze">
                    <div class="rc-cv mb-3">
                        <label class="small fw-semibold mb-2" for="cv_id">Choose a CV to analyze</label>
                        <select class="form-select" name="cv_id" id="cv_id" onchange="window.location='main.php?page=resume_classification&cv='+this.value">
                            <?php foreach ($cvs as $cv): ?>
                                <option value="<?= (int) $cv->id ?>" <?= (int) $cv->id === $selectedCvId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cv->cv_original_name) ?><?= $cv->is_default ? ' (default)' : '' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="sk-btn"><i class="bi bi-stars"></i> <?= $hasAnalysis ? 'Analyze again' : 'Analyze this CV' ?></button>
                    <a class="small ms-3" href="main.php?page=profile">Manage CVs</a>
                </form>

                <?php if ($hasAnalysis): ?>
                    <div class="small mt-3 <?= $stale ? 'text-warning-emphasis' : 'text-success' ?>">
                        <i class="bi <?= $stale ? 'bi-exclamation-circle' : 'bi-check-circle' ?> me-1"></i>
                        Last analyzed: <?= htmlspecialchars($career->analyzed_cv_name) ?> on <?= date('M j, Y', strtotime($career->analyzed_at)) ?>.
                        <?= $stale ? 'This is a different CV, so analyze again to update the suggestion.' : '' ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <!-- Explore this category -->
        <?php if ($effective): ?>
            <h2 class="h6 fw-bold mb-3">Explore this category</h2>
            <?php if (!$jobs): ?>
                <div class="sk-card small text-muted">No open jobs in <?= htmlspecialchars($portalCat ?? pretty_category($effective)) ?> right now.</div>
            <?php endif; ?>
            <?php foreach ($jobs as $j): ?>
                <a class="sk-card sk-job" href="main.php?page=job_details&id=<?= (int) $j->id ?>">
                    <div class="d-flex gap-3">
                        <div class="sk-co"><?= htmlspecialchars(strtoupper(mb_substr($j->company_name ?: '?', 0, 1))) ?></div>
                        <div>
                            <h3><?= htmlspecialchars($j->title) ?></h3>
                            <div class="meta"><?= htmlspecialchars($j->company_name ?: '') ?><?= !empty($j->location) ? ' · ' . htmlspecialchars($j->location) : '' ?></div>
                        </div>
                    </div>
                    <div>
                        <?php if (!empty($j->type)): ?><span class="sk-chip"><?= htmlspecialchars($j->type) ?></span><?php endif; ?>
                        <?php if (!empty($j->category_name)): ?><span class="sk-chip blue"><?= htmlspecialchars($j->category_name) ?></span><?php endif; ?>
                    </div>
                    <div class="fw-semibold small mt-3">
                        <?= (!empty($j->salary) && is_numeric($j->salary)) ? 'NPR ' . number_format((float) $j->salary) . ' / month' : 'Salary negotiable' ?>
                    </div>
                </a>
            <?php endforeach; ?>
            <a class="sk-link-sm" href="main.php?page=jobs">Browse all jobs <i class="bi bi-arrow-right"></i></a>
        <?php endif; ?>
    </div>

    <!-- ============ Right ============ -->
    <div class="col-xl-7">
        <div class="sk-card">
            <h2 class="h6 fw-bold mb-1">Suggested category</h2>
            <p class="small text-muted mb-3">An automatic starting point, not a career decision.</p>
            <div class="alert alert-info small" role="note">
                <strong>This is only a suggestion.</strong> The resume classification is decision-support
                information, not a professional judgment or a guarantee of job suitability or hiring outcome.
            </div>

            <?php if (!$hasAnalysis): ?>
                <div class="text-muted small py-4 text-center">Analyze a CV to see a suggestion here.</div>

            <?php elseif ($showSuggestion): ?>
                <div class="rc-hero mb-3">
                    <div class="name"><?= htmlspecialchars(pretty_category($career->suggested_category)) ?></div>
                    <div class="lvl"><?= htmlspecialchars($level) ?> match</div>
                </div>
                <?php if ($alsoNames): ?>
                    <div class="small text-muted mb-3">
                        Also considered:
                        <?php foreach ($alsoNames as $n): ?><span class="rc-tag"><?= htmlspecialchars(pretty_category($n)) ?></span><?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <div class="alert alert-warning small">
                    We could not find a confident match for this CV. You can still choose a category yourself below.
                    Tip: a longer CV that lists your skills and experience as text usually gives a clearer result.
                </div>
            <?php endif; ?>

            <div class="small fw-semibold mb-2">Skills on your profile</div>
            <div class="mb-3">
                <?php foreach ($skills as $s): ?><span class="rc-tag"><?= htmlspecialchars($s->skill) ?></span><?php endforeach; ?>
                <?php if (!$skills): ?><span class="small text-muted">No skills added yet.</span><?php endif; ?>
                <a class="small ms-1" href="main.php?page=profile">Edit in profile</a>
            </div>

            <form method="post">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="save_category">
                <label class="small fw-semibold mb-2" for="category">Your career category: confirm or change</label>
                <select class="form-select mb-3" name="category" id="category" required>
                    <option value="" disabled <?= $selectVal === '' ? 'selected' : '' ?>>Choose a category</option>
                    <?php foreach ($allCategories as $c): ?>
                        <option value="<?= htmlspecialchars($c) ?>" <?= $selectVal === $c ? 'selected' : '' ?>><?= htmlspecialchars(pretty_category($c)) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="sk-btn"><i class="bi bi-check2"></i> Confirm category</button>
            </form>
            <?php if ($chosen): ?>
                <form method="post" class="mt-2">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="clear_category">
                    <button type="submit" class="btn btn-link btn-sm p-0">Clear my category</button>
                </form>
            <?php endif; ?>

            <div class="rc-note mt-4">
                <strong>You are always in control.</strong>
                The match level is a model estimate, not a guarantee of suitability. Your chosen category only improves the jobs we recommend on your dashboard.
                It never limits where you can apply. When you apply, employers review the category for your CV separately.
            </div>
        </div>
    </div>
</div>