<?php
/**
 * helpers/job_match.php
 *
 * Category match flag: compares the model's predicted resume category with
 * the category of the job applied to. Never throws; any problem returns
 * 'Not comparable' so the application flow is never affected.
 */

/**
 * @param object      $db                 Database instance
 * @param string|null $predictedCategory  e.g. 'INFORMATION-TECHNOLOGY'
 * @param string      $matchLevel         'High' | 'Medium' | 'Low' (model confidence level)
 * @param int         $jobCategoryId      jobs.category_id
 * @return string 'Match' | 'Different' | 'Not comparable'
 */
function compute_job_match($db, $predictedCategory, $matchLevel, $jobCategoryId)
{
    try {
        // Low-confidence predictions are too unreliable to call a match or a mismatch
        if (empty($predictedCategory) || $matchLevel === 'Low') {
            return 'Not comparable';
        }

        $map = $db->select(
            'category_map', '*', 'model_category = ?',
            [strtoupper(trim($predictedCategory))]
        );
        $jobCat = $db->select('job_categories', '*', 'id = ?', [(int) $jobCategoryId]);

        // Model category has no portal equivalent (e.g. CHEF, HR) or job category missing
        if (!$map || !$jobCat) {
            return 'Not comparable';
        }

        return strcasecmp($map[0]->portal_category, $jobCat[0]->name) === 0
            ? 'Match'
            : 'Different';

    } catch (Throwable $e) {
        error_log('compute_job_match failed: ' . $e->getMessage());
        return 'Not comparable';
    }
}

/**
 * Bootstrap badge for the employer's applicant list.
 * Returns '' when there is no flag (e.g. old application, classifier was down).
 */
function job_match_badge($status)
{
    switch ($status) {
        case 'Match':
            return '<span class="badge bg-success" title="Resume category fits this job\'s field">Matches job field</span>';
        case 'Different':
            return '<span class="badge bg-warning text-dark" title="Resume category differs from this job\'s field">Different field</span>';
        case 'Not comparable':
            return '<span class="badge bg-secondary" title="Low model confidence, or no portal equivalent for the predicted category">Not comparable</span>';
        default:
            return '';
    }
}