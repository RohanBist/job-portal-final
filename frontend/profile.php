<?php
// frontend/profile.php  -  job seeker profile (rendered inside layout/seeker-header.php)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/resume_categories.php';
require_once $root . 'helpers/seeker_profile.php';

// Seekers only
if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'seeker') {
    header('Location: main.php?page=login');
    exit();
}

$db     = Database::instantiate();
$userId = (int) ($_SESSION['user_id'] ?? $_SESSION['user']['id']);

if (!defined('ALLOWED_CV_TYPES')) { define('ALLOWED_CV_TYPES', ['pdf', 'doc', 'docx']); }
if (!defined('MAX_CV_SIZE'))      { define('MAX_CV_SIZE', 2 * 1024 * 1024); }
if (!defined('CV_UPLOAD_DIR'))    { define('CV_UPLOAD_DIR', $root . 'uploads/cvs/'); }
if (!file_exists(CV_UPLOAD_DIR))  { mkdir(CV_UPLOAD_DIR, 0755, true); }

// ---------- CSRF + flash helpers ----------
if (empty($_SESSION['profile_csrf'])) {
    $_SESSION['profile_csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['profile_csrf'];

function prof_flash($type, $text)
{
    $_SESSION['profile_flash'] = ['type' => $type, 'text' => $text];
    header('Location: main.php?page=profile');
    exit();
}

function prof_valid_month($v)
{
    return (bool) preg_match('/^(19|20)\d{2}-(0[1-9]|1[0-2])$/', $v);
}

// ---------- current data (needed before handling POST) ----------
$userRows   = $db->select('users', '*', 'id = ?', [$userId]);
$user       = $userRows ? $userRows[0] : null;
$profileRow = $db->select('seeker_profiles', '*', 'user_id = ?', [$userId]);
$profileRow = $profileRow ? $profileRow[0] : null;

$form = [
    'full_name'     => $profileRow->full_name ?? '',
    'email'         => $user->email ?? '',
    'phone'         => $profileRow->phone ?? '',
    'location'      => $profileRow->location ?? '',
    'headline'      => $profileRow->headline ?? '',
    'portfolio_url' => $profileRow->portfolio_url ?? '',
];
$personalErrors = [];

// ---------- actions (all POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrf, $_POST['csrf'] ?? '')) {
        prof_flash('danger', 'Your session expired. Please try again.');
    }
    $action = $_POST['action'] ?? '';

    switch ($action) {

        case 'save_profile':
            foreach (array_keys($form) as $f) {
                $form[$f] = trim($_POST[$f] ?? '');
            }
            if (mb_strlen($form['full_name']) > 100) {
                $personalErrors[] = 'Full name must be 100 characters or fewer.';
            }
            if ($form['email'] === '' || mb_strlen($form['email']) > 100 || !filter_var($form['email'], FILTER_VALIDATE_EMAIL)) {
                $personalErrors[] = 'Please enter a valid email address.';
            } else {
                $dup = $db->select('users', 'id', 'email = ? AND id != ?', [$form['email'], $userId]);
                if ($dup) {
                    $personalErrors[] = 'That email address is already registered to another account.';
                }
            }
            if ($form['phone'] !== '' && !preg_match('/^\+?[0-9][0-9\s\-()]{5,19}$/', $form['phone'])) {
                $personalErrors[] = 'Phone number can only contain digits, spaces, + - ( ) and must be 6 to 20 characters.';
            }
            if (mb_strlen($form['location']) > 100) {
                $personalErrors[] = 'Location must be 100 characters or fewer.';
            }
            if (mb_strlen($form['headline']) > 150) {
                $personalErrors[] = 'Headline must be 150 characters or fewer.';
            }
            if ($form['portfolio_url'] !== '' &&
                (mb_strlen($form['portfolio_url']) > 255
                 || !filter_var($form['portfolio_url'], FILTER_VALIDATE_URL)
                 || !preg_match('#^https?://#i', $form['portfolio_url']))) {
                $personalErrors[] = 'Portfolio link must be a valid URL starting with http:// or https://';
            }

            if (!$personalErrors) {
                $db->update('users', ['email' => $form['email']], 'id = ?', [$userId]);
                $_SESSION['user']['email'] = $form['email'];

                $data = [
                    'full_name'     => $form['full_name'] !== '' ? $form['full_name'] : null,
                    'phone'         => $form['phone'] !== '' ? $form['phone'] : null,
                    'location'      => $form['location'] !== '' ? $form['location'] : null,
                    'headline'      => $form['headline'] !== '' ? $form['headline'] : null,
                    'portfolio_url' => $form['portfolio_url'] !== '' ? $form['portfolio_url'] : null,
                ];
                if ($profileRow) {
                    $db->update('seeker_profiles', $data, 'user_id = ?', [$userId]);
                } else {
                    $db->insert('seeker_profiles', ['user_id' => $userId] + $data);
                }
                prof_flash('success', 'Profile saved.');
            }
            break;

        case 'add_skill':
            $have = [];
            $existing = $db->select('seeker_skills', 'skill', 'user_id = ?', [$userId]);
            if (is_array($existing)) {
                foreach ($existing as $e) {
                    $have[] = mb_strtolower($e->skill);
                }
            }
            $added = 0;
            foreach (explode(',', $_POST['skills'] ?? '') as $s) {
                $s = trim(preg_replace('/\s+/', ' ', $s));
                if ($s === '' || mb_strlen($s) > 50) { continue; }
                if (count($have) >= 20) { break; }
                if (in_array(mb_strtolower($s), $have, true)) { continue; }
                $db->insert('seeker_skills', ['user_id' => $userId, 'skill' => $s]);
                $have[] = mb_strtolower($s);
                $added++;
            }
            if ($added > 0) {
                prof_flash('success', $added . ' skill' . ($added > 1 ? 's' : '') . ' added.');
            }
            prof_flash('warning', 'No skills added. They may be empty, duplicates, over 50 characters, or you have reached 20 skills.');
            break;

        case 'remove_skill':
            $db->delete('seeker_skills', 'id = ? AND user_id = ?', [(int) ($_POST['skill_id'] ?? 0), $userId]);
            prof_flash('success', 'Skill removed.');
            break;

        case 'save_experience':
            $id    = (int) ($_POST['entry_id'] ?? 0);
            $type  = in_array($_POST['entry_type'] ?? '', ['experience', 'education'], true) ? $_POST['entry_type'] : '';
            $title = trim($_POST['title'] ?? '');
            $org   = trim($_POST['organization'] ?? '');
            $desc  = trim($_POST['description'] ?? '');
            $start = trim($_POST['start_month'] ?? '');
            $end   = trim($_POST['end_month'] ?? '');
            $isCur = !empty($_POST['is_current']);

            $err = null;
            if ($type === '')                                    { $err = 'Choose experience or education.'; }
            elseif ($title === '' || mb_strlen($title) > 150)    { $err = 'Title is required (maximum 150 characters).'; }
            elseif (mb_strlen($org) > 150)                       { $err = 'Organization must be 150 characters or fewer.'; }
            elseif (mb_strlen($desc) > 1000)                     { $err = 'Description must be 1000 characters or fewer.'; }
            elseif (!prof_valid_month($start))                   { $err = 'Please choose a valid start month.'; }
            elseif (!$isCur && $end !== '' && !prof_valid_month($end)) { $err = 'Please choose a valid end month.'; }
            elseif (!$isCur && $end !== '' && $end < $start)     { $err = 'The end month cannot be before the start month.'; }
            if ($err) {
                prof_flash('danger', $err);
            }

            $data = [
                'entry_type'   => $type,
                'title'        => $title,
                'organization' => $org !== '' ? $org : null,
                'start_date'   => $start . '-01',
                'end_date'     => ($isCur || $end === '') ? null : $end . '-01',
                'is_current'   => $isCur ? 1 : 0,
                'description'  => $desc !== '' ? $desc : null,
            ];

            if ($id) {
                $own = $db->select('seeker_experience', 'id', 'id = ? AND user_id = ?', [$id, $userId]);
                if (!$own) {
                    prof_flash('danger', 'Entry not found.');
                }
                $db->update('seeker_experience', $data, 'id = ? AND user_id = ?', [$id, $userId]);
                prof_flash('success', 'Entry updated.');
            }
            $count = $db->select('seeker_experience', 'COUNT(*) AS c', 'user_id = ?', [$userId]);
            if ($count && (int) $count[0]->c >= 15) {
                prof_flash('warning', 'You can add up to 15 entries.');
            }
            $db->insert('seeker_experience', ['user_id' => $userId] + $data);
            prof_flash('success', 'Entry added.');
            break;

        case 'delete_experience':
            $db->delete('seeker_experience', 'id = ? AND user_id = ?', [(int) ($_POST['entry_id'] ?? 0), $userId]);
            prof_flash('success', 'Entry removed.');
            break;

        case 'upload_cv':
            if (empty($_FILES['cv']['name']) || $_FILES['cv']['error'] !== UPLOAD_ERR_OK) {
                prof_flash('danger', 'Please select a valid CV file to upload.');
            }
            $file = $_FILES['cv'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            if (!in_array($ext, ALLOWED_CV_TYPES, true)) {
                prof_flash('danger', 'Invalid file type. Please upload PDF, DOC or DOCX files only.');
            }
            if ($file['size'] > MAX_CV_SIZE) {
                prof_flash('danger', 'File is too large. Maximum size is 2MB.');
            }
            if (!is_uploaded_file($file['tmp_name'])) {
                prof_flash('danger', 'Invalid file upload.');
            }
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime  = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
            $allowedMimes = [
                'pdf'  => 'application/pdf',
                'doc'  => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];
            if (!in_array($mime, $allowedMimes, true)) {
                prof_flash('danger', 'Invalid file type detected. Please upload a valid PDF, DOC or DOCX file.');
            }

            $cvFilename  = uniqid('cv_', true) . '_' . $userId . '.' . $ext;
            $destination = CV_UPLOAD_DIR . $cvFilename;
            if (!move_uploaded_file($file['tmp_name'], $destination)) {
                prof_flash('danger', 'Failed to upload your CV. Please check server permissions and try again.');
            }
            $existing = $db->select('user_cvs', 'COUNT(*) AS c', 'user_id = ?', [$userId]);
            $isFirst  = !$existing || (int) $existing[0]->c === 0;
            $insert = $db->insert('user_cvs', [
                'user_id'          => $userId,
                'cv_filename'      => $cvFilename,
                'cv_original_name' => basename($file['name']),
                'is_default'       => $isFirst ? 1 : 0,
            ]);
            if (!$insert) {
                @unlink($destination);
                prof_flash('danger', 'Failed to save CV information. Please try again.');
            }
            prof_flash('success', 'CV uploaded successfully.');
            break;

        case 'set_default_cv':
            $cvId = (int) ($_POST['cv_id'] ?? 0);
            $own  = $db->select('user_cvs', 'id', 'id = ? AND user_id = ?', [$cvId, $userId]);
            if ($own) {
                $db->update('user_cvs', ['is_default' => 0], 'user_id = ?', [$userId]);
                $db->update('user_cvs', ['is_default' => 1], 'id = ? AND user_id = ?', [$cvId, $userId]);
                prof_flash('success', 'Default CV updated.');
            }
            prof_flash('danger', 'CV not found.');
            break;

        case 'delete_cv':
            $cvId = (int) ($_POST['cv_id'] ?? 0);
            $cv   = $db->select('user_cvs', '*', 'id = ? AND user_id = ?', [$cvId, $userId]);
            if (!$cv) {
                prof_flash('danger', 'CV not found.');
            }
            $cv = $cv[0];
            // Keep the file on disk if a submitted application still points to it,
            // otherwise the employer would lose access to the CV.
            $used = $db->select('applications', 'id', 'cv_filename = ?', [$cv->cv_filename]);
            if (!$used && file_exists(CV_UPLOAD_DIR . $cv->cv_filename)) {
                @unlink(CV_UPLOAD_DIR . $cv->cv_filename);
            }
            $db->delete('user_cvs', 'id = ? AND user_id = ?', [$cvId, $userId]);
            if ($cv->is_default) {
                $other = $db->select('user_cvs', '*', 'user_id = ?', [$userId], 'LIMIT 1');
                if ($other) {
                    $db->update('user_cvs', ['is_default' => 1], 'id = ?', [$other[0]->id]);
                }
            }
            prof_flash('success', 'CV removed.');
            break;
    }
}

// ---------- data for display ----------
$flash = $_SESSION['profile_flash'] ?? null;
unset($_SESSION['profile_flash']);

$skills = $db->select('seeker_skills', '*', 'user_id = ?', [$userId], 'ORDER BY id ASC');
$skills = is_array($skills) ? $skills : [];

$entries = $db->select('seeker_experience', '*', 'user_id = ?', [$userId],
    "ORDER BY entry_type ASC, COALESCE(end_date, '9999-12-31') DESC, start_date DESC");
$entries = is_array($entries) ? $entries : [];

$cvs = $db->select('user_cvs', '*', 'user_id = ?', [$userId], 'ORDER BY is_default DESC, uploaded_at DESC');
$cvs = is_array($cvs) ? $cvs : [];

$pred = $db->select('prediction_log', '*', "user_id = ? AND match_level IN ('High', 'Medium')", [$userId], 'ORDER BY id DESC LIMIT 1');
$pred = $pred ? $pred[0] : null;

$strength  = seeker_profile_strength($db, $userId);
$firstName = $form['full_name'] !== '' ? explode(' ', $form['full_name'])[0] : ($_SESSION['user']['username'] ?? '');

function prof_period($e)
{
    $s = date('M Y', strtotime($e->start_date));
    if ($e->is_current) {
        return $s . ' - Present';
    }
    return $e->end_date ? $s . ' - ' . date('M Y', strtotime($e->end_date)) : $s;
}
?>

<style>
.pf-label { font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
.pf-input { border: 1px solid var(--sk-border); border-radius: 10px; padding: 10px 14px; font-size: .9rem; }
.pf-input:focus { border-color: var(--sk-primary); box-shadow: 0 0 0 3px rgba(51,85,224,.12); }
.pf-tag { display: inline-flex; align-items: center; gap: 6px; background: #f1f3f6; color: #374151; border-radius: 6px; font-size: .78rem; font-weight: 500; padding: 5px 6px 5px 10px; margin: 0 6px 8px 0; }
.pf-tag button { border: 0; background: transparent; color: #9ca3af; padding: 0 2px; line-height: 1; }
.pf-tag button:hover { color: #e5484d; }
.pf-entry { padding: 14px 0; border-top: 1px solid var(--sk-border); }
.pf-entry:first-of-type { border-top: 0; padding-top: 4px; }
.pf-link { color: var(--sk-primary); font-size: .82rem; text-decoration: none; background: none; border: 0; padding: 0; font-weight: 500; }
.pf-link:hover { text-decoration: underline; }
.pf-link.danger { color: #c0392b; }
.pf-cv { border: 1px solid var(--sk-border); border-radius: 12px; padding: 12px; margin-bottom: 10px; }
.pf-cv .ico { width: 38px; height: 38px; border-radius: 8px; background: var(--sk-primary-soft); color: var(--sk-primary); display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.pf-group { font-size: .68rem; letter-spacing: .06em; text-transform: uppercase; color: var(--sk-muted); font-weight: 600; margin: 14px 0 2px; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1">My profile</h1>
        <p class="sk-sub">A clear picture of your experience, in your own words.</p>
    </div>
    <button type="submit" form="personalForm" class="sk-btn">Save changes</button>
</div>

<?php if ($flash): ?>
    <div class="alert alert-<?= htmlspecialchars($flash['type']) ?> alert-dismissible fade show">
        <?= htmlspecialchars($flash['text']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>
<?php if ($personalErrors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($personalErrors as $e): ?><li><?= htmlspecialchars($e) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="row g-4">
    <!-- ============ Left column ============ -->
    <div class="col-xl-8">

        <!-- Personal information -->
        <div class="sk-card mb-4">
            <h2 class="h6 fw-bold mb-3">Personal information</h2>
            <form method="post" id="personalForm" autocomplete="off">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="save_profile">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="pf-label" for="full_name">Full name</label>
                        <input class="form-control pf-input" id="full_name" name="full_name" maxlength="100" value="<?= htmlspecialchars($form['full_name']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="pf-label" for="email">Email address *</label>
                        <input class="form-control pf-input" type="email" id="email" name="email" maxlength="100" required value="<?= htmlspecialchars($form['email']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="pf-label" for="phone">Phone number</label>
                        <input class="form-control pf-input" id="phone" name="phone" maxlength="20" placeholder="+977 98XXXXXXXX" value="<?= htmlspecialchars($form['phone']) ?>">
                    </div>
                    <div class="col-md-6">
                        <label class="pf-label" for="location">Location</label>
                        <input class="form-control pf-input" id="location" name="location" maxlength="100" placeholder="Kathmandu, Nepal" value="<?= htmlspecialchars($form['location']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="pf-label" for="headline">Professional headline</label>
                        <input class="form-control pf-input" id="headline" name="headline" maxlength="150" placeholder="e.g. Frontend developer, React and TypeScript" value="<?= htmlspecialchars($form['headline']) ?>">
                    </div>
                    <div class="col-12">
                        <label class="pf-label" for="portfolio_url">Portfolio / LinkedIn</label>
                        <input class="form-control pf-input" type="url" id="portfolio_url" name="portfolio_url" maxlength="255" placeholder="https://" value="<?= htmlspecialchars($form['portfolio_url']) ?>">
                    </div>
                </div>
            </form>
            <div class="small text-muted mt-3">
                Your username is <strong><?= htmlspecialchars($_SESSION['user']['username'] ?? '') ?></strong>.
                To change your username, use <a href="main.php?page=edit_profile">account settings</a>.
                <a href="main.php?page=change-password">Change password</a>.
            </div>
        </div>

        <!-- Experience and education -->
        <div class="sk-card">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h2 class="h6 fw-bold mb-0">Experience and education</h2>
            </div>
            <?php if (!$entries): ?>
                <p class="small text-muted my-3">Add your work experience and education so employers can see your background.</p>
            <?php endif; ?>
            <?php $lastType = null; foreach ($entries as $e): ?>
                <?php if ($e->entry_type !== $lastType): $lastType = $e->entry_type; ?>
                    <div class="pf-group"><?= $e->entry_type === 'experience' ? 'Experience' : 'Education' ?></div>
                <?php endif; ?>
                <div class="pf-entry">
                    <div class="d-flex justify-content-between">
                        <div class="fw-semibold small"><?= htmlspecialchars($e->title) ?></div>
                        <button type="button" class="pf-link js-edit-entry"
                            data-id="<?= (int) $e->id ?>"
                            data-type="<?= htmlspecialchars($e->entry_type) ?>"
                            data-title="<?= htmlspecialchars($e->title) ?>"
                            data-org="<?= htmlspecialchars($e->organization ?? '') ?>"
                            data-start="<?= htmlspecialchars(date('Y-m', strtotime($e->start_date))) ?>"
                            data-end="<?= $e->end_date ? htmlspecialchars(date('Y-m', strtotime($e->end_date))) : '' ?>"
                            data-current="<?= (int) $e->is_current ?>"
                            data-desc="<?= htmlspecialchars($e->description ?? '') ?>">Edit</button>
                    </div>
                    <div class="small text-muted"><?= htmlspecialchars(($e->organization ? $e->organization . ' · ' : '') . prof_period($e)) ?></div>
                    <?php if (!empty($e->description)): ?>
                        <div class="small mt-1" style="white-space: pre-wrap;"><?= htmlspecialchars($e->description) ?></div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <button type="button" class="pf-link mt-2 js-add-entry">+ Add experience or education</button>
        </div>
    </div>

    <!-- ============ Right column ============ -->
    <div class="col-xl-4">

        <!-- Profile strength -->
        <div class="sk-card mb-3">
            <h2 class="h6 fw-bold mb-3">Profile strength</h2>
            <div class="d-flex justify-content-between small">
                <span><?= $strength['percent'] >= 70 ? 'Looking good, ' . htmlspecialchars($firstName) : 'Let\'s build your profile' ?></span>
                <span class="fw-semibold" style="color:var(--sk-primary)"><?= (int) $strength['percent'] ?>%</span>
            </div>
            <div class="sk-progress"><div style="width: <?= (int) $strength['percent'] ?>%"></div></div>
            <div class="small text-muted">
                <?= $strength['missing'] ? 'Add ' . htmlspecialchars($strength['missing'][0]) . ' to strengthen your profile.' : 'Your profile is complete.' ?>
            </div>
        </div>

        <!-- Skills and career category -->
        <div class="sk-card mb-3">
            <h2 class="h6 fw-bold mb-3">Skills and career category</h2>
            <div>
                <?php foreach ($skills as $s): ?>
                    <span class="pf-tag"><?= htmlspecialchars($s->skill) ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Remove this skill?')">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="remove_skill">
                            <input type="hidden" name="skill_id" value="<?= (int) $s->id ?>">
                            <button type="submit" aria-label="Remove <?= htmlspecialchars($s->skill) ?>"><i class="bi bi-x"></i></button>
                        </form>
                    </span>
                <?php endforeach; ?>
                <?php if (!$skills): ?><div class="small text-muted mb-2">No skills yet.</div><?php endif; ?>
            </div>
            <form method="post" class="d-flex gap-2 mt-2">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="add_skill">
                <input class="form-control pf-input form-control-sm" name="skills" maxlength="200" placeholder="Add skills, separated by commas">
                <button class="btn btn-outline-primary btn-sm" type="submit">Add</button>
            </form>
            <hr>
            <div class="small fw-semibold">Resume category</div>
            <?php if ($pred): ?>
                <div class="mt-1"><span class="sk-status approved"><?= htmlspecialchars(pretty_category($pred->predicted_category)) ?></span></div>
                <div class="small text-muted mt-2">Suggested from your resume on <?= date('M j, Y', strtotime($pred->predicted_at)) ?>. It never affects your applications.</div>
            <?php else: ?>
                <div class="small text-muted mt-1">Appears after you apply to a job with your CV.</div>
            <?php endif; ?>
        </div>

        <!-- Resume and privacy -->
        <div class="sk-card">
            <h2 class="h6 fw-bold mb-3">Resume and privacy</h2>
            <?php foreach ($cvs as $cv): ?>
                <?php $path = CV_UPLOAD_DIR . $cv->cv_filename; $kb = file_exists($path) ? round(filesize($path) / 1024) : null; ?>
                <div class="pf-cv">
                    <div class="d-flex gap-3">
                        <div class="ico"><i class="bi bi-file-earmark-text"></i></div>
                        <div class="flex-grow-1" style="min-width:0">
                            <div class="fw-semibold small text-truncate"><?= htmlspecialchars($cv->cv_original_name) ?></div>
                            <div class="small text-muted"><?= $kb !== null ? $kb . ' KB · ' : '' ?>Uploaded <?= date('M j, Y', strtotime($cv->uploaded_at)) ?></div>
                        </div>
                        <?php if ($cv->is_default): ?><span class="sk-status approved align-self-start">Default</span><?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-3 mt-2">
                        <a class="pf-link" href="main.php?page=download-cv&filename=<?= urlencode($cv->cv_filename) ?>&view=1">Preview</a>
                        <a class="pf-link" href="main.php?page=download-cv&filename=<?= urlencode($cv->cv_filename) ?>">Download</a>
                        <?php if (!$cv->is_default): ?>
                            <form method="post" class="d-inline">
                                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                                <input type="hidden" name="action" value="set_default_cv">
                                <input type="hidden" name="cv_id" value="<?= (int) $cv->id ?>">
                                <button class="pf-link" type="submit">Make default</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" class="d-inline" onsubmit="return confirm('Remove this CV?')">
                            <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                            <input type="hidden" name="action" value="delete_cv">
                            <input type="hidden" name="cv_id" value="<?= (int) $cv->id ?>">
                            <button class="pf-link danger" type="submit">Remove</button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if (!$cvs): ?><p class="small text-muted">You have not uploaded a CV yet.</p><?php endif; ?>

            <form method="post" enctype="multipart/form-data" class="mt-3">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                <input type="hidden" name="action" value="upload_cv">
                <label class="pf-label" for="cv"><?= $cvs ? 'Upload another CV' : 'Upload your CV' ?></label>
                <input type="file" class="form-control form-control-sm" id="cv" name="cv" accept=".pdf,.doc,.docx" required>
                <div class="form-text">PDF, DOC or DOCX, up to 2MB.</div>
                <button class="btn btn-outline-primary btn-sm mt-2" type="submit">Upload</button>
            </form>
            <p class="small text-muted mt-3 mb-0">
                Employers can open your CV only when you apply to one of their jobs. Your contact details are not shown in any public listing.
            </p>
        </div>
    </div>
</div>

<!-- Experience / education modal -->
<div class="modal fade" id="entryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="entryModalTitle">Add experience or education</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form method="post" id="entryForm">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="save_experience">
                    <input type="hidden" name="entry_id" id="entry_id" value="0">
                    <div class="mb-3">
                        <label class="pf-label" for="entry_type">Type</label>
                        <select class="form-select pf-input" name="entry_type" id="entry_type">
                            <option value="experience">Experience</option>
                            <option value="education">Education</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="pf-label" for="entry_title">Role or degree *</label>
                        <input class="form-control pf-input" name="title" id="entry_title" maxlength="150" required>
                    </div>
                    <div class="mb-3">
                        <label class="pf-label" for="entry_org">Company or institution</label>
                        <input class="form-control pf-input" name="organization" id="entry_org" maxlength="150">
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="pf-label" for="entry_start">Start *</label>
                            <input type="month" class="form-control pf-input" name="start_month" id="entry_start" required>
                        </div>
                        <div class="col-6">
                            <label class="pf-label" for="entry_end">End</label>
                            <input type="month" class="form-control pf-input" name="end_month" id="entry_end">
                        </div>
                    </div>
                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" name="is_current" id="entry_current" value="1">
                        <label class="form-check-label small" for="entry_current">I currently work or study here</label>
                    </div>
                    <div class="mb-3">
                        <label class="pf-label" for="entry_desc">Description</label>
                        <textarea class="form-control pf-input" name="description" id="entry_desc" rows="3" maxlength="1000"></textarea>
                    </div>
                    <button type="submit" class="sk-btn">Save</button>
                </form>
            </div>
            <div class="modal-footer justify-content-between">
                <form method="post" id="entryDeleteForm" class="d-none" onsubmit="return confirm('Remove this entry?')">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf) ?>">
                    <input type="hidden" name="action" value="delete_experience">
                    <input type="hidden" name="entry_id" id="entry_delete_id" value="0">
                    <button type="submit" class="pf-link danger">Delete this entry</button>
                </form>
                <button type="button" class="btn btn-light btn-sm ms-auto" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var modalEl = document.getElementById('entryModal');
    var modal = new bootstrap.Modal(modalEl);
    var f = {
        id: document.getElementById('entry_id'), type: document.getElementById('entry_type'),
        title: document.getElementById('entry_title'), org: document.getElementById('entry_org'),
        start: document.getElementById('entry_start'), end: document.getElementById('entry_end'),
        cur: document.getElementById('entry_current'), desc: document.getElementById('entry_desc')
    };
    var delForm = document.getElementById('entryDeleteForm');
    var delId = document.getElementById('entry_delete_id');

    function syncEnd() { f.end.disabled = f.cur.checked; if (f.cur.checked) { f.end.value = ''; } }
    f.cur.addEventListener('change', syncEnd);

    function open(data) {
        document.getElementById('entryModalTitle').textContent = data ? 'Edit entry' : 'Add experience or education';
        f.id.value    = data ? data.id : 0;
        f.type.value  = data ? data.type : 'experience';
        f.title.value = data ? data.title : '';
        f.org.value   = data ? data.org : '';
        f.start.value = data ? data.start : '';
        f.end.value   = data ? data.end : '';
        f.cur.checked = data ? data.current === '1' : false;
        f.desc.value  = data ? data.desc : '';
        delId.value   = data ? data.id : 0;
        delForm.classList.toggle('d-none', !data);
        syncEnd();
        modal.show();
    }

    document.querySelectorAll('.js-add-entry').forEach(function (b) { b.addEventListener('click', function () { open(null); }); });
    document.querySelectorAll('.js-edit-entry').forEach(function (b) {
        b.addEventListener('click', function () {
            open({ id: b.dataset.id, type: b.dataset.type, title: b.dataset.title, org: b.dataset.org,
                   start: b.dataset.start, end: b.dataset.end, current: b.dataset.current, desc: b.dataset.desc });
        });
    });
});
</script>