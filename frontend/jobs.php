<?php
// frontend/jobs.php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

$db = Database::instantiate();

// Get search parameters
$search = $_GET['search'] ?? '';
$location = $_GET['location'] ?? '';
$category = $_GET['category'] ?? '';

// Build query conditions
// Build query conditions
$conditions = [];
$params = [];
$conditions[] = "status <> 'Draft'";
if (!empty($search)) {
    $conditions[] = "(title LIKE ? OR description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($location)) {
    $conditions[] = "location LIKE ?";
    $params[] = "%$location%";
}

if (!empty($category)) {
    $conditions[] = "category_id = ?";
    $params[] = $category;
}

// Build the WHERE clause conditions (without the "WHERE" keyword)
$whereConditions = !empty($conditions) ? implode(' AND ', $conditions) : '';
$jobs = $db->select('jobs', '*', $whereConditions, $params, 'ORDER BY posted_at DESC');

// Get categories for filter dropdown
$categories = $db->select('job_categories', '*', '', [], 'ORDER BY name ASC');
?>

<div class="container py-5">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2>Browse Jobs</h2>
        <a href="main.php?page=home" class="btn btn-outline-primary">← Back to Home</a>
    </div>

    <!-- Search Filter Form -->
    <div class="card mb-4">
        <div class="card-body">
            <form method="GET" action="main.php?page=jobs" class="row g-3">
                <input type="hidden" name="page" value="jobs">
                <div class="col-md-4">
                    <input type="text" class="form-control" name="search" placeholder="Job title or keywords" value="<?= htmlspecialchars($search) ?>">
                </div>
                <div class="col-md-3">
                    <input type="text" class="form-control" name="location" placeholder="Location" value="<?= htmlspecialchars($location) ?>">
                </div>
                <div class="col-md-3">
                    <select class="form-select" name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat->id ?>" <?= ($category == $cat->id) ? 'selected' : '' ?>>
                                <?= htmlspecialchars($cat->name) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Search</button>
                </div>
            </form>
        </div>
    </div>

    <?php if (!$jobs): ?>
        <div class="alert alert-info">No jobs found. Try adjusting your search criteria.</div>
    <?php else: ?>
        <div class="row g-4">
            <?php foreach ($jobs as $j): 
                // Get category name for this job - FIXED: use select instead of selectOne
                $categoryResult = $db->select('job_categories', 'name', 'id = ?', [$j->category_id]);
                $categoryName = $categoryResult ? $categoryResult[0]->name : 'Uncategorized';
            ?>
            <div class="col-md-6">
                <div class="card h-100 job-card">
                    <div class="card-body">
                        <h5 class="card-title mb-2"><?= htmlspecialchars($j->title) ?></h5>
                        
                        <!-- Category Badge -->
                        <span class="badge bg-primary mb-3"><?= htmlspecialchars($categoryName) ?></span>
                        <!-- Status Badge -->
<span class="badge bg-<?= $j->status === 'Open' ? 'success' : ($j->status === 'Closed' ? 'danger' : 'secondary') ?> ms-2">
    <?= htmlspecialchars(job_status_text($j)) ?>
</span>
                        <div class="d-flex flex-wrap align-items-center mb-2 text-muted">
                            <!-- Posted by with person icon -->
                            <span class="me-3"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($j->posted_by) ?></span>
                            
                            <!-- Location -->
                            <?php if (!empty($j->location)): ?>
                                <span class="me-3"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($j->location) ?></span>
                            <?php endif; ?>
                            
                            <!-- Job Type -->
                            <?php if (!empty($j->type)): ?>
                                <span><i class="bi bi-clock me-1"></i><?= htmlspecialchars($j->type) ?></span>
                            <?php endif; ?>
                        </div>
                        <!--job closing-->
                        <?php if (!empty($j->deadline)): ?>
    <span class="me-3"><i class="bi bi-hourglass-split me-1"></i>Apply by <?= date('M j, Y', strtotime($j->deadline)) ?></span>
<?php endif; ?>
                        <!-- Job Description Preview -->
                        <p class="card-text text-muted mb-3 job-description">
                            <?= nl2br(htmlspecialchars(substr($j->description, 0, 200))) ?>...
                        </p>
                        
                        <div class="d-flex justify-content-between align-items-center">
                            <!-- Salary -->
                            <?php if (!empty($j->salary)): ?>
                                <span class="fw-bold text-success">Rs. <?= number_format($j->salary) ?></span>
                            <?php else: ?>
                                <span class="fw-bold text-muted">Salary: Negotiable</span>
                            <?php endif; ?>
                            
                            <!-- Action Buttons -->
                            <div class="btn-group">
                                <a href="main.php?page=job_details&id=<?= (int)$j->id ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>Details
                                </a>
                                <a href="main.php?page=apply_job&id=<?= (int)$j->id ?>" class="btn btn-sm btn-primary">
                                    <i class="bi bi-send me-1"></i>Apply
                                </a>
                            </div>
                        </div>
                        
                        <!-- Posted Date -->
                        <div class="mt-3">
                            <small class="text-muted">
                                <i class="bi bi-calendar me-1"></i>Posted: <?= date('M j, Y', strtotime($j->posted_at)) ?>
                            </small>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<style>
.job-card {
  transition: transform 0.3s ease, box-shadow 0.3s ease;
  border: none;
  border-radius: 12px;
  box-shadow: 0 4px 6px rgba(0,0,0,0.05);
}

.job-card:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 25px rgba(0,0,0,0.15);
}

.job-description {
  line-height: 1.6;
  display: -webkit-box;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

.card-title {
  color: #2563eb;
  font-weight: 600;
}

.badge {
  font-size: 0.75rem;
  padding: 0.5rem 0.75rem;
}

.btn-group .btn {
  border-radius: 6px;
  font-weight: 500;
}
</style>