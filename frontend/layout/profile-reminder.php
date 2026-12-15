<?php
// frontend/layout/profile-reminder.php
// Small, dismissible reminder for job seekers with an incomplete profile.
// Include it inside any seeker page layout.
if (($_SESSION['user']['user_type'] ?? '') === 'seeker'
    && !in_array($page ?? '', ['profile', 'edit_profile', 'apply_job'], true)) {
    require_once ROOT . 'helpers/profile_completion.php';
    $reminder = seeker_profile_status(Database::instantiate(), (int) $_SESSION['user']['id']);
    if ($reminder['percent'] < 100): ?>
        <div id="profileReminder" class="alert alert-warning alert-dismissible fade show py-2 small d-flex flex-wrap align-items-center gap-2" role="alert">
            <span>
                <strong>Your profile is <?= $reminder['percent'] ?>% complete.</strong>
                Add your <?= htmlspecialchars(implode(', ', $reminder['missing'])) ?>.
            </span>
            <a href="main.php?page=profile" class="alert-link">Complete profile</a>
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <script>
        (function () {
            var box = document.getElementById('profileReminder');
            try { if (sessionStorage.getItem('profileReminderHidden')) { box.remove(); return; } } catch (e) {}
            box.addEventListener('closed.bs.alert', function () {
                try { sessionStorage.setItem('profileReminderHidden', '1'); } catch (e) {}
            });
        })();
        </script>
    <?php endif;
}