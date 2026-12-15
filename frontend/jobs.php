<?php
// frontend/jobs.php
require_once $root . 'helpers/job_rules.php';

$db       = Database::instantiate();
$user     = $_SESSION['user'] ?? null;
$userType = $user['user_type'] ?? '';
$isSeeker = $userType === 'seeker';
$userId   = (int) ($user['id'] ?? 0);
$today    = (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d');
$e        = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

// ---- filters ----
$search   = is_string($_GET['search'] ?? null) ? trim($_GET['search']) : '';
$location = is_string($_GET['location'] ?? null) ? trim($_GET['location']) : '';
$category = (int) ($_GET['category'] ?? 0);
$sorts    = [
    'new'      => ['Newest first',   'j.posted_at DESC'],
    'old'      => ['Oldest first',   'j.posted_at ASC'],
    'deadline' => ['Deadline soon',  'j.deadline IS NULL, j.deadline ASC'],
    'salary'   => ['Highest salary', 'j.salary DESC'],
];
$sort = array_key_exists($_GET['sort'] ?? '', $sorts) ? $_GET['sort'] : 'new';

$conditions = ["j.status <> 'Draft'"];
$params     = [];
if ($search !== '')   { $conditions[] = '(j.title LIKE ? OR j.description LIKE ?)'; $params[] = "%$search%"; $params[] = "%$search%"; }
if ($location !== '') { $conditions[] = 'j.location LIKE ?'; $params[] = "%$location%"; }
if ($category > 0)    { $conditions[] = 'j.category_id = ?'; $params[] = $category; }
$where = implode(' AND ', $conditions);
$from  = 'jobs j LEFT JOIN job_categories c ON c.id = j.category_id';

// ---- paging ----
$perPage = 10;
$r       = $db->select($from, 'COUNT(*) AS n', $where, $params);
$total   = $r ? (int) $r[0]->n : 0;
$pages   = max(1, (int) ceil($total / $perPage));
$pageNo  = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset  = ($pageNo - 1) * $perPage;

$jobs = $db->select($from, 'j.*, c.name AS category_name', $where, $params,
    'ORDER BY ' . $sorts[$sort][1] . ' LIMIT ' . $perPage . ' OFFSET ' . $offset) ?: [];

$categories = $db->select('job_categories', '*', '', [], 'ORDER BY name ASC') ?: [];

// Jobs this seeker already applied to
$appliedIds = [];
if ($isSeeker) {
    foreach ($db->select('applications', 'job_id', 'user_id = ?', [$userId]) ?: [] as $a) {
        $appliedIds[(int) $a->job_id] = true;
    }
}

// ---- recommended: the seeker's CV field first, then fields of jobs applied to ----
$recommended = [];
$cvCategoryId = 0;
$cvCategoryName = '';
$isFiltered  = $search !== '' || $location !== '' || $category > 0;
if ($isSeeker && !$isFiltered && $pageNo === 1) {
    // Field of the default CV (else the latest CV prediction), mapped to a portal job category
    $pred = $db->select(
        'prediction_log pl LEFT JOIN user_cvs uc ON uc.cv_filename = pl.cv_filename AND uc.user_id = pl.user_id',
        'COALESCE(pl.confirmed_category, pl.predicted_category) AS cat',
        "pl.user_id = ? AND (pl.confirmed_category IS NOT NULL OR pl.match_level <> 'Low')",
        [$userId], 'ORDER BY uc.is_default DESC, pl.id DESC LIMIT 1');
    if ($pred && !empty($pred[0]->cat)) {
        $mapped = $db->select(
            'category_map m JOIN job_categories jc ON LOWER(jc.name) = LOWER(m.portal_category)',
            'jc.id, jc.name', 'm.model_category = ?', [strtoupper(trim($pred[0]->cat))], 'LIMIT 1');
        if ($mapped) {
            $cvCategoryId = (int) $mapped[0]->id;
            $cvCategoryName = $mapped[0]->name;
        }
    }

    $ids = $cvCategoryId ? [$cvCategoryId] : [];
    $cats = $db->select('applications a JOIN jobs j ON j.id = a.job_id', 'j.category_id, COUNT(*) AS n',
        'a.user_id = ? AND j.category_id IS NOT NULL', [$userId], 'GROUP BY j.category_id ORDER BY n DESC LIMIT 3') ?: [];
    foreach ($cats as $row) {
        $ids[] = (int) $row->category_id;
    }
    $ids = array_values(array_unique($ids));

    if ($ids) {
        $in = implode(',', array_fill(0, count($ids), '?'));
        $recommended = $db->select($from, 'j.*, c.name AS category_name',
            "j.status = 'Open' AND (j.deadline IS NULL OR j.deadline >= ?) AND j.category_id IN ($in)
             AND j.id NOT IN (SELECT job_id FROM applications WHERE user_id = ?)",
            array_merge([$today], $ids, [$userId, $cvCategoryId]),
            'ORDER BY (j.category_id = ?) DESC, j.posted_at DESC LIMIT 3') ?: [];
    }
}

$pageUrl = fn($p) => 'main.php?' . http_build_query(array_filter([
    'page' => 'jobs', 'search' => $search, 'location' => $location,
    'category' => $category ?: null, 'sort' => $sort !== 'new' ? $sort : null, 'p' => $p > 1 ? $p : null,
], fn($v) => $v !== null && $v !== ''));

function jobs_card($j, $e, $isSeeker, $userType, $appliedIds, $why = null)
{
    $statusClass = $j->status === 'Open' ? 'success' : ($j->status === 'Closed' ? 'danger' : 'secondary');
    ?>
    <div class="card job-card h-100">
        <div class="card-body p-3 d-flex flex-column">
            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                <h2 class="h6 card-title mb-0"><?= $e($j->title) ?></h2>
                <span class="badge bg-<?= $statusClass ?>"><?= $e(job_status_text($j)) ?></span>
            </div>
            <div class="small text-muted mb-2">
                <?php if (!empty($j->category_name)): ?><span class="badge bg-primary-subtle text-primary me-1"><?= $e($j->category_name) ?></span><?php endif; ?>
                <?php if (!empty($j->posted_by)): ?><span class="me-2"><i class="bi bi-person-circle me-1"></i><?= $e($j->posted_by) ?></span><?php endif; ?>
                <?php if (!empty($j->location)): ?><span class="me-2"><i class="bi bi-geo-alt me-1"></i><?= $e($j->location) ?></span><?php endif; ?>
                <?php if (!empty($j->type)): ?><span class="me-2"><i class="bi bi-clock me-1"></i><?= $e($j->type) ?></span><?php endif; ?>
                <?php if (!empty($j->deadline)): ?><span><i class="bi bi-hourglass-split me-1"></i>Apply by <?= date('M j, Y', strtotime($j->deadline)) ?></span><?php endif; ?>
            </div>
            <p class="job-description small text-muted mb-2"><?= $e(mb_strimwidth((string) $j->description, 0, 160, '...')) ?></p>
            <?php if ($why): ?><div class="small text-success mb-2"><i class="bi bi-stars me-1"></i><?= $e($why) ?></div><?php endif; ?>
            <div class="d-flex justify-content-between align-items-center mt-auto gap-2">
                <span class="fw-semibold small <?= !empty($j->salary) ? 'text-success' : 'text-muted' ?>">
                    <?= !empty($j->salary) ? 'Rs. ' . number_format($j->salary) : 'Salary: Negotiable' ?>
                </span>
                <div class="btn-group btn-group-sm">
                    <a href="main.php?page=job_details&id=<?= (int) $j->id ?>" class="btn btn-outline-primary">Details</a>
                    <?php if ($userType !== 'employer'): ?>
                        <?php if (isset($appliedIds[(int) $j->id])): ?>
                            <span class="btn btn-outline-success disabled">Applied</span>
                        <?php elseif (job_accepts_applications($j)): ?>
                            <a href="main.php?page=apply_job&id=<?= (int) $j->id ?>" class="btn btn-primary">Apply</a>
                        <?php else: ?>
                            <span class="btn btn-outline-secondary disabled">Closed</span>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    <?php
}
?>

<div class="container py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-baseline gap-2 mb-3">
        <h1 class="h3 mb-0">Browse jobs</h1>
        <span class="text-muted small"><?= $total ?> job<?= $total === 1 ? '' : 's' ?> found</span>
    </div>

    <form method="GET" action="main.php" class="card card-body p-3 mb-3 filter-bar">
        <input type="hidden" name="page" value="jobs">
        <div class="row g-2">
            <div class="col-md-4"><input type="text" class="form-control" name="search" placeholder="Job title or keywords" value="<?= $e($search) ?>"></div>
            <div class="col-6 col-md-2"><input type="text" class="form-control" name="location" placeholder="Location" value="<?= $e($location) ?>"></div>
            <div class="col-6 col-md-2">
                <select class="form-select" name="category" aria-label="Category">
                    <option value="">All categories</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat->id ?>" <?= $category === (int) $cat->id ? 'selected' : '' ?>><?= $e($cat->name) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select class="form-select" name="sort" aria-label="Sort by">
                    <?php foreach ($sorts as $key => $s): ?>
                        <option value="<?= $key ?>" <?= $sort === $key ? 'selected' : '' ?>><?= $e($s[0]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                <?php if ($isFiltered || $sort !== 'new'): ?><a href="main.php?page=jobs" class="btn btn-outline-secondary" title="Clear filters">&times;</a><?php endif; ?>
            </div>
        </div>
    </form>

    <?php if ($recommended): ?>
        <h2 class="h6 fw-bold mb-2"><i class="bi bi-stars text-warning me-1"></i>Recommended for you</h2>
        <div class="row row-cols-1 row-cols-lg-3 g-3 mb-4">
            <?php foreach ($recommended as $j): ?>
                <div class="col"><?php jobs_card($j, $e, $isSeeker, $userType, $appliedIds, (int) $j->category_id === $cvCategoryId ? 'Fits the field of your CV (' . $cvCategoryName . ')' : 'Similar to jobs you applied for in ' . $j->category_name); ?></div>
            <?php endforeach; ?>
        </div>
        <h2 class="h6 fw-bold mb-2">All jobs</h2>
    <?php endif; ?>

    <?php if (!$jobs): ?>
        <div class="alert alert-info">No jobs found. Try changing your search.</div>
    <?php else: ?>
        <div class="row row-cols-1 row-cols-lg-2 g-3">
            <?php foreach ($jobs as $j): ?>
                <div class="col"><?php jobs_card($j, $e, $isSeeker, $userType, $appliedIds); ?></div>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <nav class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-4" aria-label="Pages">
                <span class="small text-muted">Showing <?= $offset + 1 ?>-<?= $offset + count($jobs) ?> of <?= $total ?></span>
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $pageNo === 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= $e($pageUrl($pageNo - 1)) ?>">&lsaquo;</a></li>
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <li class="page-item <?= $i === $pageNo ? 'active' : '' ?>"><a class="page-link" href="<?= $e($pageUrl($i)) ?>"><?= $i ?></a></li>
                    <?php endfor; ?>
                    <li class="page-item <?= $pageNo === $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= $e($pageUrl($pageNo + 1)) ?>">&rsaquo;</a></li>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<style>
.job-card { border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: none; transition: box-shadow .2s, border-color .2s; }
.job-card:hover { transform: none; border-color: #c7d0f5; box-shadow: 0 6px 18px rgba(37,99,235,.10); }
.job-card .card-title { color: #2563eb; font-weight: 600; }
.job-card .badge { font-size: .7rem; padding: .35rem .6rem; }
.job-description { display: -webkit-box; -webkit-line-clamp: 2; line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.filter-bar { border: 1px solid #e5e7eb; border-radius: 12px; box-shadow: none; }
.filter-bar:hover { transform: none; box-shadow: none; }
</style>