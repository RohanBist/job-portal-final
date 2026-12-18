<?php
// Include database connection
//if (session_status() === PHP_SESSION_NONE) session_start();
//require_once $root . 'configs/configs.php';
//require_once $root . 'autoload.php';


$db = Database::instantiate();

// Fetch job categories with job counts
$categories = $db->select(
   "job_categories c
 LEFT JOIN jobs j ON c.id = j.category_id AND j.status = 'Open' AND (j.deadline IS NULL OR j.deadline >= CURDATE())",
    "c.*, COUNT(j.id) as job_count",
    "",
    [],
    "GROUP BY c.id ORDER BY c.name ASC"
);

// Fetch featured jobs (latest 4 jobs)
$featured = $db->select('jobs', '*', "status = 'Open'", [], 'ORDER BY posted_at DESC LIMIT 4');

// Get total stats
$today = (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d');
$weekAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

// Open jobs whose deadline has not passed
$r = $db->select('jobs', 'COUNT(*) AS n', "status = 'Open' AND (deadline IS NULL OR deadline >= ?)", [$today]);
$totalJobs = $r ? (int) $r[0]->n : 0;

// Employers listed as companies (individuals and admins are not counted)
$r = $db->select('users u LEFT JOIN companies c ON c.user_id = u.id', 'COUNT(*) AS n',
    "u.user_type = 'employer' AND COALESCE(c.poster_type, 'company') = 'company'");
$totalCompanies = $r ? (int) $r[0]->n : 0;

// Registered job seekers
$r = $db->select('users', 'COUNT(*) AS n', "user_type = 'seeker'");
$totalCandidates = $r ? (int) $r[0]->n : 0;

// Jobs posted in the last 7 days (replaces the fixed "5+")
$r = $db->select('jobs', 'COUNT(*) AS n', "status = 'Open' AND posted_at >= ?", [$weekAgo]);
$newThisWeek = $r ? (int) $r[0]->n : 0;
?>

<style>
.hero-section {
  background:
    linear-gradient(100deg, rgba(15,23,42,.88) 0%, rgba(30,64,175,.78) 50%, rgba(37,99,235,.45) 100%),
    url('assets/img/job.jpg') center center / cover no-repeat;
  min-height: 560px;
  display: flex;
  align-items: center;
  padding: 7rem 0 8rem;
}
.hero-section::before { display: none; }
.hero-section h1 { font-size: clamp(2rem, 5vw, 3.4rem); line-height: 1.15; text-shadow: 0 2px 12px rgba(0,0,0,.3); }
.hero-section .lead { max-width: 34rem; }
@media (max-width: 767.98px) {
  .hero-section {
    background:
      linear-gradient(180deg, rgba(15,23,42,.85) 0%, rgba(30,64,175,.75) 100%),
      url('assets/img/job.jpg') 70% center / cover no-repeat;
    min-height: 480px;
    padding: 5rem 0 7rem;
    text-align: center;
  }
  .hero-section .lead { margin-left: auto; margin-right: auto; }
  .hero-section .d-flex { justify-content: center; }
}
</style>

<div class="hero-section text-white">
  <div class="container">
    <div class="row">
      <div class="col-lg-7 col-xl-6">
        <h1 class="fw-bold mb-4 animate__animated animate__fadeInDown">Find Your Dream Job Today</h1>
        <p class="lead mb-5 animate__animated animate__fadeIn animate__delay-1s">Join thousands of professionals discovering the perfect career match through our advanced platform.</p>
        <div class="d-flex gap-3 animate__animated animate__fadeIn animate__delay-2s">
          <a href="main.php?page=jobs" class="btn btn-light btn-lg px-4 py-3 fw-bold">Search Jobs</a>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Job Search Form -->
<div class="container">
  <div class="job-search-card animate__animated animate__fadeInUp">
    <form action="main.php?page=jobs" method="GET" class="row g-3">
      <input type="hidden" name="page" value="jobs">
      <div class="col-md-4">
        <label for="job-title" class="form-label">Job Title or Keywords</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-search"></i></span>
          <input type="text" class="form-control form-control-lg" id="job-title" name="search" placeholder="Job title, keywords">
        </div>
      </div>
      <div class="col-md-3">
        <label for="location" class="form-label">Location</label>
        <div class="input-group">
          <span class="input-group-text bg-white"><i class="bi bi-geo-alt"></i></span>
          <input type="text" class="form-control form-control-lg" id="location" name="location" placeholder="City">
        </div>
      </div>
      <div class="col-md-3">
        <label for="category" class="form-label">Category</label>
        <select class="form-select form-select-lg" id="category" name="category">
          <option value="">All Categories</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= $cat->id ?>"><?= htmlspecialchars($cat->name) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="col-md-2 d-flex align-items-end">
        <button type="submit" class="btn btn-primary btn-lg w-100 py-3 fw-bold">Search</button>
      </div>
    </form>
  </div>
</div>

<!-- Stats Section -->
<section class="py-5 bg-light">
  <div class="container">
    <div class="row g-4 text-center">
      <div class="col-md-3" data-aos="fade-up">
        <div class="stats-item">
          <div class="stats-number"><?= $totalJobs ?></div>
          <div class="stats-label">Active Jobs</div>
        </div>
      </div>
      <div class="col-md-3" data-aos="fade-up" data-aos-delay="100">
        <div class="stats-item">
          <div class="stats-number"><?= $totalCompanies ?></div>
          <div class="stats-label">Companies</div>
        </div>
      </div>
      <div class="col-md-3" data-aos="fade-up" data-aos-delay="200">
        <div class="stats-item">
          <div class="stats-number"><?= $totalCandidates ?></div>
          <div class="stats-label">Candidates</div>
        </div>
      </div>
      <div class="col-md-3" data-aos="fade-up" data-aos-delay="300">
        <div class="stats-item">
          <div class="stats-number">5+</div>
          <div class="stats-label">New Jobs Daily</div>
        </div>
      </div>
    </div>
  </div>
</section>

<!-- Popular Job Categories -->
<section id="categories" class="py-5">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="section-title">Popular Job Categories</h2>
      <p class="lead text-muted">Browse jobs by your preferred category</p>
    </div>
    <div class="row g-4">
      <?php
      $categoryIcons = [
        "IT & Software" => ["icon" => "code-slash", "color" => "text-info"],
        "Finance" => ["icon" => "currency-dollar", "color" => "text-success"],
        "Healthcare" => ["icon" => "heart-pulse", "color" => "text-danger"],
        "Education" => ["icon" => "book", "color" => "text-warning"],
        "Marketing" => ["icon" => "megaphone", "color" => "text-primary"],
        "Engineering" => ["icon" => "gear", "color" => "text-secondary"],
        "Design" => ["icon" => "brush", "color" => "text-purple"],
        "Logistics" => ["icon" => "truck", "color" => "text-orange"],
      ];
      
      foreach ($categories as $cat): 
        $icon = $categoryIcons[$cat->name] ?? ["icon" => "briefcase", "color" => "text-dark"];
      ?>
        <div class="col-md-3" data-aos="fade-up">
          <div class="card h-100">
            <div class="card-body text-center p-4">
              <div class="feature-icon">
                <i class="bi bi-<?= $icon['icon'] ?> <?= $icon['color'] ?>"></i>
              </div>
              <h5 class="mb-2"><?= htmlspecialchars($cat->name) ?></h5>
              <p class="text-muted mb-0"><?= $cat->job_count ?> Job<?= $cat->job_count != 1 ? 's' : '' ?> Available</p>
              <a href="main.php?page=jobs&category=<?= $cat->id ?>" class="stretched-link"></a>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-5">
      <a href="main.php?page=jobs" class="btn btn-outline-primary btn-lg">Browse All Categories</a>
    </div>
  </div>
</section>

<!-- Featured Jobs -->
<section class="py-5 bg-light">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="section-title">Featured Jobs</h2>
      <p class="lead text-muted">Recently added jobs</p>
    </div>
    <div class="row g-4">
      <?php if ($featured): ?>
          <?php foreach ($featured as $job): 
            // Get category name for this job
            $categoryArr = $db->select('job_categories', 'name', 'id = ?', [$job->category_id], 'LIMIT 1');
            $categoryName = (!empty($categoryArr) && isset($categoryArr[0]->name)) ? $categoryArr[0]->name : 'Uncategorized';
          ?>
            <div class="col-md-6" data-aos="fade-up">
              <div class="card h-100 job-card">
                <div class="card-body p-4">
                  <div class="d-flex align-items-start">
                    <div class="flex-grow-1">
                      <h5 class="card-title mb-2"><?= htmlspecialchars($job->title) ?></h5>
                      
                      <!-- Category Badge -->
                      <span class="badge bg-primary mb-3"><?= htmlspecialchars($categoryName) ?></span>
                      <!-- Status Badge -->
<span class="badge bg-<?= $job->status === 'Open' ? 'success' : ($job->status === 'Closed' ? 'danger' : 'secondary') ?> ms-2">
    <?= htmlspecialchars($job->status) ?>
</span>
                      <div class="d-flex flex-wrap align-items-center mb-2 text-muted">
                        <!-- Posted by with person icon -->
                        <span class="me-3"><i class="bi bi-person-circle me-1"></i><?= htmlspecialchars($job->posted_by) ?></span>
                        
                        <!-- Location -->
                        <?php if (!empty($job->location)): ?>
                          <span class="me-3"><i class="bi bi-geo-alt me-1"></i><?= htmlspecialchars($job->location) ?></span>
                        <?php endif; ?>
                        
                        <!-- Job Type -->
                        <?php if (!empty($job->type)): ?>
                          <span><i class="bi bi-clock me-1"></i><?= htmlspecialchars($job->type) ?></span>
                        <?php endif; ?>
                      </div>
                      
                      <!-- Job Description Preview -->
                      <p class="text-muted mb-3 job-description">
                        <?= htmlspecialchars(mb_strimwidth($job->description, 0, 120, '...')) ?>
                      </p>
                      
                      <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-auto">
                        <!-- Salary -->
                        <?php if (!empty($job->salary)): ?>
                          <span class="fw-bold text-success">Rs. <?= number_format($job->salary) ?></span>
                        <?php else: ?>
                          <span class="fw-bold text-muted">Salary: Negotiable</span>
                        <?php endif; ?>
                        
                        <!-- Action Buttons -->
                        <div class="btn-group">
                          <a href="main.php?page=job_details&id=<?= (int)$job->id ?>" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-eye me-1"></i>Details
                          </a>
                          <?php if (($_SESSION['user']['user_type'] ?? 'seeker') === 'seeker'): ?>
                          <a href="main.php?page=apply_job&id=<?= (int)$job->id ?>" class="btn btn-sm btn-primary">
                            <i class="bi bi-send me-1"></i>Apply
                          </a>
                          <?php endif; ?>
                        </div>
                      </div>
                      
                      <!-- Posted Date -->
                      <div class="mt-3">
                        <small class="text-muted">
                          <i class="bi bi-calendar me-1"></i>Posted: <?= date('M j, Y', strtotime($job->posted_at)) ?>
                        </small>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
      <?php else: ?>
          <div class="col-12">
            <div class="alert alert-info text-center">
              <i class="bi bi-info-circle me-2"></i>No featured jobs available at the moment. Check back later!
            </div>
          </div>
      <?php endif; ?>
    </div>
    <div class="text-center mt-5">
      <a href="main.php?page=jobs" class="btn btn-primary btn-lg">
        <i class="bi bi-search me-2"></i>View All Jobs
      </a>
    </div>
  </div>
</section>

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
  line-clamp: 3;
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
.job-card .card-body > .d-flex { height: 100%; }
.job-card .flex-grow-1 { min-width: 0; display: flex; flex-direction: column; align-items: flex-start; }
.job-card .flex-grow-1 > div { align-self: stretch; }
.job-card { overflow-wrap: anywhere; }
.job-description { flex-shrink: 0; }
</style>


<!-- How It Works -->
<section id="how-it-works" class="py-5">
  <div class="container">
    <div class="text-center mb-5">
      <h2 class="section-title">How It Works</h2>
      <p class="lead text-muted">Get your dream job in 3 simple steps</p>
    </div>
    <div class="row g-4 text-center">
      <?php
      $steps = [
        ["icon" => "person-plus", "title" => "Create Account", "desc" => "Register as a job seeker or employer in minutes."],
        ["icon" => "search", "title" => "Find or Post Jobs", "desc" => "Search for jobs or post opportunities with ease."],
        ["icon" => "check-circle", "title" => "Apply or Hire", "desc" => "Apply with one click or hire the best talent."],
      ];
      
      foreach ($steps as $index => $step) {
        echo '
        <div class="col-md-4" data-aos="fade-up" data-aos-delay="' . ($index * 100) . '">
          <div class="p-4 h-100">
            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-4" style="width: 80px; height: 80px;">
              <span class="h4 mb-0">' . ($index + 1) . '</span>
            </div>
            <div class="feature-icon mb-4">
              <i class="bi bi-' . $step['icon'] . ' text-primary"></i>
            </div>
            <h4 class="mb-3">' . $step['title'] . '</h4>
            <p class="text-muted">' . $step['desc'] . '</p>
          </div>
        </div>';
      }
      ?>
    </div>
  </div>
</section>

<!-- Include AOS animation library -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>
<script>
  AOS.init({
    duration: 1000,
    once: true
  });
</script>