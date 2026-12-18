<?php
// frontend/manage-jobs.php
require_once $root . 'configs/configs.php';
require_once $root . 'autoload.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['user_type'] !== 'employer') {
    header("Location: main.php?page=login");
    exit();
}

$db = Database::instantiate();
$jobs = $db->select(
    "jobs j",
    "j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS applicant_count",
    "j.employer_id = ?",
    [$_SESSION['user']['id']],
    "ORDER BY j.posted_at DESC"
) ?: [];

$counts = ['Open' => 0, 'Draft' => 0, 'Closed' => 0];
$latestDraft = null;
foreach ($jobs as $job) {
    if (isset($counts[$job->status])) $counts[$job->status]++;
    if ($job->status === 'Draft' && !$latestDraft) $latestDraft = $job;
}
$labels = ['Open' => 'Active', 'Draft' => 'Draft', 'Closed' => 'Closed'];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$csrf = Session::csrfToken();
?>
<style>
.mj{padding:28px 20px;color:#334155}
.mj h1{font-size:1.75rem;font-weight:700;color:#111c2d;margin:0}
.mj-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:24px}
.mj-head p{margin:6px 0 0;color:#64748b}
.mj-btn{background:#3157d5;color:#fff;padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:600}
.mj-btn:hover{color:#fff;background:#2745b0}
.mj-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:18px}
.mj-box{background:#fff;border:1px solid #e2e8f0;border-radius:12px;padding:18px}
.mj-stats b{font-size:1.6rem;color:#3157d5;margin-right:10px;vertical-align:middle}
.mj-tabs{display:flex;gap:20px;border-bottom:1px solid #e2e8f0;margin-bottom:12px}
.mj-tabs button{background:none;border:0;border-bottom:2px solid transparent;padding:8px 0;color:#64748b}
.mj-tabs button.on{color:#3157d5;border-color:#3157d5;font-weight:600}
.mj-tools{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;margin-bottom:12px}
.mj-tools input{max-width:280px}
.mj-wrap{border:1px solid #e2e8f0;border-radius:10px}
.mj table{width:100%;font-size:.88rem}
.mj th{background:#f8fafc;color:#64748b;font-size:.75rem;padding:10px 12px}
.mj td{padding:11px 12px;border-top:1px solid #e2e8f0;vertical-align:middle}
.mj td small{display:block;color:#64748b}
.mj-pill{padding:4px 10px;border-radius:6px;font-size:.75rem;font-weight:600}
.mj-Open{background:#e7f8f1;color:#047857}
.mj-Draft{background:#fef3c7;color:#92400e}
.mj-Closed{background:#f1f5f9;color:#475569}
.mj-actions{display:flex;gap:12px;align-items:center;white-space:nowrap}
.mj-actions a{text-decoration:none}
.mj-actions details{position:relative}
.mj-actions summary{list-style:none;cursor:pointer;padding:0 8px}
.mj-menu{position:absolute;right:0;z-index:20;background:#fff;border:1px solid #e2e8f0;border-radius:8px;min-width:160px;padding:4px;box-shadow:0 8px 20px rgba(15,23,42,.12)}
.mj-menu button,.mj-menu a{display:block;width:100%;text-align:left;background:none;border:0;padding:7px 10px}
.mj-foot{display:flex;justify-content:space-between;align-items:center;margin-top:12px;font-size:.85rem;color:#64748b}
.mj-note{margin-top:18px;background:#eef2ff;border-radius:10px;padding:14px 18px;color:#3157d5}
@media(max-width:768px){.mj-wrap{overflow-x:auto}.mj table{min-width:640px}}
</style>

<div class="mj">
    <div class="mj-head">
        <div>
            <h1>Manage jobs</h1>
            <p>Keep every opportunity up to date, from first draft to final hire.</p>
        </div>
        <a class="mj-btn" href="main.php?page=post_job">+ Post a job</a>
    </div>

    <div class="mj-stats">
        <div class="mj-box"><b><?= $counts['Open'] ?></b>Active jobs</div>
        <div class="mj-box"><b><?= $counts['Draft'] ?></b>Drafts to finish</div>
        <div class="mj-box"><b><?= $counts['Closed'] ?></b>Closed jobs</div>
    </div>

    <div class="mj-box">
        <div class="mj-tabs">
            <button type="button" class="on" data-tab="Open">Active (<?= $counts['Open'] ?>)</button>
            <button type="button" data-tab="Draft">Drafts (<?= $counts['Draft'] ?>)</button>
            <button type="button" data-tab="Closed">Closed (<?= $counts['Closed'] ?>)</button>
        </div>
        <div class="mj-tools">
            <input type="search" id="mjSearch" class="form-control" placeholder="Search by job title" aria-label="Search by job title">
            <button type="button" id="mjSort" class="btn btn-outline-primary btn-sm">Newest first</button>
        </div>
        <div class="mj-wrap">
            <table>
                <thead><tr><th>Job title</th><th>Applications</th><th>Deadline</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody id="mjBody">
                <?php foreach ($jobs as $job):
                    $deadline = $job->deadline ?? $job->application_deadline ?? null;
                    $meta = implode(' · ', array_filter([$job->location ?? '', $job->work_mode ?? '', $job->type ?? '']));
                    $id = (int) $job->id;
                ?>
                    <tr data-status="<?= $e($job->status) ?>" data-title="<?= $e($job->title) ?>" data-time="<?= strtotime($job->posted_at) ?>">
                        <td><strong><?= $e($job->title) ?></strong><small><?= $e($meta) ?></small></td>
                        <td><?= (int) $job->applicant_count ?> <?= $job->applicant_count == 1 ? 'applicant' : 'applicants' ?></td>
                        <td><?= $deadline ? date('d M Y', strtotime($deadline)) : 'Not set' ?></td>
                        <td><span class="mj-pill mj-<?= $e($job->status) ?>"><?= $e($labels[$job->status] ?? $job->status) ?></span></td>
                        <td>
                            <div class="mj-actions">
                                <a href="main.php?page=view-applicants&job_id=<?= $id ?>">View applicants</a>
                                <a href="main.php?page=edit-job&id=<?= $id ?>">Edit</a>
                                <details>
                                    <summary aria-label="More actions">⋯</summary>
                                    <div class="mj-menu">
                                        <?php foreach (['Open' => 'Reopen / publish', 'Draft' => 'Move to drafts', 'Closed' => 'Close job'] as $status => $text):
                                            if ($status === $job->status || ($status === 'Open' && $job->status === 'Draft')) continue; ?>
                                            <button type="button" data-id="<?= $id ?>" data-set="<?= $status ?>"><?= $text ?></button>
                                        <?php endforeach; ?>
                                       <form method="post" action="main.php?page=delete-job" onsubmit="return confirm('Delete this job?')">
    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
    <input type="hidden" name="id" value="<?= $id ?>">
    <button class="text-danger">Delete</button>
</form>
                                    </div>
                                </details>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                    <tr id="mjEmpty" hidden><td colspan="5" class="text-center text-muted">No jobs to show here.</td></tr>
                </tbody>
            </table>
        </div>
        <div class="mj-foot">
            <span id="mjCount"></span>
            <span>
                <button type="button" class="btn btn-sm btn-light" id="mjPrev" aria-label="Previous page">‹</button>
                <span id="mjPage"></span>
                <button type="button" class="btn btn-sm btn-light" id="mjNext" aria-label="Next page">›</button>
            </span>
        </div>
    </div>

    <?php if ($latestDraft): ?>
        <div class="mj-note">
            <strong><?= $counts['Draft'] == 1 ? 'One draft is' : $counts['Draft'] . ' drafts are' ?> waiting for you</strong><br>
            <a href="main.php?page=edit-job&id=<?= (int) $latestDraft->id ?>"><?= $e($latestDraft->title) ?></a>. Finish the details and publish it.
        </div>
    <?php endif; ?>
</div>

<script>
(() => {
    const body = document.getElementById('mjBody');
    const empty = document.getElementById('mjEmpty');
    const rows = [...body.querySelectorAll('tr[data-status]')];
    const search = document.getElementById('mjSearch');
    const el = id => document.getElementById(id);
    const size = 10;
    let tab = 'Open', newest = true, page = 1;

    function render() {
        const q = search.value.trim().toLowerCase();
        const list = rows
            .filter(r => r.dataset.status === tab && r.dataset.title.toLowerCase().includes(q))
            .sort((a, b) => newest ? b.dataset.time - a.dataset.time : a.dataset.time - b.dataset.time);
        const pages = Math.max(1, Math.ceil(list.length / size));
        page = Math.min(page, pages);
        const shown = list.slice((page - 1) * size, page * size);
        rows.forEach(r => r.hidden = true);
        shown.forEach(r => { r.hidden = false; body.insertBefore(r, empty); });
        empty.hidden = list.length > 0;
        el('mjCount').textContent = `Showing ${shown.length} of ${list.length} jobs`;
        el('mjPage').textContent = `${page} / ${pages}`;
        el('mjPrev').disabled = page === 1;
        el('mjNext').disabled = page === pages;
    }

    document.querySelectorAll('[data-tab]').forEach(b => b.onclick = () => {
        document.querySelectorAll('[data-tab]').forEach(x => x.classList.toggle('on', x === b));
        tab = b.dataset.tab; page = 1; render();
    });
    search.oninput = () => { page = 1; render(); };
    el('mjSort').onclick = e => { newest = !newest; e.target.textContent = newest ? 'Newest first' : 'Oldest first'; render(); };
    el('mjPrev').onclick = () => { page--; render(); };
    el('mjNext').onclick = () => { page++; render(); };

    document.querySelectorAll('[data-set]').forEach(b => b.onclick = async () => {
        try {
            const res = await fetch('frontend/update-job-status.php', {
                method: 'POST',
               body: new URLSearchParams({ id: b.dataset.id, status: b.dataset.set, csrf: '<?= $csrf ?>' })
            });
            const data = await res.json();
            if (!data.success) throw new Error(data.error);
            location.reload();
        } catch (err) {
            alert('Could not update the job status. ' + err.message);
        }
    });
    render();
})();
</script>