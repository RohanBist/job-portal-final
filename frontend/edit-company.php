<?php
// frontend/edit-company.php  -  employer edits their own company profile
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Employers only
if (!isset($_SESSION['user']) || ($_SESSION['user']['user_type'] ?? '') !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db         = Database::instantiate();
$employerId = (int) $_SESSION['user']['id'];

// CSRF token for this form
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
    $token = $_POST['csrf'] ?? '';
    if (!hash_equals($_SESSION['company_csrf'], $token)) {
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
    if (mb_strlen($values['industry']) > 100) {
        $errors[] = 'Industry must be 100 characters or fewer.';
    }
    if (mb_strlen($values['location']) > 150) {
        $errors[] = 'Location must be 150 characters or fewer.';
    }
    if ($values['website'] !== '') {
        if (mb_strlen($values['website']) > 255
            || !filter_var($values['website'], FILTER_VALIDATE_URL)
            || !preg_match('#^https?://#i', $values['website'])) {
            $errors[] = 'Website must be a valid URL starting with http:// or https://';
        }
    }
    if (mb_strlen($values['description']) > 2000) {
        $errors[] = 'Description must be 2000 characters or fewer.';
    }

    if (!$errors) {
        $data = [
            'company_name' => $values['name'],
            'poster_type'  => $values['poster_type'],
            'industry'    => $values['industry'] !== '' ? $values['industry'] : null,
            'location'    => $values['location'] !== '' ? $values['location'] : null,
            'website'     => $values['website'] !== '' ? $values['website'] : null,
            'description' => $values['description'] !== '' ? $values['description'] : null,
        ];

        if ($company) {
            $db->update('companies', $data, 'user_id = ?', [$employerId]);
        } else {
            $db->insert('companies', ['user_id' => $employerId] + $data);
        }

        header('Location: main.php?page=edit-company&saved=1');
        exit();
    }
}
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Company Profile</h3>
                <a href="main.php?page=company&id=<?= $employerId ?>" class="btn btn-outline-secondary">View Public Page</a>
            </div>

            <?php if (isset($_GET['saved'])): ?>
                <div class="alert alert-success">Company profile saved.</div>
            <?php endif; ?>

            <?php if ($errors): ?>
                <div class="alert alert-danger">
                    <ul class="mb-0">
                        <?php foreach ($errors as $e): ?>
                            <li><?= htmlspecialchars($e) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="post">
                        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['company_csrf']) ?>">

                        <div class="mb-3">
                            <label class="form-label" for="poster_type">I am posting jobs as</label>
                            <select class="form-select" id="poster_type" name="poster_type">
                                <option value="company" <?= $values['poster_type'] === 'company' ? 'selected' : '' ?>>A company / organization</option>
                                <option value="individual" <?= $values['poster_type'] === 'individual' ? 'selected' : '' ?>>An individual (e.g. freelance work)</option>
                            </select>
                            <div class="form-text">Companies are listed in the public company directory. Individuals are not.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="name">Company / display name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="name" name="name" maxlength="100" required
                                   value="<?= htmlspecialchars($values['name']) ?>">
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="industry">Industry</label>
                                <input type="text" class="form-control" id="industry" name="industry" maxlength="100"
                                       placeholder="e.g. Travel &amp; Tourism"
                                       value="<?= htmlspecialchars($values['industry']) ?>">
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label" for="location">Location</label>
                                <input type="text" class="form-control" id="location" name="location" maxlength="150"
                                       placeholder="e.g. Kathmandu"
                                       value="<?= htmlspecialchars($values['location']) ?>">
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label" for="website">Website</label>
                            <input type="url" class="form-control" id="website" name="website" maxlength="255"
                                   placeholder="https://example.com"
                                   value="<?= htmlspecialchars($values['website']) ?>">
                        </div>

                        <div class="mb-4">
                            <label class="form-label" for="description">About the company</label>
                            <textarea class="form-control" id="description" name="description" rows="6" maxlength="2000"><?= htmlspecialchars($values['description']) ?></textarea>
                            <div class="form-text">Maximum 2000 characters.</div>
                        </div>

                        <button type="submit" class="btn btn-primary">Save Company Profile</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>