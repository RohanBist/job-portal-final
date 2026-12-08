<?php
// frontend/company.php  -  one company's profile and its jobs (company-wise jobs)
// URL: main.php?page=company&id=<employer user id>
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

$db = Database::instantiate();
$id = (int) ($_GET['id'] ?? 0);

$rows = $db->select(
    'users u LEFT JOIN companies c ON c.user_id = u.id',
    'u.id, COALESCE(c.company_name, u.username) AS name, c.poster_type, c.industry, c.location, c.website, c.description',
    "u.id = ? AND u.user_type = 'employer'",
    [$id]
);

if (!$rows) {
    echo '<div class="container py-5"><div class="alert alert-warning">Company not found.</div>
          <a href="main.php?page=companies" class="btn btn-primary">Back to Companies</a></div>';
    return;
}
$company = $rows[0];

$jobs = $db->select(
    'jobs j LEFT JOIN job_categories jc ON jc.id = j.category_id',
    'j.*, jc.name AS category_name',
    'j.employer_id = ?',
    [$id],
    "ORDER BY (j.status = 'Open') DESC, j.posted_at DESC"
);
if (!is_array($jobs)) {
    $jobs = [];
}

$openCount = 0;
foreach ($jobs as $j) {
    if ($j->status === 'Open') {
        $openCount++;
    }
}

// Only show the website link when it is a real http(s) URL
$website = (!empty($company->website) && preg_match('#^https?://#i', $company->website)) ? $company->website : null;

$isOwner = isset($_SESSION['user']) && (int) $_SESSION['user']['id'] === (int) $company->id;
?>

<div class="container py-5">
    <a href="main.php?page=companies" class="btn btn-outline-secondary mb-4">
        <i class="bi bi-arrow-left"></i> All Companies
    </a>

    <div class="card shadow-sm mb-4">
        <div class="card-body">
            <div class="d-flex align-items-start">
                <div class="company-avatar me-3">
                    <?= htmlspecialchars(strtoupper(mb_substr($company->name, 0, 1))) ?>
                </div>
                <div class="flex-grow-1">
                    <h3 class="mb-1">
                        <?= htmlspecialchars($company->name) ?>
                        <?php if (($company->poster_type ?? 'company') === 'individual'): ?>
                            <span class="badge bg-secondary fs-6 align-middle">Individual</span>
                        <?php endif; ?>
                    </h3>
                    <div class="text-muted mb-2">
                        <?php if (!empty($company->industry)): ?>
                            <span class="me-3"><i class="bi bi-briefcase me-1"></i><?= htmlspecialchars($company->industry) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($company->location)): ?>
                            <span class="me-3"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($company->location) ?></span>
                        <?php endif; ?>
                        <?php if ($website): ?>
                            <a href="<?= htmlspecialchars($website) ?>" target="_blank" rel="noopener noreferrer">
                                <i class="bi bi-globe me-1"></i>Website
                            </a>
                        <?php endif; ?>
                    </div>
                    <span class="badge bg-<?= $openCount > 0 ? 'success' : 'secondary' ?>">
                        <?= $openCount ?> open job<?= $openCount === 1 ? '' : 's' ?>
                    </span>
                </div>
                <?php if ($isOwner): ?>
                    <a href="main.php?page=edit-company" class="btn btn-sm btn-outline-primary">Edit Company Profile</a>
                <?php endif; ?>
            </div>

            <?php if (!empty($company->description)): ?>
                <hr>
                <p class="mb-0"><?= nl2br(htmlspecialchars($company->description)) ?></p>
            <?php endif; ?>
        </div>
    </div>

    <h4 class="mb-3">Jobs by <?= htmlspecialchars($company->name) ?></h4>

    <?php if (!$jobs): ?>
        <div class="alert alert-info">This company has not posted any jobs yet.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($jobs as $j): ?>
                <div class="col-md-6">
                    <div class="card h-100 job-card">
                        <div class="card-body">
                            <h5 class="card-title mb-2"><?= htmlspecialchars($j->title) ?></h5>
                            <span class="badge bg-primary mb-2"><?= htmlspecialchars($j->category_name ?? 'Uncategorized') ?></span>
                            <span class="badge bg-<?= $j->status === 'Open' ? 'success' : ($j->status === 'Closed' ? 'danger' : 'secondary') ?> mb-2 ms-1">
                               <?= htmlspecialchars(job_status_text($j)) ?>
                            </span>

                            <div class="text-muted mb-3">
                                <?php if (!empty($j->location)): ?>
                                    <span class="me-3"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($j->location) ?></span>
                                <?php endif; ?>
                                <?php if (!empty($j->type)): ?>
                                    <span><i class="bi bi-clock me-1"></i><?= htmlspecialchars($j->type) ?></span>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold text-success">
                                    <?= (!empty($j->salary) && is_numeric($j->salary)) ? 'Rs. ' . number_format($j->salary) : 'Salary: Negotiable' ?>
                                </span>
                                <div class="btn-group">
                                    <a href="main.php?page=job_details&id=<?= (int) $j->id ?>" class="btn btn-sm btn-outline-primary">Details</a>
                                    <?php if ($j->status === 'Open'): ?>
                                        <a href="main.php?page=apply_job&id=<?= (int) $j->id ?>" class="btn btn-sm btn-primary">Apply</a>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <small class="text-muted d-block mt-3">
                                <i class="bi bi-calendar me-1"></i>Posted: <?= date('M j, Y', strtotime($j->posted_at)) ?>
                            </small>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.company-avatar { width: 64px; height: 64px; border-radius: 12px; background: #2563eb; color: #fff;
                  display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.8rem; flex-shrink: 0; }
.job-card { border: none; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
.card-title { color: #2563eb; font-weight: 600; }
</style>