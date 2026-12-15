<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'helpers/resume_categories.php';
require_once $root . 'helpers/job_match.php';

$db = Database::instantiate();

// Define allowed file types and size limit (2MB)
define('ALLOWED_CV_TYPES', ['pdf', 'doc', 'docx']);
define('MAX_CV_SIZE', 2 * 1024 * 1024);
define('CV_UPLOAD_DIR', $root . 'uploads/cvs/');

// Create upload directory if it doesn't exist
if (!file_exists(CV_UPLOAD_DIR)) {
    mkdir(CV_UPLOAD_DIR, 0755, true);
}

$jobId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if (!$jobId) {
    echo '<div class="container py-5"><div class="alert alert-danger">Job not found.</div></div>';
    return;
}

// Check login
if (!isset($_SESSION['user'])) {
    $_SESSION['redirect_url'] = "main.php?page=apply_job&id={$jobId}";
    echo "<script>window.location.href='main.php?page=login';</script>";
    exit;
}
// Only job seekers can apply
if (($_SESSION['user']['user_type'] ?? '') !== 'seeker') {
    echo '<div class="container py-5"><div class="alert alert-warning">Only job seeker accounts can apply for jobs.</div></div>';
    return;
}

// Get user ID from session
$userId = $_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? null;
if (!$userId) {
    echo '<div class="container py-5"><div class="alert alert-danger">User authentication error. Please log in again.</div></div>';
    return;
}

// Get job details
$job = $db->select('jobs', '*', 'id = ?', [$jobId]);
$job = $job ? $job[0] : null;
if (!$job) {
    echo '<div class="container py-5"><div class="alert alert-danger">Job not found.</div></div>';
    return;
}

// ✅ PREVENT APPLYING TO CLOSED JOBS
if ($job->status !== 'Open') {
    echo '<div class="container py-5">
            <div class="alert alert-warning">
                <i class="bi bi-exclamation-circle me-2"></i>
                This job is currently ' . htmlspecialchars(strtolower($job->status)) . '. Applications are not being accepted.
            </div>
            <div class="text-center">
                <a href="main.php?page=jobs" class="btn btn-primary">Browse Other Jobs</a>
            </div>
          </div>';
    return;
}

// Check if already applied
try {
    $existing = $db->select('applications', '*', 'job_id = ? AND user_id = ?', [$jobId, $userId]);
    if ($existing) {
        echo '<div class="container py-5">
                <div class="alert alert-info d-flex align-items-center">
                    <i class="bi bi-info-circle-fill me-2"></i>
                    You have already applied for this position on ' . date('M j, Y', strtotime($existing[0]->applied_at)) . '.
                </div>
                <div class="text-center">
                    <a href="main.php?page=jobs" class="btn btn-primary">Browse Other Jobs</a>
                </div>
              </div>';
        return;
    }
} catch (PDOException $e) {
error_log('Application lookup failed: ' . $e->getMessage());
echo '<div class="container py-5"><div class="alert alert-danger">Could not check this application. Please try again.</div></div>';
return;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cover = trim($_POST['cover_letter'] ?? '');
    $cvFilename = null;
    
    // Validate input
    $error = null;
    
    // Validate cover letter length
    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $error = "The page expired. Please refresh and try again.";
    }
    elseif (strlen($cover) > 2000)  {
        $error = "Cover letter must be less than 2000 characters.";
    }
    // Process selected CV if provided
    elseif (!empty($_POST['selected_cv']) && empty($_FILES['cv']['name'])) {
        $cvId = (int)$_POST['selected_cv'];
        $cv = $db->select('user_cvs', '*', 'id = ? AND user_id = ?', [$cvId, $userId]);
        
        if ($cv) {
            $cv = $cv[0];
            $cvFilename = $cv->cv_filename;
            
            // Copy the CV file to applications directory if needed
            $sourcePath = CV_UPLOAD_DIR . $cv->cv_filename;
            if (file_exists($sourcePath)) {
                // You can choose to copy the file or just use the filename reference
                // For now, we'll just use the filename since it's already uploaded
            }
        } else {
            $error = "Selected CV not found.";
        }
    }
    // Process CV upload if provided
    elseif (!empty($_FILES['cv']['name']) && $_FILES['cv']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['cv'];
        $fileExtension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        
        // Validate file type
        if (!in_array($fileExtension, ALLOWED_CV_TYPES)) {
            $error = "Invalid file type. Please upload PDF, DOC or DOCX files only.";
        }
        // Validate file size
        elseif ($file['size'] > MAX_CV_SIZE) {
            $error = "File is too large. Maximum size is 2MB.";
        }
        // Validate upload
        elseif (!is_uploaded_file($file['tmp_name'])) {
            $error = "Invalid file upload.";
        }
        // If all validations pass, save the file
        else {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo ? finfo_file($finfo, $file['tmp_name']) : false;
            if ($finfo) finfo_close($finfo);

            $allowedMime = [
                'pdf' => 'application/pdf',
                'doc' => 'application/msword',
                'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            ];
            $expectedMime = $allowedMime[$fileExtension] ?? null;
            if ($expectedMime === null || $detectedMime !== $expectedMime) {
                $error = "Invalid file type detected. Please upload a valid PDF, DOC or DOCX file.";
            } else {
            // Generate unique filename
            $cvFilename = uniqid('cv_', true) . '_' . $userId . '.' . $fileExtension;
            $destination = CV_UPLOAD_DIR . $cvFilename;
            
            if (move_uploaded_file($file['tmp_name'], $destination)) {
                // File uploaded successfully
            } else {
                $error = "Failed to upload your CV. Please try again.";
            }
            }
        }
    }
    // Check if CV is required but not provided
    elseif (empty($_POST['selected_cv']) && empty($_FILES['cv']['name'])) {
        $error = "Please upload your CV or select an existing one to apply for this position.";
    }
    
    // If no errors, proceed with application
        require_once $root . 'helpers/job_rules.php';

    if (!$error && !$cvFilename) {
        $error = 'Your CV could not be uploaded. Please try again.';
    }
    if (!$error) {
        $jobCheck = $db->select('jobs', 'status, deadline', 'id = ?', [$jobId]);
        if (!$jobCheck || !job_accepts_applications($jobCheck[0])) {
            $error = 'This job is no longer accepting applications.';
        }
    }

    if (!$error) {
        // Classify first, so the transaction stays short
        try {
            $prediction = ResumeClassifier::predict(CV_UPLOAD_DIR . $cvFilename, $cvFilename);
        } catch (Throwable $e) {
            error_log('Prediction failed: ' . $e->getMessage());
            $prediction = null;
        }

        // If saving with the prediction fails, roll back and save the application alone
        $saved = false;
        foreach ($prediction ? [$prediction, null] : [null] as $p) {
            try {
                $db->beginTransaction();
                $data = [
                    'job_id' => $jobId, 'user_id' => $userId, 'cover_letter' => $cover,
                    'cv_filename' => $cvFilename, 'status' => 'Pending', 'applied_at' => date('Y-m-d H:i:s'),
                ];
                if ($p) {
                    $data += [
                        'predicted_category' => $p['category'],
                        'confidence_score'   => round($p['confidence'] * 100, 2),
                        'match_level'        => $p['match_level'],
                        'job_match'          => compute_job_match($db, $p['category'], $p['match_level'], $job->category_id),
                        'top_predictions'    => json_encode($p['top_predictions']),
                    ];
                }
                $applicationId = $db->insert('applications', $data);

                if ($p) {
                    $db->insert('prediction_log', [
                        'application_id'      => $applicationId,
                        'user_id'             => $userId,
                        'cv_filename'         => $cvFilename,
                        'predicted_category'  => $p['category'],
                        'confidence_score'    => $data['confidence_score'],
                        'match_level'         => $p['match_level'],
                        'job_match'           => $data['job_match'],
                        'top_predictions'     => $data['top_predictions'],
                        'model_name'          => $p['model_name'],
                        'model_version'       => $p['model_version'] ?? null,
                        'text_length'         => $p['text_length'] ?? null,
                        'inference_ms'        => $p['inference_ms'],
                        'confirmation_status' => 'Pending',
                    ]);
                }
                $db->commit();
                $saved = true;
                $prediction = $p;
                break;
            } catch (Throwable $e) {
                $db->rollBack();
                error_log('Application save failed: ' . $e->getMessage());
            }
        }

        if ($saved) {
            $suggestionHtml = '';
            if ($prediction && $prediction['match_level'] !== 'Low') {
                $suggestionHtml = '<p class="mb-1"><strong>Suggested category:</strong> '
                    . htmlspecialchars(pretty_category($prediction['category'])) . '</p>'
                    . '<p class="small text-muted">This is an automatic estimate from your CV text. '
                    . 'It can be wrong and does not decide your application.</p>';
            }
            echo '<div class="container py-5"><div class="alert alert-success">
                    <h4 class="alert-heading">Application Submitted Successfully!</h4>
                    <p>The employer will review your profile and get back to you soon.</p>'
                    . $suggestionHtml . '<hr>
                    <a href="main.php?page=jobs" class="btn btn-outline-success">Browse More Jobs</a>
                    <a href="main.php?page=my_applications" class="btn btn-success">View My Applications</a>
                  </div></div>';
            return;
        }

        // Remove only a file uploaded just now, never a saved CV
        if (!empty($_FILES['cv']['name']) && is_file(CV_UPLOAD_DIR . $cvFilename)) {
            unlink(CV_UPLOAD_DIR . $cvFilename);
        }
        $error = 'We could not save your application. Please try again.';
    }
    if (!$error) {
        // ✅ DOUBLE-CHECK JOB IS STILL OPEN BEFORE APPLYING (prevent race condition)
        $jobCheck = $db->select('jobs', 'status, deadline', 'id = ?', [$jobId]);
if ($jobCheck && !job_accepts_applications($jobCheck[0])) {
            $error = 'This job is no longer accepting applications.';
        } else {
            $data = [
                'job_id' => $jobId,
                'user_id' => $userId,
                'cover_letter' => $cover,
                'cv_filename' => $cvFilename,
                'status' => 'Pending',
                'applied_at' => date('Y-m-d H:i:s')
            ];
            
                        try {
                $insert = $db->insert('applications', $data);

                if ($insert) {

                                        // ---------- resume classification ----------
                    // Runs AFTER the application is saved. Any failure here is
                    // swallowed, so the application itself always succeeds.
                    $prediction = null;

                    try {
                        $prediction = ResumeClassifier::predict(
                            CV_UPLOAD_DIR . $cvFilename,
                            $cvFilename
                        );

                        if ($prediction !== null) {
    $confidencePct = round($prediction['confidence'] * 100, 2);
    $topJson = json_encode($prediction['top_predictions']);

    // NEW: category match flag
    $jobMatch = compute_job_match($db, $prediction['category'], $prediction['match_level'], $job->category_id);

    // Full audit record
    $db->insert('prediction_log', [
        'application_id'      => $insert,
        'user_id'             => $userId,
        'cv_filename'         => $cvFilename,
        'predicted_category'  => $prediction['category'],
        'confidence_score'    => $confidencePct,
        'match_level'         => $prediction['match_level'],
        'job_match'           => $jobMatch,              // NEW
        'top_predictions'     => $topJson,
        'model_name'          => $prediction['model_name'],
        'inference_ms'        => $prediction['inference_ms'],
        'confirmation_status' => 'Pending',
    ]);

    // Quick-access copy for the employer's applicant list
    $db->update(
        'applications',
        [
            'predicted_category' => $prediction['category'],
            'confidence_score'   => $confidencePct,
            'match_level'        => $prediction['match_level'],
            'job_match'          => $jobMatch,           // NEW
            'top_predictions'    => $topJson,
        ],
        'id = ?',
        [$insert]
    );
}
                    } catch (Throwable $e) {
                        error_log('Prediction step failed: ' . $e->getMessage());
                        $prediction = null;
                    }

                    // Seekers see only the category name, and only when the match
                    // level is High or Medium. Employers get the full detail.
                    $suggestionHtml = '';
                    if ($prediction !== null && $prediction['match_level'] !== 'Low') {
                                                $prettyCategory = pretty_category($prediction['category']);
                        $suggestionHtml =
                            '<p class="mb-1"><strong>Suggested category:</strong> '
                            . htmlspecialchars($prettyCategory) . '</p>'
                            . '<p class="small text-muted">This is only an automatic suggestion '
                            . 'and does not affect your application.</p>';
                    }
                    // ---------- END classification ----------

                    echo '<div class="container py-5">
                            <div class="alert alert-success">
                                <h4 class="alert-heading">Application Submitted Successfully!</h4>
                                <p>Your application has been received. The employer will review your profile and get back to you soon.</p>'
                                . $suggestionHtml . '
                                <hr>
                                <div class="d-flex gap-2 flex-wrap">
                                    <a href="main.php?page=jobs" class="btn btn-outline-success">Browse More Jobs</a>
                                    <a href="main.php?page=profile" class="btn btn-success">View My Applications</a>
                                </div>
                            </div>
                          </div>';
                    return;
                }
            } catch (PDOException $e) {
                // Delete uploaded file if database operation failed
                if ($cvFilename && file_exists(CV_UPLOAD_DIR . $cvFilename)) {
                    unlink(CV_UPLOAD_DIR . $cvFilename);
                }
                error_log('Application database operation failed: ' . $e->getMessage());
                $error = 'Could not submit your application. Please try again.';
            }
        }
    }
    
    if ($error) {
        echo '<div class="container py-5"><div class="alert alert-danger">' . htmlspecialchars($error) . '</div></div>';
    }
}

// Get user's CVs
$userCvs = $db->select('user_cvs', '*', 'user_id = ?', [$userId], 'ORDER BY is_default DESC, uploaded_at DESC');
$hasExistingCvs = !empty($userCvs);

// Get user profile to prefill information
$user = $db->select('users', '*', 'id = ?', [$userId]);
$user = $user ? $user[0] : null;
?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3 class="text-primary">Apply for Position</h3>
                <a href="main.php?page=job_details&id=<?= $jobId ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Job
                </a>
            </div>
            
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0"><?= htmlspecialchars($job->title) ?></h5>
                    <?php if (!empty($job->posted_by)): ?>
                    <p class="text-muted mb-0"><?= htmlspecialchars($job->posted_by) ?></p>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <?php if (!empty($job->description)): ?>
                    <h6 class="text-muted">Job Description</h6>
                    <p class="card-text"><?= nl2br(htmlspecialchars($job->description)) ?></p>
                    <?php endif; ?>
                    
                    <?php if (!empty($job->requirements)): ?>
                    <h6 class="text-muted mt-3">Requirements</h6>
                    <p class="card-text"><?= nl2br(htmlspecialchars($job->requirements)) ?></p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card shadow-sm">
                <div class="card-header bg-light">
                    <h5 class="card-title mb-0">Application Form</h5>
                </div>
                <div class="card-body">
                    <?php
require_once $root . 'helpers/profile_completion.php';
$profileCheck = seeker_profile_status($db, $userId);
$profileGaps = array_diff($profileCheck['missing'], ['a CV']); // the CV is uploaded on this form
if ($profileGaps): ?>
    <div class="alert alert-warning mb-4">
        <strong>Your profile is incomplete.</strong>
        Missing: <?= htmlspecialchars(implode(', ', $profileGaps)) ?>.
        Employers see your profile when you apply.
        <a href="main.php?page=profile" class="alert-link">Complete it first</a>, or apply now and finish later.
    </div>
<?php endif; ?>
                    <?php if ($user): ?>
                    <div class="alert alert-info mb-4">
                        <h6 class="alert-heading">Your Application Profile</h6>
                        <div class="row">
                            <div class="col-md-6">
                                <strong>Name:</strong> <?= htmlspecialchars($user->name ?? $user->username) ?>
                            </div>
                            <div class="col-md-6">
                                <strong>Email:</strong> <?= htmlspecialchars($user->email) ?>
                            </div>
                        </div>
                        <div class="mt-2">
                            <a href="main.php?page=profile" class="btn btn-sm btn-outline-primary">Update Profile</a>
                        </div>
                    </div>
                    <?php endif; ?>

                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf" value="<?= Session::csrfToken() ?>">
                        <!-- CV Attachment Section -->
                        <div class="mb-4">
                            <label class="form-label">CV Attachment</label>
                            
                            <?php if ($hasExistingCvs): ?>
                                <div class="mb-3">
                                    <label class="form-label">Select from your CVs:</label>
                                    <select name="selected_cv" class="form-select">
                                        <option value="">-- Select a CV --</option>
                                        <?php foreach ($userCvs as $cv): ?>
                                            <option value="<?= $cv->id ?>" <?= $cv->is_default ? 'selected' : '' ?>>
                                                <?= htmlspecialchars($cv->cv_original_name) ?> <?= $cv->is_default ? '(Default)' : '' ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="text-center mb-3">- OR -</div>
                            <?php endif; ?>
                            
                            <div class="mb-3">
                                <label class="form-label"><?= $hasExistingCvs ? 'Upload new CV:' : 'Upload your CV:' ?></label>
                                <input type="file" class="form-control" id="cv" name="cv" accept=".pdf,.doc,.docx">
                                <div class="form-text">Accepted formats: PDF, DOC, DOCX. Maximum size: 2MB</div>
                            </div>
                            <input type="hidden" name="cv_required" value="1">
                        </div>
                        
                        <div class="mb-4">
                            <label for="cover_letter" class="form-label">Cover Letter <span class="text-muted">(Optional)</span></label>
                            <textarea name="cover_letter" id="cover_letter" class="form-control" rows="8" 
                                placeholder="Tell the employer why you're a good fit for this position..."><?= isset($_POST['cover_letter']) ? htmlspecialchars($_POST['cover_letter']) : '' ?></textarea>
                            <div class="form-text">Maximum 2000 characters. <span id="char_count">0/2000</span></div>
                        </div>
                        
                        <div class="d-grid gap-2 d-md-flex justify-content-md-end mt-4">
                            <a href="main.php?page=job_details&id=<?= $jobId ?>" class="btn btn-outline-secondary me-md-2">Cancel</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-send"></i> Submit Application
                            </button>
                        </div>
                    </form>
                </div>
            </div>
            
            <div class="mt-4 p-3 bg-light rounded">
                <h6 class="text-muted">Application Tips</h6>
                <ul class="list-unstyled mb-0">
                    <li><small class="text-muted"><i class="bi bi-lightbulb"></i> Customize your cover letter for this specific job</small></li>
                    <li><small class="text-muted"><i class="bi bi-lightbulb"></i> Highlight relevant skills and experience</small></li>
                    <li><small class="text-muted"><i class="bi bi-lightbulb"></i> Proofread before submitting</small></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const textarea = document.getElementById('cover_letter');
    const charCount = document.getElementById('char_count');
    const cvInput = document.getElementById('cv');
    const cvSelect = document.querySelector('select[name="selected_cv"]');
    
    // Character count for cover letter
    if (textarea && charCount) {
        textarea.addEventListener('input', function() {
            const length = this.value.length;
            charCount.textContent = length + '/2000';
            
            if (length > 2000) {
                charCount.classList.add('text-danger');
            } else {
                charCount.classList.remove('text-danger');
            }
        });
        
        textarea.dispatchEvent(new Event('input'));
    }
    
    // File size validation
    if (cvInput) {
        cvInput.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                const maxSize = 2 * 1024 * 1024; // 2MB
                if (file.size > maxSize) {
                    alert('File is too large. Maximum size is 2MB.');
                    this.value = '';
                }
                
                // Validate file type
                const fileName = file.name.toLowerCase();
                const validExtensions = ['.pdf', '.doc', '.docx'];
                const hasValidExtension = validExtensions.some(ext => fileName.endsWith(ext));
                
                if (!hasValidExtension) {
                    alert('Please select a PDF, DOC or DOCX file.');
                    this.value = '';
                }
                
                // Clear selection if file is uploaded
                if (cvSelect) {
                    cvSelect.value = '';
                }
            }
        });
    }
    
    // Clear file input when a CV is selected
    if (cvSelect && cvInput) {
        cvSelect.addEventListener('change', function() {
            if (this.value) {
                cvInput.value = '';
            }
        });
    }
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
</style>