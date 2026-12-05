<?php
//if (session_status() === PHP_SESSION_NONE) session_start();
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/notification_helper.php';

// Only employers allowed
if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit();
}

// Validate application ID
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Invalid request.");
}
$application_id = (int) $_GET['id'];

$db = Database::instantiate();

// Get application info
$applicationResult = $db->select("applications", "*", "id = ?", [$application_id]);
$application = is_array($applicationResult) && !empty($applicationResult) ? $applicationResult[0] : null;

if (!$application) {
    die("Application not found.");
}

// Get job info to verify ownership
$job = $db->select("jobs", "*", "id = ?", [$application->job_id]);
$job = $job ? $job[0] : null;

if (!$job || $job->employer_id != $_SESSION['user']['id']) {
    die("Unauthorized access.");
}

// Get applicant info
// Ensure select() returns an array; if not, fix Database class.
// If select() returns void, replace with a fetch method or correct implementation.
$applicantResult = $db->select("users", "*", "id = ?", [$application->user_id]);
$applicant = is_array($applicantResult) && !empty($applicantResult) ? $applicantResult[0] : null;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $interview_date = $_POST['interview_date'];
    $interview_time = $_POST['interview_time'];
    $interview_type = $_POST['interview_type'];
    $location = $_POST['location'];
    $additional_notes = $_POST['additional_notes'];
    
    // Create interview record (you'll need to create an interviews table)
    $interview_data = [
        'application_id' => $application_id,
        'interview_date' => $interview_date,
        'interview_time' => $interview_time,
        'interview_type' => $interview_type,
        'location' => $location,
        'notes' => $additional_notes,
        'status' => 'Scheduled',
        'created_at' => date('Y-m-d H:i:s')
    ];
    
    // Create interviews table if it doesn't exist:
    // CREATE TABLE interviews (
    //     id INT AUTO_INCREMENT PRIMARY KEY,
    //     application_id INT NOT NULL,
    //     interview_date DATE NOT NULL,
    //     interview_time TIME NOT NULL,
    //     interview_type VARCHAR(50) NOT NULL,
    //     location VARCHAR(255) NOT NULL,
    //     notes TEXT NULL,
    //     status VARCHAR(20) DEFAULT 'Scheduled',
    //     created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    //     FOREIGN KEY (application_id) REFERENCES applications(id) ON DELETE CASCADE
    // );
    
    $inserted = $db->insert('interviews', $interview_data);
    
    if ($inserted) {
        // Send notification to job seeker
        $jobTitle = htmlspecialchars($job->title);
        $companyName = htmlspecialchars($job->posted_by);
        $datetime = date('F j, Y \a\t g:i a', strtotime("$interview_date $interview_time"));
        
        $title = "Interview Scheduled";
        $message = "You have been invited for an interview for '{$jobTitle}' at {$companyName}. 
                   \nDate: {$datetime}
                   \nType: {$interview_type}
                   \nLocation: {$location}";
        
        if (!empty($additional_notes)) {
            $message .= "\n\nAdditional Notes: {$additional_notes}";
        }
        
        sendNotification(
            $application->user_id, 
            $title, 
            $message, 
            $application_id, 
            'interview_scheduled'
        );
        
        // Update application status
        $db->update("applications", ["status" => "Interview Scheduled"], "id = ?", [$application_id]);
        
        // Redirect back to applicants page
        header("Location: main.php?page=view-applicants&job_id=" . $job->id . "&status=interview_scheduled");
        exit();
    }
}

?>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h3>Schedule Interview</h3>
                <a href="main.php?page=view-applicants&job_id=<?= $job->id ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left"></i> Back to Applicants
                </a>
            </div>
            
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <h5 class="card-title mb-0">Interview Details</h5>
                </div>
                <div class="card-body">
                    <div class="mb-4">
                        <h6>Applicant: <?= htmlspecialchars($applicant->username) ?></h6>
                        <h6>Position: <?= htmlspecialchars($job->title) ?></h6>
                        <h6>Company: <?= htmlspecialchars($job->posted_by) ?></h6>
                    </div>
                    
                    <form method="post">
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="interview_date" class="form-label">Interview Date</label>
                                <input type="date" class="form-control" id="interview_date" name="interview_date" required 
                                       min="<?= date('Y-m-d') ?>">
                            </div>
                            <div class="col-md-6">
                                <label for="interview_time" class="form-label">Interview Time</label>
                                <input type="time" class="form-control" id="interview_time" name="interview_time" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="interview_type" class="form-label">Interview Type</label>
                            <select class="form-select" id="interview_type" name="interview_type" required>
                                <option value="">Select Interview Type</option>
                                <option value="In-person">In-person</option>
                                <option value="Phone">Phone</option>
                                <option value="Video">Video Call</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="location" class="form-label">Location/Details</label>
                            <input type="text" class="form-control" id="location" name="location" required 
                                   placeholder="Office address, phone number, or video link">
                        </div>
                        
                        <div class="mb-3">
                            <label for="additional_notes" class="form-label">Additional Notes (Optional)</label>
                            <textarea class="form-control" id="additional_notes" name="additional_notes" rows="3" 
                                      placeholder="Any special instructions for the candidate"></textarea>
                        </div>
                        
                        <div class="d-grid">
                            <button type="submit" class="btn btn-primary">Schedule Interview</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
// Set minimum time to current time
document.addEventListener('DOMContentLoaded', function() {
    const today = new Date();
    const timeInput = document.getElementById('interview_time');
    
    // Set default time to next hour
    const nextHour = new Date(today.getTime() + 60 * 60 * 1000);
    const hours = nextHour.getHours().toString().padStart(2, '0');
    const minutes = nextHour.getMinutes().toString().padStart(2, '0');
    
    timeInput.value = `${hours}:${minutes}`;
    
    // Update time validation when date changes
    const dateInput = document.getElementById('interview_date');
    dateInput.addEventListener('change', function() {
        const selectedDate = new Date(this.value);
        const today = new Date();
        
        if (selectedDate.toDateString() === today.toDateString()) {
            // If today is selected, set minimum time to current time
            const hours = today.getHours().toString().padStart(2, '0');
            const minutes = today.getMinutes().toString().padStart(2, '0');
            timeInput.min = `${hours}:${minutes}`;
        } else {
            timeInput.removeAttribute('min');
        }
    });
});
</script>