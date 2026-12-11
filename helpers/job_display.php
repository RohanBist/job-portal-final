<?php
/**
 * helpers/job_display.php
 * Small display helpers for the extra job fields (salary range, skills).
 */

/** "NPR 60,000 - 90,000 / month", "NPR 60,000 / month" or "Salary negotiable". */
function job_salary_text($job)
{
    $min = $job->salary ?? '';
    $max = $job->salary_max ?? '';
    $min = (is_numeric($min) && $min !== '') ? (float) $min : null;
    $max = (is_numeric($max) && $max !== '') ? (float) $max : null;

    if ($min !== null && $max !== null && $max > $min) {
        return 'NPR ' . number_format($min) . ' - ' . number_format($max) . ' / month';
    }
    if ($min !== null) {
        return 'NPR ' . number_format($min) . ' / month';
    }
    if ($max !== null) {
        return 'Up to NPR ' . number_format($max) . ' / month';
    }
    return 'Salary negotiable';
}

/** Required skills as an array of strings. */
function job_skills_list($job)
{
    $raw = trim((string) ($job->skills ?? ''));
    if ($raw === '') {
        return [];
    }
    $out = [];
    foreach (explode(',', $raw) as $s) {
        $s = trim($s);
        if ($s !== '') {
            $out[] = $s;
        }
    }
    return $out;
}