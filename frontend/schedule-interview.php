<?php
// frontend/schedule-interview.php
// (rendered inside layout/employer-shell-header.php)
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';
require_once $root . 'helpers/notification_helper.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header('Location: main.php?page=login');
    exit();
}

$db             = Database::instantiate();
$application_id = (int) ($_GET['id'] ?? 0);

// One query: the application, only if it belongs to one of this employer's jobs
$found = $db->select(
    'applications a JOIN jobs j ON j.id = a.job_id JOIN users u ON u.id = a.user_id
     LEFT JOIN seeker_profiles sp ON sp.user_id = u.id',
    "a.id, a.user_id, a.status, j.id AS job_id, j.title, j.posted_by, u.email,
     COALESCE(NULLIF(sp.full_name, ''), u.username) AS applicant",
    'a.id = ? AND j.employer_id = ?',
    [$application_id, (int) $_SESSION['user']['id']]
);
if (!$found) {
    echo '<div class="alert alert-danger">Application not found. <a href="main.php?page=applicants" class="alert-link">Back to Applicants</a></div>';
    return;
}
$app  = $found[0];
$back = 'main.php?page=view-applicants&job_id=' . (int) $app->job_id;

if ($app->status !== 'Approved') {
    echo '<div class="alert alert-warning">An interview can only be scheduled for an approved application. '
       . '<a href="' . htmlspecialchars($back) . '" class="alert-link">Back to applicants</a></div>';
    return;
}

if (empty($_SESSION['interview_csrf'])) {
    $_SESSION['interview_csrf'] = bin2hex(random_bytes(32));
}

$types  = ['In-person' => 'In-person', 'Phone' => 'Phone', 'Video' => 'Video call'];
$zone   = new DateTimeZone('Asia/Kathmandu');
$old    = ['interview_date' => '', 'interview_time' => '', 'interview_type' => '', 'location' => '', 'additional_notes' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    foreach (array_keys($old) as $k) {
        $old[$k] = trim($_POST[$k] ?? '');
    }
    if (!hash_equals($_SESSION['interview_csrf'], $_POST['csrf'] ?? '')) {
        $errors[] = 'Your session expired. Please reload the page.';
    }
    $text = $old['interview_date'] . ' ' . $old['interview_time'];
    $when = DateTime::createFromFormat('Y-m-d H:i', $text, $zone);
    if (!$when || $when->format('Y-m-d H:i') !== $text || $when <= new DateTime('now', $zone)) {
        $errors[] = 'Choose a valid date and time in the future.';
    }
    if (!isset($types[$old['interview_type']])) { $errors[] = 'Choose an interview type.'; }
    if ($old['location'] === '' || mb_strlen($old['location']) > 255) { $errors[] = 'Enter the location or details (maximum 255 characters).'; }
    if (mb_strlen($old['additional_notes']) > 1000) { $errors[] = 'Notes must be 1000 characters or fewer.'; }

    if (!$errors) {
        $inserted = $db->insert('interviews', [
            'application_id' => $application_id,
            'interview_date' => $old['interview_date'],
            'interview_time' => $old['interview_time'],
            'interview_type' => $old['interview_type'],
            'location'       => $old['location'],
            'notes'          => $old['additional_notes'],
            'status'         => 'Scheduled',
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
        if ($inserted) {
            $db->update('applications', ['status' => 'Interview Scheduled'], 'id = ?', [$application_id]);

            $message = "You have been invited for an interview for '" . strip_tags($app->title) . "' at " . strip_tags($app->posted_by) . "."
                     . "\nDate: " . $when->format('F j, Y \a\t g:i a')
                     . "\nType: " . $types[$old['interview_type']]
                     . "\nLocation: " . strip_tags($old['location']);
            if ($old['additional_notes'] !== '') {
                $message .= "\n\nAdditional notes: " . strip_tags($old['additional_notes']);
            }
            sendNotification($app->user_id, 'Interview Scheduled', $message, $application_id, 'interview_scheduled');

            header('Location: ' . $back . '&status=interview_scheduled');
            exit();
        }
        $errors[] = 'Could not schedule the interview. Please try again.';
    }
}
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>

<style>
.si .form-label { font-size: .8rem; font-weight: 600; color: #374151; }
.si .form-control, .si .form-select { border: 1px solid var(--sk-border); border-radius: 10px; padding: 10px 14px; font-size: .9rem; }
.si-side { overflow-wrap: anywhere; }
</style>

<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
    <div>
        <h1 class="sk-h1">Schedule interview</h1>
        <p class="sk-sub">The candidate is notified as soon as you confirm.</p>
    </div>
    <a href="<?= $e($back) ?>" class="btn btn-outline-secondary">Back to applicants</a>
</div>

<?php if ($errors): ?>
    <div class="alert alert-danger"><ul class="mb-0">
        <?php foreach ($errors as $err): ?><li><?= $e($err) ?></li><?php endforeach; ?>
    </ul></div>
<?php endif; ?>

<div class="row g-4 si">
    <div class="col-xl-8">
        <form method="post" class="sk-card">
            <input type="hidden" name="csrf" value="<?= $e($_SESSION['interview_csrf']) ?>">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="interview_date">Date</label>
                    <input class="form-control" type="date" id="interview_date" name="interview_date" required min="<?= (new DateTime('now', $zone))->format('Y-m-d') ?>" value="<?= $e($old['interview_date']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="interview_time">Time (Nepal time)</label>
                    <input class="form-control" type="time" id="interview_time" name="interview_time" required value="<?= $e($old['interview_time']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="interview_type">Interview type</label>
                    <select class="form-select" id="interview_type" name="interview_type" required>
                        <option value="">Select a type</option>
                        <?php foreach ($types as $value => $label): ?>
                            <option value="<?= $value ?>" <?= $old['interview_type'] === $value ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="location">Location or details</label>
                    <input class="form-control" id="location" name="location" maxlength="255" required placeholder="Office address, phone number or video link" value="<?= $e($old['location']) ?>">
                </div>
                <div class="col-12">
                    <label class="form-label" for="additional_notes">Notes for the candidate (optional)</label>
                    <textarea class="form-control" id="additional_notes" name="additional_notes" rows="4" maxlength="1000"><?= $e($old['additional_notes']) ?></textarea>
                </div>
            </div>
            <button type="submit" class="sk-btn mt-4">Confirm interview</button>
        </form>
    </div>
    <div class="col-xl-4">
        <div class="sk-card si-side">
            <h2 class="h6 fw-bold mb-3">Candidate</h2>
            <div class="fw-semibold"><?= $e($app->applicant) ?></div>
            <div class="small text-muted mb-3"><?= $e($app->email) ?></div>
            <div class="small text-muted">Position</div>
            <div class="mb-2"><?= $e($app->title) ?></div>
            <div class="small text-muted">Company</div>
            <div><?= $e($app->posted_by) ?></div>
        </div>
    </div>
</div>

<script>
document.getElementById('interview_type').addEventListener('change', function () {
    const hints = { 'In-person': 'Office address', 'Phone': 'Phone number', 'Video': 'Video meeting link' };
    document.getElementById('location').placeholder = hints[this.value] || 'Office address, phone number or video link';
});
</script>