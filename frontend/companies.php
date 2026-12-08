<?php
// frontend/companies.php  -  public company directory
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

$db = Database::instantiate();
$q  = trim($_GET['q'] ?? '');

$where  = "u.user_type = 'employer' AND COALESCE(c.poster_type, 'company') = 'company'";
$params = [];
if ($q !== '') {
    $where .= " AND (COALESCE(c.company_name, u.username) LIKE ? OR c.industry LIKE ? OR c.location LIKE ?)";
    $like   = '%' . $q . '%';
    $params = [$like, $like, $like];
}

$companies = $db->select(
    'users u LEFT JOIN companies c ON c.user_id = u.id',
    "u.id, COALESCE(c.company_name, u.username) AS name, c.industry, c.location, c.description,
     (SELECT COUNT(*) FROM jobs j WHERE j.employer_id = u.id AND j.status = 'Open') AS open_jobs",
    $where,
    $params,
    'ORDER BY open_jobs DESC, name ASC'
);
if (!is_array($companies)) {
    $companies = [];
}
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Companies</h2>
        <a href="main.php?page=jobs" class="btn btn-outline-primary">Browse All Jobs</a>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="main.php" class="row g-3">
                <input type="hidden" name="page" value="companies">
                <div class="col-md-10">
                    <input type="text" class="form-control" name="q"
                           placeholder="Search by company name, industry or location"
                           value="<?= htmlspecialchars($q) ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$companies): ?>
        <div class="alert alert-info">No companies found.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($companies as $c): ?>
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100 company-card">
                        <div class="card-body">
                            <div class="d-flex align-items-center mb-3">
                                <div class="company-avatar me-3">
                                    <?= htmlspecialchars(strtoupper(mb_substr($c->name, 0, 1))) ?>
                                </div>
                                <div>
                                    <h5 class="mb-0">
                                        <a href="main.php?page=company&id=<?= (int) $c->id ?>" class="text-decoration-none">
                                            <?= htmlspecialchars($c->name) ?>
                                        </a>
                                    </h5>
                                    <?php if (!empty($c->industry)): ?>
                                        <small class="text-muted"><?= htmlspecialchars($c->industry) ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <?php if (!empty($c->location)): ?>
                                <p class="text-muted mb-2">
                                    <i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($c->location) ?>
                                </p>
                            <?php endif; ?>

                            <?php if (!empty($c->description)): ?>
                                <p class="text-muted small mb-3">
                                    <?= htmlspecialchars(mb_strimwidth($c->description, 0, 140, '...')) ?>
                                </p>
                            <?php endif; ?>

                            <div class="d-flex justify-content-between align-items-center">
                                <span class="badge bg-<?= $c->open_jobs > 0 ? 'success' : 'secondary' ?>">
                                    <?= (int) $c->open_jobs ?> open job<?= $c->open_jobs == 1 ? '' : 's' ?>
                                </span>
                                <a href="main.php?page=company&id=<?= (int) $c->id ?>" class="btn btn-sm btn-outline-primary">
                                    View Company
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.company-card { border: none; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); transition: transform .3s, box-shadow .3s; }
.company-card:hover { transform: translateY(-5px); box-shadow: 0 8px 25px rgba(0,0,0,0.15); }
.company-avatar { width: 48px; height: 48px; border-radius: 10px; background: #2563eb; color: #fff;
                  display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 1.3rem; }
</style>