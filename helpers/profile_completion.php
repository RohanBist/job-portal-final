<?php
// helpers/profile_completion.php
// How complete a job seeker's profile is, and what is still missing.
function seeker_profile_status($db, $userId)
{
    $rows = $db->select('seeker_profiles', '*', 'user_id = ?', [(int) $userId]);
    $profile = $rows ? $rows[0] : null;

    $fields = [
        'full_name' => 'full name',
        'phone'     => 'phone number',
        'location'  => 'location',
        'headline'  => 'professional headline',
    ];

    $done = 0;
    $missing = [];
    foreach ($fields as $column => $label) {
        if ($profile && trim((string) $profile->$column) !== '') {
            $done++;
        } else {
            $missing[] = $label;
        }
    }

    if ($db->select('user_cvs', 'id', 'user_id = ?', [(int) $userId], 'LIMIT 1')) {
        $done++;
    } else {
        $missing[] = 'a CV';
    }

    $total = count($fields) + 1;
    return [
        'percent' => (int) round($done / $total * 100),
        'missing' => $missing,
        // false until the person has saved a name, i.e. a brand-new account
        'started' => $profile && trim((string) $profile->full_name) !== '',
    ];
}