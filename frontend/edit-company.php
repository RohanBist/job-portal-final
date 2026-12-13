<?php
// frontend/edit-company.php  -  employer edits their own company profile
// (rendered inside layout/employer-shell-header.php)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db         = Database::instantiate();
$employerId = (int) $_SESSION['user']['id'];

if (empty($_SESSION['company_csrf'])) {
    $_SESSION['company_csrf'] = bin2hex(random_bytes(32));
}

$rows    = $db->select('companies', '*', 'user_id = ?', [$employerId]);
$company = $rows ? $rows[0] : null;

$errors = [];
$values = [
    'name'        => $company->company_name ?? ($_SESSION['user']['username'] ?? ''),
    'poster_type' => $company->poster_type ?? 'company',
    'industry'    => $company->industry ?? '',
    'location'    => $company->location ?? '',
    'website'     => $company->website ?? '',
    'description' => $company->description ?? '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['company_csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = 'Invalid form token. Please reload the page and try again.';
    }
    foreach (array_keys($values) as $field) {
        $values[$field] = trim($_POST[$field] ?? '');
    }
    if ($values['name'] === '' || mb_strlen($values['name']) > 100) {
        $errors[] = 'Company name is required (maximum 100 characters).';
    }
    if (!in_array($values['poster_type'], ['company', 'individual'], true)) {
        $errors[] = 'Please choose whether you are posting as a company or an individual.';
    }
    if (mb_strlen($values['industry']) > 100) { $errors[] = 'Industry must be 100 characters or fewer.'; }
    if (mb_strlen($values['location']) > 150) { $errors[] = 'Location must be 150 characters or fewer.'; }
    if ($values['website'] !== '' && (mb_strlen($values['website']) > 255
        || !filter_var($values['website'], FILTER_VALIDATE_URL)
        || !preg_match('#^https?://#i', $values['website']))) {
        $errors[] = 'Website must be a valid URL starting with http:// or https://';
    }
    if (mb_strlen($values['description']) > 2000) { $errors[] = 'Description must be 2000 characters or fewer.'; }

    if (!$errors) {
        $data = ['company_name' => $values['name'], 'poster_type' => $values['poster_type']];
        foreach (['industry', 'location', 'website', 'description'] as $f) {
            $data[$f] = $values[$f] !== '' ? $values[$f] : null;
        }
        if ($company) {
            $db->update('companies', $data, 'user_id = ?', [$employerId]);
        } else {
            $db->insert('companies', ['user_id' => $employerId] + $data);
        }
        header('Location: main.php?page=edit-company&saved=1');
        exit();
    }
}
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<style>
.cp-label { font-size: .8rem; font-weight: 600; color: #374151; margin-bottom: 6px; }
.cp .form-control, .cp .form-select { border: 1px solid var(--sk-border); border-radius: 10px; padding: 10px 14px; font-size: .9rem; }
.cp-avatar { width: 64px; height: 64px; border-radius: 14px; background: var(--sk-primary); color: #fff; display: flex; align-items: center; justify-content: center; font-size: 1.6rem; font-weight: 700; margin-bottom: 14px; }
.cp-preview { overflow-wrap: anywhere; }
.cp-about { white-space: pre-line; max-height: 180px; overflow: auto; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1">Company profile</h1>
        <p class="sk-sub">Tell job seekers who they would be working with.</p>
    </div>
    <a href="main.php?page=company&id=<?= $employerId ?>" class="btn btn-outline-secondary">View public page</a>
</div>

<?php if (isset($_GET['saved'])): ?>
    <div class="alert alert-success">Company profile saved.</div>
<?php endif; ?>
<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="row g-4 cp">
    <div class="col-xl-8">
        <form method="post" class="sk-card">
            <input type="hidden" name="csrf" value="<?= $e($_SESSION['company_csrf']) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="cp-label" for="name">Company or display name *</label>
                    <input class="form-control" id="name" name="name" maxlength="100" required value="<?= $e($values['name']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="cp-label" for="poster_type">I am posting jobs as</label>
                    <select class="form-select" id="poster_type" name="poster_type">
                        <option value="company" <?= $values['poster_type'] === 'company' ? 'selected' : '' ?>>A company or organization</option>
                        <option value="individual" <?= $values['poster_type'] === 'individual' ? 'selected' : '' ?>>An individual</option>
                    </select>
                    <div class="form-text">Only companies appear in the public company directory.</div>
                </div>
                <div class="col-md-6">
                    <label class="cp-label" for="industry">Industry</label>
                    <input class="form-control" id="industry" name="industry" maxlength="100" placeholder="e.g. Travel and tourism" value="<?= $e($values['industry']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="cp-label" for="location">Location</label>
                    <input class="form-control" id="location" name="location" maxlength="150" placeholder="e.g. Kathmandu" value="<?= $e($values['location']) ?>">
                </div>
                <div class="col-12">
                    <label class="cp-label" for="website">Website</label>
                    <input class="form-control" type="url" id="website" name="website" maxlength="255" placeholder="https://example.com" value="<?= $e($values['website']) ?>">
                </div>
                <div class="col-12">
                    <label class="cp-label" for="description">About the company</label>
                    <textarea class="form-control" id="description" name="description" rows="7" maxlength="2000"><?= $e($values['description']) ?></textarea>
                    <div class="form-text">Maximum 2000 characters.</div>
                </div>
            </div>
            <button type="submit" class="sk-btn mt-4">Save profile</button>
        </form>
    </div>

    <div class="col-xl-4">
        <div class="sk-card cp-preview">
            <h2 class="h6 fw-bold mb-3">Preview</h2>
            <div class="cp-avatar" id="pvAvatar"></div>
            <div class="h5 fw-bold mb-1" id="pv_name"></div>
            <div class="small text-muted" id="pv_industry"></div>
            <div class="small text-muted" id="pv_location"></div>
            <div class="small text-primary mb-3" id="pv_website"></div>
            <div class="small cp-about" id="pv_description"></div>
        </div>
    </div>
</div>

<script>
(function () {
    function refresh() {
        ['name', 'industry', 'location', 'website', 'description'].forEach(function (f) {
            document.getElementById('pv_' + f).textContent = document.getElementById(f).value.trim();
        });
        document.getElementById('pvAvatar').textContent = document.getElementById('name').value.trim().charAt(0).toUpperCase();
    }
    document.querySelector('.cp form').addEventListener('input', refresh);
    refresh();
})();
</script>