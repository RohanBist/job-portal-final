<?php
/**
 * helpers/job_rules.php
 *
 * Auto-close rules for jobs:
 *   1. Deadline  - a job accepts applications up to and including its deadline date.
 *   2. Vacancies - a job closes when the number of accepted applicants
 *                  (status 'Approved' or 'Interview Scheduled') reaches jobs.vacancies.
 *
 * auto_close_jobs() is called on every page load (see header.php), so no cron job
 * or MySQL event scheduler is needed.
 */

if (defined('ROOT')) {
    if (!class_exists('Config'))   { require_once ROOT . 'library/Config.php'; }
    if (!class_exists('Database')) { require_once ROOT . 'library/Database.php'; }
}

/** Today's date in Nepal time (Y-m-d), independent of the PHP/XAMPP default timezone. */
function job_today()
{
    return (new DateTime('now', new DateTimeZone('Asia/Kathmandu')))->format('Y-m-d');
}

/** How many applicants have been accepted for this job. */
function job_filled_count($db, $jobId)
{
    $rows = $db->select(
        'applications',
        'COUNT(*) AS c',
        "job_id = ? AND status IN ('Approved', 'Interview Scheduled')",
        [(int) $jobId]
    );
    return $rows ? (int) $rows[0]->c : 0;
}

/**
 * Closes every open job whose deadline has passed or whose vacancies are filled.
 * Safe to call many times; runs at most once per request.
 */
function auto_close_jobs($db = null)
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        $db = $db ?: Database::instantiate();

        // Rule 1: deadline passed (deadline day itself is still open)
        $db->update(
            'jobs',
            ['status' => 'Closed', 'close_reason' => 'Deadline'],
            'status = ? AND deadline IS NOT NULL AND deadline < ?',
            ['Open', job_today()]
        );

        // Rule 2: all vacancies filled
        $db->update(
            'jobs',
            ['status' => 'Closed', 'close_reason' => 'Vacancies filled'],
            "status = ? AND vacancies <= (
                SELECT COUNT(*) FROM applications a
                WHERE a.job_id = jobs.id AND a.status IN ('Approved', 'Interview Scheduled')
             )",
            ['Open']
        );
    } catch (Throwable $e) {
        error_log('auto_close_jobs failed: ' . $e->getMessage());
    }
}

/** True when a job row is open AND its deadline has not passed. */
function job_accepts_applications($job)
{
    if (($job->status ?? '') !== 'Open') {
        return false;
    }
    return empty($job->deadline) || $job->deadline >= job_today();
}

/** Status text for badges, e.g. "Closed (deadline passed)". */
function job_status_text($job)
{
    $status = $job->status ?? '';
    if ($status === 'Closed') {
        if (($job->close_reason ?? '') === 'Deadline') {
            return 'Closed (deadline passed)';
        }
        if (($job->close_reason ?? '') === 'Vacancies filled') {
            return 'Closed (vacancies filled)';
        }
    }
    return $status;
}

/**
 * Can an employer manually re-open this job?
 * @return array [bool allowed, string message]
 */
function job_can_reopen($db, $job)
{
    if (!empty($job->deadline) && $job->deadline < job_today()) {
        return [false, 'The application deadline has passed. Extend the deadline in Edit Job first.'];
    }
    if (job_filled_count($db, $job->id) >= (int) $job->vacancies) {
        return [false, 'All vacancies are filled. Increase the number of vacancies in Edit Job first.'];
    }
    return [true, ''];
}

/**
 * After an employer edits deadline/vacancies: re-open a job that the SYSTEM closed
 * if it is allowed to take applications again. Manually closed jobs are left alone.
 * @return bool true if the job was re-opened
 */
function reopen_job_if_possible($db, $jobId)
{
    $rows = $db->select('jobs', '*', 'id = ?', [(int) $jobId]);
    if (!$rows) {
        return false;
    }
    $job = $rows[0];

    if ($job->status !== 'Closed' || !in_array($job->close_reason, ['Deadline', 'Vacancies filled'], true)) {
        return false;
    }
    list($ok) = job_can_reopen($db, $job);
    if (!$ok) {
        return false;
    }
    $db->update('jobs', ['status' => 'Open', 'close_reason' => null], 'id = ?', [(int) $jobId]);
    return true;
}