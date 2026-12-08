<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit;
}

$db = Database::instantiate();
$msg = '';

// Fetch categories for dropdown
$categories = $db->select('job_categories', '*', '', [], 'ORDER BY name ASC');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title       = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $location    = trim($_POST['location'] ?? '');
    $salary      = trim($_POST['salary'] ?? '');
    $type        = trim($_POST['type'] ?? '');
    $category_id = trim($_POST['category_id'] ?? '');
    $deadline  = trim($_POST['deadline'] ?? '');
$vacancies = trim($_POST['vacancies'] ?? '1');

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
                } elseif ($deadline !== '' && (!($dt = DateTime::createFromFormat('Y-m-d', $deadline)) || $dt->format('Y-m-d') !== $deadline || $deadline < job_today())) {
    $msg = '<div class="alert alert-danger">Deadline must be a valid date, today or later.</div>';
} elseif (!ctype_digit($vacancies) || (int)$vacancies < 1 || (int)$vacancies > 1000) {
    $msg = '<div class="alert alert-danger">Vacancies must be a whole number between 1 and 1000.</div>';
    } else {
        // Debug: Check session structure
        error_log("Session user data: " . print_r($_SESSION['user'], true));
        
        // Get the username from session - check different possible keys
        $posted_by = 'Unknown Employer';
        if (isset($_SESSION['user']['username'])) {
            $posted_by = $_SESSION['user']['username'];
        } elseif (isset($_SESSION['user']['name'])) {
            $posted_by = $_SESSION['user']['name'];
        } elseif (isset($_SESSION['user']['email'])) {
            $posted_by = $_SESSION['user']['email']; // fallback to email
        }
        
        $data = [
            'employer_id' => $_SESSION['user']['id'] ?? null,
            'posted_by'   => $_SESSION['user']['username'],
            'title'       => $title,
            'description' => $description,
            'location'    => $location,
            'salary'      => $salary ? number_format((float)$salary, 0, '.', '') : null,
            'type'        => $type,
            'category_id' => (int)$category_id,
            'posted_at'   => date('Y-m-d H:i:s'),
            'deadline'  => $deadline !== '' ? $deadline : null,
            'vacancies' => (int) $vacancies,
        ];
        
        // Debug: Check the data being inserted
        error_log("Final job data: " . print_r($data, true));
error_log("Posted by value: " . $data['posted_by']);
error_log("Posted by type: " . gettype($data['posted_by']));
        
        $insert = $db->insert('jobs', $data);
        if ($insert) {
            $msg = '<div class="alert alert-success alert-dismissible fade show" role="alert">
                        ✅ Job posted successfully.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>';
        } else {
            $msg = '<div class="alert alert-danger alert-dismissible fade show" role="alert">
                        ❌ Failed to post job. Please try again.
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>';
        }
    }
}

?>

<div class="container py-5">
    <h2 class="mb-4">Post a Job</h2>
    <?= $msg ?>
    <form method="post" class="card p-4 shadow-sm">
        <div class="mb-3">
            <label class="form-label">Job Title <span class="text-danger">*</span></label>
            <input type="text" name="title" class="form-control" required 
                value="<?= htmlspecialchars($_POST['title'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">Description <span class="text-danger">*</span></label>
            <textarea name="description" class="form-control" rows="6" required><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
        </div>

        <div class="row mb-3">
            <div class="col-md-4 mb-3 mb-md-0">
                <label class="form-label">Location</label>
                <input type="text" name="location" class="form-control" 
                    value="<?= htmlspecialchars($_POST['location'] ?? '') ?>">
            </div>
            <div class="col-md-4 mb-3 mb-md-0">
                <label class="form-label">Job Type</label>
                <select name="type" class="form-select">
                    <option value="">Select Type</option>
                    <option value="Full-time" <?= (($_POST['type'] ?? '') === 'Full-time') ? 'selected' : '' ?>>Full-time</option>
                    <option value="Part-time" <?= (($_POST['type'] ?? '') === 'Part-time') ? 'selected' : '' ?>>Part-time</option>
                    <option value="Remote" <?= (($_POST['type'] ?? '') === 'Remote') ? 'selected' : '' ?>>Remote</option>
                    <option value="Internship" <?= (($_POST['type'] ?? '') === 'Internship') ? 'selected' : '' ?>>Internship</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Salary (Optional)</label>
                <div class="input-group">
                    <span class="input-group-text">Rs:</span>
                    <input type="number" name="salary" class="form-control" min="0" step="1" 
                        value="<?= htmlspecialchars($_POST['salary'] ?? '') ?>">
                </div>
            </div>
        </div>
<div class="row mb-3">
    <div class="col-md-6 mb-3 mb-md-0">
        <label class="form-label">Application Deadline (Optional)</label>
        <input type="date" name="deadline" class="form-control" min="<?= job_today() ?>"
               value="<?= htmlspecialchars($_POST['deadline'] ?? '') ?>">
    </div>
    <div class="col-md-6">
        <label class="form-label">Number of Vacancies</label>
        <input type="number" name="vacancies" class="form-control" min="1" max="1000"
               value="<?= htmlspecialchars($_POST['vacancies'] ?? '1') ?>">
    </div>
</div>
        <div class="mb-3">
            <label class="form-label">Job Category <span class="text-danger">*</span></label>
            <select name="category_id" class="form-select" required>
                <option value="">Select Category</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= (int)$cat->id ?>" 
                        <?= (($_POST['category_id'] ?? '') == $cat->id) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary w-100 w-md-auto">Post Job</button>
    </form>
</div>

<?php
// Include footer
include('frontend/layout/footer.php');
?>