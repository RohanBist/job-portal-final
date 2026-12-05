<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

// Only logged-in users allowed
if (!isset($_SESSION['user'])) {
    header("Location: main.php?page=login");
    exit();
}

$db = Database::instantiate();
$userId = $_SESSION['user']['id'] ?? null; // Simplified: use user array, confirm session structure

if (!$userId) {
    header("HTTP/1.1 403 Forbidden");
    exit("Invalid user session.");
}

// Define allowed file types and size limit (2MB)
define('ALLOWED_CV_TYPES', ['pdf', 'doc', 'docx']);
define('MAX_CV_SIZE', 2 * 1024 * 1024);
define('CV_UPLOAD_DIR', $root . 'uploads/cvs/');

// Create upload directory if it doesn't exist
if (!file_exists(CV_UPLOAD_DIR)) {
    mkdir(CV_UPLOAD_DIR, 0755, true);
}

// Handle CV upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['cv'])) {
    $error = null;
    $success = null;

    if (!empty($_FILES['cv']['name']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['cv'];
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $originalName = basename($file['name']);

        // Validate file extension first (cheap check)
        if (!in_array($fileExtension, ALLOWED_CV_TYPES)) {
            $error = "Invalid file type. Please upload PDF, DOC, or DOCX files only.";
        }
        // Validate file size
        elseif ($file['size'] > MAX_CV_SIZE) {
            $error = "File is too large. Maximum size is 2MB.";
        }
        // Validate upload integrity
        elseif (!is_uploaded_file($file['tmp_name'])) {
            $error = "Invalid file upload.";
        }
        // Validate MIME type
        else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);

            $allowedMimes = [
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'
            ];

            if (!in_array($mime, $allowedMimes)) {
                $error = "Invalid file type detected. Please upload a valid PDF, DOC, or DOCX file.";
            }
            // If all validations pass, save the file
            else {
                // Generate unique filename
                $cvFilename = uniqid('cv_', true) . '_' . $userId . '.' . $fileExtension;
                $destination = CV_UPLOAD_DIR . $cvFilename;

                if (move_uploaded_file($file['tmp_name'], $destination)) {
                    // Check if this is the first CV, then set as default
                    $existingCVs = $db->select('user_cvs', 'COUNT(*) as count', 'user_id = ?', [$userId]);
                    $isFirst = $existingCVs[0]->count == 0;

                    $data = [
                        'user_id' => $userId,
                        'cv_filename' => $cvFilename,
                        'cv_original_name' => $originalName,
                        'is_default' => $isFirst ? 1 : 0
                    ];

                    $insert = $db->insert('user_cvs', $data);
                    if ($insert) {
                        $success = "CV uploaded successfully!";
                    } else {
                        // Delete the uploaded file if DB insert fails
                        unlink($destination);
                        $error = "Failed to save CV information. Please try again.";
                    }
                } else {
                    $error = "Failed to upload your CV. Please check server permissions and try again.";
                }
            }
        }
    } else {
        $error = "Please select a valid CV file to upload.";
    }
}

// Handle set default CV
if (isset($_GET['set_default']) && is_numeric($_GET['set_default'])) {
    $cvId = (int)$_GET['set_default'];
    
    // First, reset all CVs to non-default
    $db->update('user_cvs', ['is_default' => 0], 'user_id = ?', [$userId]);
    
    // Then set the selected CV as default
    $db->update('user_cvs', ['is_default' => 1], 'id = ? AND user_id = ?', [$cvId, $userId]);
    
    header("Location: main.php?page=profile&success=default_updated");
    exit();
}

// Handle delete CV
if (isset($_GET['delete_cv']) && is_numeric($_GET['delete_cv'])) {
    $cvId = (int)$_GET['delete_cv'];
    
    // Get CV filename
    $cv = $db->select('user_cvs', '*', 'id = ? AND user_id = ?', [$cvId, $userId]);
    if ($cv) {
        $cv = $cv[0];
        $filePath = CV_UPLOAD_DIR . $cv->cv_filename;
        
        // Delete file from server
        if (file_exists($filePath)) {
            unlink($filePath);
        }
        
        // Delete record from database
        $db->delete('user_cvs', 'id = ? AND user_id = ?', [$cvId, $userId]);
        
        // If this was the default CV, set another one as default
        if ($cv->is_default) {
            $otherCVs = $db->select('user_cvs', '*', 'user_id = ?', [$userId], 'LIMIT 1');
            if ($otherCVs) {
                $db->update('user_cvs', ['is_default' => 1], 'id = ?', [$otherCVs[0]->id]);
            }
        }
        
        header("Location: main.php?page=profile&success=cv_deleted");
        exit();
    }
}

// Get user info
$user = $db->select('users', '*', 'id = ?', [$userId]);
$user = $user ? $user[0] : null;

// Get user's CVs
$cvs = $db->select('user_cvs', '*', 'user_id = ?', [$userId], 'ORDER BY is_default DESC, uploaded_at DESC');

// Get filter parameters
$statusFilter = $_GET['status'] ?? 'all';
$dateFilter = $_GET['date'] ?? 'all';

// Build query for applications with filters - CORRECTED: using posted_by instead of company
$query = "applications a JOIN jobs j ON a.job_id = j.id";
$selectFields = "a.*, j.title as job_title, j.posted_by as company_name, j.employer_id";
$whereClause = "a.user_id = ?";
$params = [$userId];
$orderBy = "ORDER BY a.applied_at DESC";

// Apply status filter
if ($statusFilter !== 'all') {
    $whereClause .= " AND a.status = ?";
    $params[] = $statusFilter;
}

// Apply date filter
if ($dateFilter !== 'all') {
    $dateCondition = "";
    switch ($dateFilter) {
        case 'last_week':
            $dateCondition = "a.applied_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'last_month':
            $dateCondition = "a.applied_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
        case 'last_3_months':
            $dateCondition = "a.applied_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
            break;
    }
    
    if ($dateCondition) {
        $whereClause .= " AND $dateCondition";
    }
}

// Get user's job applications with filters
$applications = $db->select($query, $selectFields, $whereClause, $params, $orderBy);

// Get application counts for filter badges
$allCount = count($db->select($query, "a.id", "a.user_id = ?", [$userId]));
$pendingCount = count($db->select($query, "a.id", "a.user_id = ? AND a.status = 'Pending'", [$userId]));
$approvedCount = count($db->select($query, "a.id", "a.user_id = ? AND a.status = 'Approved'", [$userId]));
$declinedCount = count($db->select($query, "a.id", "a.user_id = ? AND a.status = 'Declined'", [$userId]));
?>

<div class="container py-5">
    <div class="row">
        <div class="col-lg-12">
            <h2 class="mb-4">My Profile</h2>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>
            
            <?php if (isset($_GET['success'])): ?>
                <?php if ($_GET['success'] === 'default_updated'): ?>
                    <div class="alert alert-success">Default CV updated successfully!</div>
                <?php elseif ($_GET['success'] === 'cv_deleted'): ?>
                    <div class="alert alert-success">CV deleted successfully!</div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Profile Information</h5>
                </div>
                <div class="card-body">
                    <?php if ($user): ?>
                        <div class="mb-3">
                            <strong>Name:</strong> <?= htmlspecialchars($user->name ?? $user->username) ?>
                        </div>
                        <div class="mb-3">
                            <strong>Email:</strong> <?= htmlspecialchars($user->email) ?>
                        </div>
                        <div class="mb-3">
                            <strong>User Type:</strong> <?= htmlspecialchars($user->user_type) ?>
                        </div>
                    <?php endif; ?>
                    <a href="main.php?page=edit_profile" class="btn btn-outline-primary btn-sm">Edit Profile</a>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-primary text-white">
            <h5 class="card-title mb-0">Manage Your CVs</h5>
        </div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" class="mb-4">
                <div class="mb-3">
                    <label for="cv" class="form-label">Upload New CV</label>
                    <input type="file" class="form-control" id="cv" name="cv" accept=".pdf,.doc,.docx" required>
                    <div class="form-text">Accepted formats: PDF, DOC, DOCX. Maximum size: 2MB</div>
                </div>
                <button type="submit" class="btn btn-primary">Upload CV</button>
            </form>
            
            <h6>Your CVs</h6>
            <?php if ($cvs): ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>CV Name</th>
                                <th>Uploaded</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cvs as $cv): ?>
                                <tr>
                                    <td><?= htmlspecialchars($cv->cv_original_name) ?></td>
                                    <td><?= date('M j, Y', strtotime($cv->uploaded_at)) ?></td>
                                    <td>
                                        <?php if ($cv->is_default): ?>
                                            <span class="badge bg-success">Default</span>
                                        <?php else: ?>
                                            <a href="main.php?page=profile&set_default=<?= $cv->id ?>" class="badge bg-secondary text-decoration-none">Set as Default</a>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <a href="main.php?page=download-cv&filename=<?= urlencode($cv->cv_filename) ?>&view=1" class="btn btn-sm btn-outline-primary">View</a>
                                        <a href="main.php?page=download-cv&filename=<?= urlencode($cv->cv_filename) ?>" class="btn btn-sm btn-outline-secondary">Download</a>
                                        <a href="main.php?page=profile&delete_cv=<?= $cv->id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to delete this CV?')">Delete</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="alert alert-info">You haven't uploaded any CVs yet.</div>
            <?php endif; ?>
        </div>
    </div>
            
            <!-- Application History Section -->
            <div class="card shadow-sm">
                <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Your Job Applications</h5>
                    <span class="badge bg-light text-dark"><?= count($applications) ?> application(s)</span>
                </div>
                <div class="card-body">
                    <!-- Filter Options -->
                    <div class="row mb-4">
                        <div class="col-md-6">
                            <label class="form-label">Filter by Status:</label>
                            <div class="btn-group" role="group">
                                <a href="main.php?page=profile&status=all&date=<?= $dateFilter ?>" class="btn btn-<?= $statusFilter === 'all' ? 'primary' : 'outline-primary' ?>">
                                    All <span class="badge bg-secondary"><?= $allCount ?></span>
                                </a>
                                <a href="main.php?page=profile&status=Pending&date=<?= $dateFilter ?>" class="btn btn-<?= $statusFilter === 'Pending' ? 'warning' : 'outline-warning' ?>">
                                    Pending <span class="badge bg-light text-dark"><?= $pendingCount ?></span>
                                </a>
                                <a href="main.php?page=profile&status=Approved&date=<?= $dateFilter ?>" class="btn btn-<?= $statusFilter === 'Approved' ? 'success' : 'outline-success' ?>">
                                    Approved <span class="badge bg-light text-dark"><?= $approvedCount ?></span>
                                </a>
                                <a href="main.php?page=profile&status=Declined&date=<?= $dateFilter ?>" class="btn btn-<?= $statusFilter === 'Declined' ? 'danger' : 'outline-danger' ?>">
                                    Declined <span class="badge bg-light text-dark"><?= $declinedCount ?></span>
                                </a>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Filter by Date:</label>
                            <div class="btn-group" role="group">
                                <a href="main.php?page=profile&status=<?= $statusFilter ?>&date=all" class="btn btn-<?= $dateFilter === 'all' ? 'primary' : 'outline-primary' ?>">All Time</a>
                                <a href="main.php?page=profile&status=<?= $statusFilter ?>&date=last_week" class="btn btn-<?= $dateFilter === 'last_week' ? 'primary' : 'outline-primary' ?>">Last Week</a>
                                <a href="main.php?page=profile&status=<?= $statusFilter ?>&date=last_month" class="btn btn-<?= $dateFilter === 'last_month' ? 'primary' : 'outline-primary' ?>">Last Month</a>
                                <a href="main.php?page=profile&status=<?= $statusFilter ?>&date=last_3_months" class="btn btn-<?= $dateFilter === 'last_3_months' ? 'primary' : 'outline-primary' ?>">Last 3 Months</a>
                            </div>
                        </div>
                    </div>
                    
                    <?php if ($applications): ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Job Title</th>
                                        <th>Company</th>
                                        <th>Applied Date</th>
                                        <th>Status</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($applications as $application): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($application->job_title) ?></td>
                                            <td><?= htmlspecialchars($application->company_name) ?></td>
                                            <td><?= date('M j, Y', strtotime($application->applied_at)) ?></td>
                                            <td>
                                                <span class="badge bg-<?= 
                                                    $application->status === 'Approved' ? 'success' : 
                                                    ($application->status === 'Declined' ? 'danger' : 'warning') 
                                                ?>">
                                                    <?= htmlspecialchars($application->status) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="main.php?page=job_details&id=<?= $application->job_id ?>" class="btn btn-sm btn-outline-primary">View Job</a>
                                                
                                                <?php if (!empty($application->cover_letter)): ?>
                                                    <button type="button" class="btn btn-sm btn-outline-info view-cover-letter" 
                                                            data-cover-letter="<?= htmlspecialchars($application->cover_letter) ?>" 
                                                            data-job-title="<?= htmlspecialchars($application->job_title) ?>">
                                                        Cover Letter
                                                    </button>
                                                <?php endif; ?>
                                                
                                                <?php if ($application->status === 'Pending'): ?>
                                                    <form method="post" class="d-inline">
                                                        <button type="submit" name="withdraw_application" value="<?= $application->id ?>" class="btn btn-sm btn-outline-danger" onclick="return confirm('Are you sure you want to withdraw this application?')">
                                                            Withdraw
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info">
                            <p>No applications found with the current filters.</p>
                            <a href="main.php?page=jobs" class="btn btn-primary">Browse Jobs</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Single Cover Letter Modal (outside the loop) -->
<div class="modal fade" id="coverLetterModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="coverLetterModalTitle">Cover Letter</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body" id="coverLetterModalBody">
                <!-- Content will be inserted by JavaScript -->
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS (needed for modals) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Single modal approach to prevent flickering
document.addEventListener('DOMContentLoaded', function() {
    const coverLetterModal = new bootstrap.Modal(document.getElementById('coverLetterModal'));
    const modalTitle = document.getElementById('coverLetterModalTitle');
    const modalBody = document.getElementById('coverLetterModalBody');
    
    // Add click event to all cover letter buttons
    document.querySelectorAll('.view-cover-letter').forEach(button => {
        button.addEventListener('click', function() {
            const coverLetter = this.getAttribute('data-cover-letter');
            const jobTitle = this.getAttribute('data-job-title');
            
            modalTitle.textContent = 'Cover Letter for ' + jobTitle;
            modalBody.innerHTML = '<div style="white-space: pre-wrap;">' + coverLetter + '</div>';
            
            coverLetterModal.show();
        });
    });
    
    // Close modal on escape key or background click
    document.getElementById('coverLetterModal').addEventListener('hidden.bs.modal', function () {
        modalTitle.textContent = 'Cover Letter';
        modalBody.innerHTML = '';
    });
});
</script>

<style>
.card {
    border: none;
    border-radius: 10px;
}
.card-header {
    border-radius: 10px 10px 0 0 !important;
}
.btn {
    border-radius: 6px;
}
.bi {
    font-size: 1.1em;
}
.table th {
    border-top: none;
    font-weight: 600;
}
.btn-group .btn {
    border-radius: 0.375rem;
}

/* Modal styling to prevent flickering */
.modal {
    z-index: 1060; /* Higher than default */
}
.modal-backdrop {
    z-index: 1050; /* Just below modal */
}
</style>