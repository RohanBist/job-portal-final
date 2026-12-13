<?php
/**
 * helpers/seeker_profile.php
 * Profile strength for job seekers (used by the profile page and the dashboard).
 */

/**
 * @return array ['percent' => int 0-100, 'missing' => [label, ...] (most valuable first)]
 */
function seeker_profile_strength($db, $userId)
{
    $userId = (int) $userId;

    $p = $db->select('seeker_profiles', '*', 'user_id = ?', [$userId]);
    $p = $p ? $p[0] : null;
    $skills = $db->select('seeker_skills', 'COUNT(*) AS c', 'user_id = ?', [$userId]);
    $exp    = $db->select('seeker_experience', 'COUNT(*) AS c', 'user_id = ?', [$userId]);
    $cvs    = $db->select('user_cvs', 'COUNT(*) AS c', 'user_id = ?', [$userId]);

    $filled = function ($field) use ($p) {
        return $p && trim((string) ($p->$field ?? '')) !== '';
    };

    // label, weight, done
    $items = [
        ['a professional headline',         15, $filled('headline')],
        ['your skills',                     15, $skills && (int) $skills[0]->c > 0],
        ['your experience or education',    15, $exp && (int) $exp[0]->c > 0],
        ['a CV',                            15, $cvs && (int) $cvs[0]->c > 0],
        ['your full name',                  10, $filled('full_name')],
        ['your phone number',               10, $filled('phone')],
        ['your location',                   10, $filled('location')],
        ['a portfolio or LinkedIn link',    10, $filled('portfolio_url')],
    ];

    $percent = 0;
    $missing = [];
    foreach ($items as $it) {
        if ($it[2]) {
            $percent += $it[1];
        } else {
            $missing[] = $it[0];
        }
    }
    return ['percent' => $percent, 'missing' => $missing];
}