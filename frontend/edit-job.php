<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Check if employer is logged in
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit;
}

$db = Database::instantiate();
$msg = '';
$jobId = $_GET['id'] ?? null;

if (!$jobId) {
    header("Location: main.php?page=employer-dashboard");
    exit;
}

// Fetch categories for dropdown
$categories = $db->select('job_categories', '*', '', [], 'ORDER BY name ASC');

// Fetch the job to edit - USING THE DATABASE CLASS METHOD
$job = $db->select('jobs', '*', 'id = ? AND employer_id = ?', [$jobId, $_SESSION['user']['id']]);

if (!$job) {
    $msg = '<div class="alert alert-danger">❌ Job not found or you don\'t have permission to edit it.</div>';
} else {
    // Since select returns an array, get the first (and only) job
    $job = $job[0];
    
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $location    = trim($_POST['location'] ?? '');
        $salary      = trim($_POST['salary'] ?? '');
        $type        = trim($_POST['type'] ?? '');
        $category_id = trim($_POST['category_id'] ?? '');
        $deadline    = trim($_POST['deadline'] ?? '');
        $vacancies   = trim($_POST['vacancies'] ?? '1');

        // Validate required fields
        if (!$title || !$description || !$category_id) {
            $msg = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        Job Title, Description, and Category are required.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>';
        } elseif (!is_numeric($salary) && !empty($salary)) {
            $msg = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        Salary must be a valid number.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>';
        } elseif ($deadline !== '' && (!($dt = DateTime::createFromFormat('Y-m-d', $deadline)) || $dt->format('Y-m-d') !== $deadline || ($deadline !== ($job->deadline ?? '') && $deadline < job_today()))) {
            $msg = '<div class="alert alert-danger">Deadline must be a valid date, today or later.</div>';
        } elseif (!ctype_digit($vacancies) || (int)$vacancies < 1 || (int)$vacancies > 1000) {
            $msg = '<div class="alert alert-danger">Vacancies must be a whole number between 1 and 1000.</div>';
        } else {
            $data = [
                'title'       => $title,
                'description' => $description,
                'location'    => $location,
                'salary'      => $salary ? number_format((float)$salary, 0, '.', '') : null,
                'type'        => $type,
                'category_id' => (int)$category_id,
                'deadline'    => $deadline !== '' ? $deadline : null,
                'vacancies'   => (int) $vacancies,
            ];

            $update = $db->update('jobs', $data, 'id = ? AND employer_id = ?', [$jobId, $_SESSION['user']['id']]);
            if ($update) {
                reopen_job_if_possible($db, $jobId);
                $msg = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                            ✅ Job updated successfully.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>';
                // Refresh job data
                $job = $db->select('jobs', '*', 'id = ? AND employer_id = ?', [$jobId, $_SESSION['user']['id']]);
                $job = $job[0];
            } else {
                $msg = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                            ❌ Failed to update job. Please try again.
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>';
            }
        }
    }
}
?>

<div class="container py-5">
    <h2 class="mb-4">Edit Job</h2>
    <?= $msg ?>

    <?php if (isset($job) && $job): ?>
    <form method="post" class="card p-4 shadow-sm">
        <div class="mb-3">
            <label class="form-label">Job Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required 
                value="<?= htmlspecialchars($_POST['title'] ?? $job->title) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Description <span class="text-danger">*</span></label>
            <textarea name="description" class="form-control" rows="6" required><?= htmlspecialchars($_POST['description'] ?? $job->description) ?></textarea>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 mb-3 mb-md-0">
                <label class="form-label">Location</label>
                <input type="text" name="location" class="form-control" 
                    value="<?= htmlspecialchars($_POST['location'] ?? $job->location ?? '') ?>">
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <label class="form-label">Job Type</label>
                <select name="type" class="form-select">
                    <option value="">Select Type</option>
                    <option value="Full-time" <?= (($_POST['type'] ?? $job->type ?? '') === 'Full-time') ? 'selected' : '' ?>>Full-time</option>
                    <option value="Part-time" <?= (($_POST['type'] ?? $job->type ?? '') === 'Part-time') ? 'selected' : '' ?>>Part-time</option>
                    <option value="Remote" <?= (($_POST['type'] ?? $job->type ?? '') === 'Remote') ? 'selected' : '' ?>>Remote</option>
                    <option value="Internship" <?= (($_POST['type'] ?? $job->type ?? '') === 'Internship') ? 'selected' : '' ?>>Internship</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Salary (Optional)</label>
                <div class="input-group">
                    <span class="input-group-text">Rs:</span>
                    <input type="number" name="salary" class="form-control" min="0" step="1" 
                        value="<?= htmlspecialchars($_POST['salary'] ?? $job->salary ?? '') ?>">
                </div>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-md-6 mb-3 mb-md-0">
                <label class="form-label">Application Deadline (Optional)</label>
                <input type="date" name="deadline" class="form-control"
                       value="<?= htmlspecialchars($_POST['deadline'] ?? $job->deadline ?? '') ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label">Number of Vacancies</label>
                <input type="number" name="vacancies" class="form-control" min="1" max="1000"
                       value="<?= htmlspecialchars($_POST['vacancies'] ?? $job->vacancies ?? 1) ?>">
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Job Category <span class="text-danger">*</span></label>
            <select name="category_id" class="form-select" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat->id ?>" 
                        <?= (($_POST['category_id'] ?? $job->category_id ?? '') == $cat->id) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary w-100 w-md-auto">Update Job</button>
        <a href="main.php?page=employer-dashboard" class="btn btn-secondary ms-2">Cancel</a>
    </form>
    <?php endif; ?>
</div>

