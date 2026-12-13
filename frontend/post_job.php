<?php
// frontend/post_job.php  -  create a job: publish it, or save it as a draft
// (rendered inside layout/employer-shell-header.php; no footer include needed here)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/job_rules.php';

// Employers only
if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db         = Database::instantiate();
$employerId = (int) $_SESSION['user']['id'];

if (empty($_SESSION['postjob_csrf'])) {
    $_SESSION['postjob_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['postjob_csrf'];

$categories = $db->select('job_categories', '*', '', [], 'ORDER BY name ASC');
$categories = is_array($categories) ? $categories : [];
$validCategoryIds = [];
foreach ($categories as $c) { $validCategoryIds[] = (int) $c->id; }

$workModes   = ['On-site', 'Hybrid', 'Remote'];
$jobTypes    = ['Full-time', 'Part-time', 'Internship', 'Freelance', 'Contract'];
$experiences = ['Fresher / no experience', 'Less than 1 year', '1-2 years', '3-5 years', '5+ years'];

// Name shown on job cards: the company name if the employer has one, else the username
$co = $db->select('companies', 'company_name', 'user_id = ?', [$employerId]);
$postedBy = ($co && trim((string) $co[0]->company_name) !== '') ? $co[0]->company_name : ($_SESSION['user']['username'] ?? 'Employer');

$old = [
    'title' => '', 'category_id' => '', 'location' => '', 'work_mode' => '', 'type' => '',
    'salary_min' => '', 'salary_max' => '', 'experience' => '', 'deadline' => '',
    'vacancies' => '1', 'description' => '', 'skills' => '',
];
$errors = [];

// ---------- submit ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    }
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $publish = ($_POST['action'] ?? '') !== 'draft';

    // Needed for both draft and publish (these columns cannot be empty in the database)
    if ($old['title'] === '' || mb_strlen($old['title']) > 255) {
        $errors[] = 'Job title is required (maximum 255 characters).';
    }
    if (!in_array((int) $old['category_id'], $validCategoryIds, true)) {
        $errors[] = 'Please choose a job category.';
    }

    // Format checks (apply to anything that was filled in)
    if (mb_strlen($old['location']) > 100) { $errors[] = 'Location must be 100 characters or fewer.'; }
    if ($old['work_mode'] !== '' && !in_array($old['work_mode'], $workModes, true))   { $errors[] = 'Invalid work mode.'; }
    if ($old['type'] !== '' && !in_array($old['type'], $jobTypes, true))              { $errors[] = 'Invalid employment type.'; }
    if ($old['experience'] !== '' && !in_array($old['experience'], $experiences, true)) { $errors[] = 'Invalid experience level.'; }
    if (mb_strlen($old['description']) > 5000) { $errors[] = 'Description must be 5000 characters or fewer.'; }

    foreach (['salary_min' => 'Minimum salary', 'salary_max' => 'Maximum salary'] as $f => $label) {
        if ($old[$f] !== '' && !preg_match('/^\d{1,9}$/', $old[$f])) {
            $errors[] = $label . ' must be a whole number.';
        }
    }
    if ($old['salary_min'] !== '' && $old['salary_max'] !== '' && ctype_digit($old['salary_min']) && ctype_digit($old['salary_max'])
        && (int) $old['salary_max'] < (int) $old['salary_min']) {
        $errors[] = 'Maximum salary cannot be lower than the minimum salary.';
    }

    if ($old['deadline'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $old['deadline']);
        if (!$dt || $dt->format('Y-m-d') !== $old['deadline'] || $old['deadline'] < job_today()) {
            $errors[] = 'The deadline must be a valid date, today or later.';
        }
    }
    if (!ctype_digit($old['vacancies']) || (int) $old['vacancies'] < 1 || (int) $old['vacancies'] > 1000) {
        $errors[] = 'Vacancies must be a whole number between 1 and 1000.';
    }

    // Skills: comma separated, up to 15, each up to 30 characters
    $skillList = [];
    $seen = [];
    foreach (explode(',', $old['skills']) as $s) {
        $s = trim(preg_replace('/\s+/', ' ', $s));
        if ($s === '' || isset($seen[mb_strtolower($s)])) { continue; }
        if (mb_strlen($s) > 30) { $errors[] = 'Each skill must be 30 characters or fewer.'; break; }
        $seen[mb_strtolower($s)] = true;
        $skillList[] = $s;
    }
    if (count($skillList) > 15) { $errors[] = 'Please list at most 15 skills.'; }

    // Extra requirements only when publishing
    if ($publish) {
        if ($old['location'] === '')   { $errors[] = 'Location is required to publish (write "Remote" if it has no location).'; }
        if ($old['work_mode'] === '')  { $errors[] = 'Please choose a work mode.'; }
        if ($old['type'] === '')       { $errors[] = 'Please choose an employment type.'; }
        if ($old['experience'] === '') { $errors[] = 'Please choose the experience level.'; }
        if (mb_strlen($old['description']) < 30) { $errors[] = 'Please write a job description of at least 30 characters.'; }
        if (!$skillList)               { $errors[] = 'Please list at least one required skill.'; }
    }

    if (!$errors) {
        $data = [
            'employer_id' => $employerId,
            'posted_by'   => $postedBy,
            'title'       => $old['title'],
            'description' => $old['description'],
            'location'    => $old['location'] !== '' ? $old['location'] : null,
            'salary'      => $old['salary_min'] !== '' ? $old['salary_min'] : null,
            'salary_max'  => $old['salary_max'] !== '' ? $old['salary_max'] : null,
            'type'        => $old['type'] !== '' ? $old['type'] : null,
            'work_mode'   => $old['work_mode'] !== '' ? $old['work_mode'] : null,
            'experience'  => $old['experience'] !== '' ? $old['experience'] : null,
            'skills'      => $skillList ? implode(', ', $skillList) : null,
            'category_id' => (int) $old['category_id'],
            'posted_at'   => date('Y-m-d H:i:s'),
            'deadline'    => $old['deadline'] !== '' ? $old['deadline'] : null,
            'vacancies'   => (int) $old['vacancies'],
            'status'      => $publish ? 'Open' : 'Draft',
        ];
        $newId = $db->insert('jobs', $data);
        if ($newId) {
            // Post/Redirect/Get so a refresh cannot post the job twice
            $_SESSION['postjob_csrf'] = bin2hex(random_bytes(32));
            header('Location: main.php?page=post_job&posted=' . ($publish ? 'published' : 'draft') . '&job=' . (int) $newId);
            exit();
        }
        $errors[] = 'Could not save the job. Please try again.';
    }
}

// ---------- success notice ----------
$notice = null;
if (($_GET['posted'] ?? '') === 'published' || ($_GET['posted'] ?? '') === 'draft') {
    $notice = ['type' => $_GET['posted'], 'job' => (int) ($_GET['job'] ?? 0)];
}
?>

<style>
.pj-label { font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
.pj-input { border: 1px solid var(--sk-border); border-radius: 10px; padding: 10px 14px; font-size: .9rem; }
.pj-input:focus { border-color: var(--sk-primary); box-shadow: 0 0 0 3px rgba(51,85,224,.12); }
.pj-chip { display: inline-block; background: #f1f3f6; color: #374151; border-radius: 6px; font-size: .76rem; font-weight: 500; padding: 4px 10px; margin: 8px 6px 0 0; }
.pj-check { display: flex; align-items: center; gap: 10px; font-size: .85rem; color: var(--sk-muted); margin-bottom: 10px; }
.pj-check i { font-size: 1rem; color: #c3c8d2; }
.pj-check.done { color: var(--sk-text); }
.pj-check.done i { color: var(--sk-green); }
.pj-info { background: #eef2ff; border-radius: 12px; padding: 16px 18px; font-size: .82rem; color: #3b4a8a; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1">Create an opportunity</h1>
        <p class="sk-sub">Make expectations clear. Help the right people see themselves in your team.</p>
    </div>
    <span class="sk-status pending">Not published yet</span>
</div>

<?php if ($notice): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <?php if ($notice['type'] === 'published'): ?>
            Your job is live.
            <?php if ($notice['job']): ?><a href="main.php?page=job_details&id=<?= $notice['job'] ?>" class="alert-link">View it on the site</a> or<?php endif; ?>
            <a href="main.php?page=manage-jobs" class="alert-link">manage your jobs</a>.
        <?php else: ?>
            Draft saved. It is not visible to job seekers. Open it from
            <a href="main.php?page=manage-jobs" class="alert-link">Manage jobs</a> when you are ready to publish.
        <?php endif; ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<form method="post" id="jobForm" novalidate>
<input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
<div class="row g-4">
    <!-- ============ Form ============ -->
    <div class="col-xl-8">
        <div class="sk-card">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="pj-label" for="title">Job title *</label>
                    <input class="form-control pj-input" id="title" name="title" maxlength="255" placeholder="e.g. Frontend Developer" value="<?= htmlspecialchars($old['title']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="pj-label" for="category_id">Job category *</label>
                    <select class="form-select pj-input" id="category_id" name="category_id">
                        <option value="">Select a category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= (int) $c->id ?>" <?= (int) $old['category_id'] === (int) $c->id ? 'selected' : '' ?>><?= htmlspecialchars($c->name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="pj-label" for="location">Location *</label>
                    <input class="form-control pj-input" id="location" name="location" maxlength="100" placeholder="Kathmandu, Nepal" value="<?= htmlspecialchars($old['location']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="pj-label" for="work_mode">Work mode *</label>
                    <select class="form-select pj-input" id="work_mode" name="work_mode">
                        <option value="">Select</option>
                        <?php foreach ($workModes as $m): ?>
                            <option <?= $old['work_mode'] === $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="pj-label" for="type">Employment type *</label>
                    <select class="form-select pj-input" id="type" name="type">
                        <option value="">Select</option>
                        <?php foreach ($jobTypes as $t): ?>
                            <option <?= $old['type'] === $t ? 'selected' : '' ?>><?= htmlspecialchars($t) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <label class="pj-label" for="salary_min">Min salary (NPR / month)</label>
                    <input class="form-control pj-input" type="number" min="0" step="1" id="salary_min" name="salary_min" placeholder="60000" value="<?= htmlspecialchars($old['salary_min']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="pj-label" for="salary_max">Max salary (NPR / month)</label>
                    <input class="form-control pj-input" type="number" min="0" step="1" id="salary_max" name="salary_max" placeholder="90000" value="<?= htmlspecialchars($old['salary_max']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="pj-label" for="experience">Experience *</label>
                    <select class="form-select pj-input" id="experience" name="experience">
                        <option value="">Select</option>
                        <?php foreach ($experiences as $x): ?>
                            <option <?= $old['experience'] === $x ? 'selected' : '' ?>><?= htmlspecialchars($x) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="pj-label" for="deadline">Apply before</label>
                    <input class="form-control pj-input" type="date" id="deadline" name="deadline" min="<?= job_today() ?>" value="<?= htmlspecialchars($old['deadline']) ?>">
                    <div class="form-text">The job closes automatically after this date. Leave empty for no deadline.</div>
                </div>
                <div class="col-md-6">
                    <label class="pj-label" for="vacancies">Number of vacancies</label>
                    <input class="form-control pj-input" type="number" min="1" max="1000" id="vacancies" name="vacancies" value="<?= htmlspecialchars($old['vacancies']) ?>">
                    <div class="form-text">The job closes automatically when this many applicants are approved.</div>
                </div>

                <div class="col-12">
                    <label class="pj-label" for="description">Job description *</label>
                    <textarea class="form-control pj-input" id="description" name="description" rows="6" maxlength="5000" placeholder="What will this person do, and what should they bring?"><?= htmlspecialchars($old['description']) ?></textarea>
                </div>

                <div class="col-12">
                    <label class="pj-label" for="skills">Required skills *</label>
                    <input class="form-control pj-input" id="skills" name="skills" maxlength="500" placeholder="React, TypeScript, REST APIs (separate with commas)" value="<?= htmlspecialchars($old['skills']) ?>">
                    <div id="skillChips"></div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3 mt-4">
                <button type="submit" name="action" value="publish" class="sk-btn">Publish job</button>
                <button type="submit" name="action" value="draft" class="btn btn-outline-secondary" style="border-radius:10px;padding:10px 18px;font-weight:600;font-size:.9rem">Save draft</button>
                <span class="small text-muted">* Required to publish. A draft only needs a title and a category.</span>
            </div>
        </div>
    </div>

    <!-- ============ Side ============ -->
    <div class="col-xl-4">
        <div class="sk-card mb-3">
            <h2 class="h6 fw-bold mb-3">Before you publish</h2>
            <div class="pj-check" id="chk_title"><i class="bi bi-circle"></i> Use a specific, clear job title</div>
            <div class="pj-check" id="chk_salary"><i class="bi bi-circle"></i> Include a clear salary range</div>
            <div class="pj-check" id="chk_skills"><i class="bi bi-circle"></i> Describe skills, not assumptions</div>
            <div class="pj-check" id="chk_deadline"><i class="bi bi-circle"></i> Set a realistic application deadline</div>
        </div>

        <div class="pj-info mb-3">
            <strong>Publish or keep as a draft</strong><br>
            Publishing makes the job visible to seekers straight away. A draft stays private until you open it from Manage jobs.
        </div>

        <div class="sk-card">
            <h2 class="h6 fw-bold mb-2">How applications work</h2>
            <p class="small text-muted mb-2">Seekers apply with a CV and an optional cover letter.</p>
            <p class="small text-muted mb-0">
                The system suggests a category for each CV and shows whether it matches this job's field.
                These suggestions help you screen, and never accept or reject anyone automatically.
            </p>
        </div>
    </div>
</div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var $ = function (id) { return document.getElementById(id); };

    function skillsOf(v) {
        var seen = {}, out = [];
        v.split(',').forEach(function (s) {
            s = s.replace(/\s+/g, ' ').trim();
            if (s && !seen[s.toLowerCase()]) { seen[s.toLowerCase()] = 1; out.push(s); }
        });
        return out;
    }
    function setCheck(id, ok) {
        var el = $(id);
        el.classList.toggle('done', ok);
        el.querySelector('i').className = 'bi ' + (ok ? 'bi-check-circle-fill' : 'bi-circle');
    }
    function refresh() {
        var list = skillsOf($('skills').value);
        var chips = $('skillChips');
        chips.textContent = '';
        list.forEach(function (s) {
            var span = document.createElement('span');
            span.className = 'pj-chip';
            span.textContent = s;
            chips.appendChild(span);
        });
        setCheck('chk_title', $('title').value.trim().length >= 8);
        setCheck('chk_salary', $('salary_min').value !== '' && $('salary_max').value !== '');
        setCheck('chk_skills', list.length >= 3);
        setCheck('chk_deadline', $('deadline').value !== '');
    }
    ['title', 'salary_min', 'salary_max', 'skills', 'deadline'].forEach(function (id) {
        $(id).addEventListener('input', refresh);
        $(id).addEventListener('change', refresh);
    });
    refresh();
});
</script>