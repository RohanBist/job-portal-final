<?php
// frontend/edit-job.php  -  edit a job, or finish and publish a draft
// (rendered inside layout/employer-shell-header.php; no footer include needed here)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/job_rules.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db         = Database::instantiate();
$employerId = (int) $_SESSION['user']['id'];
$jobId      = (int) ($_GET['id'] ?? 0);
$found      = $db->select('jobs', '*', 'id = ? AND employer_id = ?', [$jobId, $employerId]);

if (!$found) {
    echo '<div class="alert alert-danger">Job not found, or you do not have permission to edit it. '
       . '<a href="main.php?page=manage-jobs" class="alert-link">Back to Manage jobs</a></div>';
    return;
}
$job     = $found[0];
$isDraft = $job->status === 'Draft';

if (empty($_SESSION['editjob_csrf'])) {
    $_SESSION['editjob_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['editjob_csrf'];

$categories = $db->select('job_categories', '*', '', [], 'ORDER BY name ASC') ?: [];
$validCategoryIds = array_map(fn($c) => (int) $c->id, $categories);

$workModes   = ['On-site', 'Hybrid', 'Remote'];
$jobTypes    = ['Full-time', 'Part-time', 'Internship', 'Freelance', 'Contract'];
$experiences = ['Fresher / no experience', 'Less than 1 year', '1-2 years', '3-5 years', '5+ years'];

// Current values from the database (column "salary" holds the minimum)
$old = [
    'title'       => $job->title,
    'category_id' => $job->category_id,
    'location'    => $job->location,
    'work_mode'   => $job->work_mode ?: ($job->type === 'Remote' ? 'Remote' : ''),
    'type'        => $job->type,
    'salary_min'  => $job->salary,
    'salary_max'  => $job->salary_max,
    'experience'  => $job->experience,
    'deadline'    => $job->deadline,
    'vacancies'   => $job->vacancies ?: 1,
    'description' => $job->description,
    'skills'      => $job->skills,
];
$old = array_map(fn($v) => (string) $v, $old);
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        $errors[] = 'Your session expired. Please try again.';
    }
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    $action    = $_POST['action'] ?? 'save';
    $saveDraft = $isDraft && $action !== 'publish';
    $publish   = $isDraft && $action === 'publish';

    if ($old['title'] === '' || mb_strlen($old['title']) > 255) { $errors[] = 'Job title is required (maximum 255 characters).'; }
    if (!in_array((int) $old['category_id'], $validCategoryIds, true)) { $errors[] = 'Please choose a job category.'; }
    if (mb_strlen($old['location']) > 100) { $errors[] = 'Location must be 100 characters or fewer.'; }
    if ($old['work_mode'] !== '' && !in_array($old['work_mode'], $workModes, true))     { $errors[] = 'Invalid work mode.'; }
    if ($old['type'] !== '' && !in_array($old['type'], $jobTypes, true))                { $errors[] = 'Please choose an employment type from the list.'; }
    if ($old['experience'] !== '' && !in_array($old['experience'], $experiences, true)) { $errors[] = 'Invalid experience level.'; }
    if (mb_strlen($old['description']) > 5000) { $errors[] = 'Description must be 5000 characters or fewer.'; }

    foreach (['salary_min' => 'Minimum salary', 'salary_max' => 'Maximum salary'] as $f => $label) {
        if ($old[$f] !== '' && !preg_match('/^\d{1,9}$/', $old[$f])) { $errors[] = $label . ' must be a whole number.'; }
    }
    if (ctype_digit($old['salary_min']) && ctype_digit($old['salary_max']) && (int) $old['salary_max'] < (int) $old['salary_min']) {
        $errors[] = 'Maximum salary cannot be lower than the minimum salary.';
    }

    // An unchanged past deadline is fine, except when publishing a draft
    if ($old['deadline'] !== '') {
        $dt = DateTime::createFromFormat('Y-m-d', $old['deadline']);
        $changed = $old['deadline'] !== (string) $job->deadline;
        if (!$dt || $dt->format('Y-m-d') !== $old['deadline'] || (($changed || $publish) && $old['deadline'] < job_today())) {
            $errors[] = 'The deadline must be a valid date, today or later.';
        }
    }
    if (!ctype_digit($old['vacancies']) || (int) $old['vacancies'] < 1 || (int) $old['vacancies'] > 1000) {
        $errors[] = 'Vacancies must be a whole number between 1 and 1000.';
    }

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

    if (!$saveDraft) {
        if ($old['location'] === '')   { $errors[] = 'Location is required (write "Remote" if it has no location).'; }
        if ($old['work_mode'] === '')  { $errors[] = 'Please choose a work mode.'; }
        if ($old['type'] === '')       { $errors[] = 'Please choose an employment type.'; }
        if ($old['experience'] === '') { $errors[] = 'Please choose the experience level.'; }
        if (mb_strlen($old['description']) < 30) { $errors[] = 'Please write a job description of at least 30 characters.'; }
        if (!$skillList)               { $errors[] = 'Please list at least one required skill.'; }
    }

    if (!$errors) {
        $data = [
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
            'deadline'    => $old['deadline'] !== '' ? $old['deadline'] : null,
            'vacancies'   => (int) $old['vacancies'],
        ];
        if ($publish) {
            $data['status']    = 'Open';
            $data['posted_at'] = date('Y-m-d H:i:s');
        }
        if ($db->update('jobs', $data, 'id = ? AND employer_id = ?', [$jobId, $employerId])) {
            if (!$isDraft) { reopen_job_if_possible($db, $jobId); }
            $result = $publish ? 'published' : ($saveDraft ? 'draft' : 'updated');
            header('Location: main.php?page=edit-job&id=' . $jobId . '&saved=' . $result);
            exit();
        }
        $errors[] = 'Could not save the job. Please try again.';
    }
}

$messages = [
    'published' => 'Your job is live.',
    'draft'     => 'Draft saved. It is not visible to job seekers yet.',
    'updated'   => 'Changes saved.',
];
$notice = $messages[$_GET['saved'] ?? ''] ?? null;
$statusLabel = ['Open' => 'Active', 'Draft' => 'Draft', 'Closed' => 'Closed'][$job->status] ?? $job->status;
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
        <h1 class="sk-h1"><?= $isDraft ? 'Finish your draft' : 'Edit job' ?></h1>
        <p class="sk-sub"><?= htmlspecialchars($job->title) ?></p>
    </div>
    <span class="sk-status pending"><?= htmlspecialchars($statusLabel) ?></span>
</div>

<?php if ($notice): ?>
    <div class="alert alert-success">
        <?= htmlspecialchars($notice) ?>
        <a href="main.php?page=manage-jobs" class="alert-link">Back to Manage jobs</a>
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
    <div class="col-xl-8">
        <div class="sk-card">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="pj-label" for="title">Job title *</label>
                    <input class="form-control pj-input" id="title" name="title" maxlength="255" value="<?= htmlspecialchars($old['title']) ?>">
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
                    <input class="form-control pj-input" id="location" name="location" maxlength="100" value="<?= htmlspecialchars($old['location']) ?>">
                </div>
                <?php foreach ([
                    ['work_mode', 'Work mode *', $workModes],
                    ['type', 'Employment type *', $jobTypes],
                ] as [$name, $label, $options]): ?>
                    <div class="col-md-4">
                        <label class="pj-label" for="<?= $name ?>"><?= $label ?></label>
                        <select class="form-select pj-input" id="<?= $name ?>" name="<?= $name ?>">
                            <option value="">Select</option>
                            <?php foreach ($options as $o): ?>
                                <option <?= $old[$name] === $o ? 'selected' : '' ?>><?= htmlspecialchars($o) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endforeach; ?>

                <div class="col-md-4">
                    <label class="pj-label" for="salary_min">Min salary (NPR / month)</label>
                    <input class="form-control pj-input" type="number" min="0" step="1" id="salary_min" name="salary_min" value="<?= htmlspecialchars($old['salary_min']) ?>">
                </div>
                <div class="col-md-4">
                    <label class="pj-label" for="salary_max">Max salary (NPR / month)</label>
                    <input class="form-control pj-input" type="number" min="0" step="1" id="salary_max" name="salary_max" value="<?= htmlspecialchars($old['salary_max']) ?>">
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
                    <input class="form-control pj-input" type="date" id="deadline" name="deadline" value="<?= htmlspecialchars($old['deadline']) ?>">
                    <div class="form-text">The job closes automatically after this date. Leave empty for no deadline.</div>
                </div>
                <div class="col-md-6">
                    <label class="pj-label" for="vacancies">Number of vacancies</label>
                    <input class="form-control pj-input" type="number" min="1" max="1000" id="vacancies" name="vacancies" value="<?= htmlspecialchars($old['vacancies']) ?>">
                    <div class="form-text">The job closes automatically when this many applicants are approved.</div>
                </div>

                <div class="col-12">
                    <label class="pj-label" for="description">Job description *</label>
                    <textarea class="form-control pj-input" id="description" name="description" rows="6" maxlength="5000"><?= htmlspecialchars($old['description']) ?></textarea>
                </div>

                <div class="col-12">
                    <label class="pj-label" for="skills">Required skills *</label>
                    <input class="form-control pj-input" id="skills" name="skills" maxlength="500" placeholder="Separate with commas" value="<?= htmlspecialchars($old['skills']) ?>">
                    <div id="skillChips"></div>
                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center gap-3 mt-4">
                <?php if ($isDraft): ?>
                    <button type="submit" name="action" value="publish" class="sk-btn">Publish job</button>
                    <button type="submit" name="action" value="draft" class="btn btn-outline-secondary">Save draft</button>
                <?php else: ?>
                    <button type="submit" name="action" value="save" class="sk-btn">Save changes</button>
                <?php endif; ?>
                <a href="main.php?page=manage-jobs" class="btn btn-link text-secondary">Cancel</a>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="sk-card mb-3">
            <h2 class="h6 fw-bold mb-3">Quality checklist</h2>
            <div class="pj-check" id="chk_title"><i class="bi bi-circle"></i> Use a specific, clear job title</div>
            <div class="pj-check" id="chk_salary"><i class="bi bi-circle"></i> Include a clear salary range</div>
            <div class="pj-check" id="chk_skills"><i class="bi bi-circle"></i> Describe skills, not assumptions</div>
            <div class="pj-check" id="chk_deadline"><i class="bi bi-circle"></i> Set a realistic application deadline</div>
        </div>
        <div class="pj-info">
            <strong><?= $isDraft ? 'This job is private' : 'Applications are kept' ?></strong><br>
            <?= $isDraft
                ? 'Job seekers cannot see it until you publish.'
                : 'Editing this job does not remove the applications already received.' ?>
        </div>
    </div>
</div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var $ = function (id) { return document.getElementById(id); };

    function refresh() {
        var seen = {}, list = [];
        $('skills').value.split(',').forEach(function (s) {
            s = s.replace(/\s+/g, ' ').trim();
            if (s && !seen[s.toLowerCase()]) { seen[s.toLowerCase()] = 1; list.push(s); }
        });
        $('skillChips').textContent = '';
        list.forEach(function (s) {
            var span = document.createElement('span');
            span.className = 'pj-chip';
            span.textContent = s;
            $('skillChips').appendChild(span);
        });
        var checks = {
            chk_title: $('title').value.trim().length >= 8,
            chk_salary: $('salary_min').value !== '' && $('salary_max').value !== '',
            chk_skills: list.length >= 3,
            chk_deadline: $('deadline').value !== ''
        };
        Object.keys(checks).forEach(function (id) {
            $(id).classList.toggle('done', checks[id]);
            $(id).querySelector('i').className = 'bi ' + (checks[id] ? 'bi-check-circle-fill' : 'bi-circle');
        });
    }
    $('jobForm').addEventListener('input', refresh);
    refresh();
});
</script>