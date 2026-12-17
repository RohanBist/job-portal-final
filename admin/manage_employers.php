<?php
require_once __DIR__ . '/_guard.php';
// admin/manage_employers.php - approve or reject employer accounts
require_once ROOT . 'helpers/mailer.php';

$db = Database::instantiate();
$e  = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

$tabs    = ['Pending' => 'Pending', 'Approved' => 'Approved', 'Rejected' => 'Rejected', '' => 'All'];
$status  = array_key_exists($_GET['status'] ?? 'Pending', $tabs) ? ($_GET['status'] ?? 'Pending') : 'Pending';
if (($_GET['status'] ?? '') === 'all') { $status = ''; }
$search  = trim($_GET['search'] ?? '');
$perPage = 10;

$url = function (array $over = []) use ($status, $search) {
    $args = array_merge(['status' => $status === '' ? 'all' : $status, 'search' => $search, 'p' => 1], $over);
    if (($args['status'] ?? '') === '') { $args['status'] = 'all'; }
    $args = array_filter($args, fn($v) => $v !== '' && $v !== 1 && $v !== 'Pending');
    return 'manage_employers.php' . ($args ? '?' . http_build_query($args) : '');
};

// ---------- approve / reject (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['do'] ?? '', ['approve', 'reject'], true)) {
    $result = 'failed';
    $target = (int) ($_POST['user_id'] ?? 0);
    $reason = trim($_POST['reason'] ?? '');

    $rows = $db->select('users u LEFT JOIN companies c ON c.user_id = u.id',
        'u.id, u.username, u.email, u.email_verified_at, c.company_name',
        "u.id = ? AND u.user_type = 'employer'", [$target]);

    if (!Session::csrfValid($_POST['csrf'] ?? null)) {
        $result = 'token';
    } elseif (!$rows) {
        $result = 'failed';
    } elseif ($_POST['do'] === 'approve' && empty($rows[0]->email_verified_at)) {
        $result = 'unverified';
    } elseif ($_POST['do'] === 'reject' && ($reason === '' || mb_strlen($reason) > 255)) {
        $result = 'noreason';
    } else {
        $emp = $rows[0];
        $name = htmlspecialchars($emp->company_name ?: $emp->username, ENT_QUOTES, 'UTF-8');
        if ($_POST['do'] === 'approve') {
            $db->update('users', ['employer_status' => 'Approved', 'rejection_reason' => null], 'id = ?', [$target]);
            $sent = send_mail($emp->email, 'Your CareerConnect employer account is approved',
                "<p>Hi {$name},</p><p>Your employer account has been approved. You can now log in and post jobs.</p>"
                . '<p><a href="' . HTTP . 'main.php?page=login">Log in to CareerConnect</a></p>');
            $result = $sent ? 'approved' : 'approved_nomail';
        } else {
            $db->update('users', ['employer_status' => 'Rejected', 'rejection_reason' => $reason], 'id = ?', [$target]);
            $sent = send_mail($emp->email, 'Update on your CareerConnect employer account',
                "<p>Hi {$name},</p><p>We could not approve your employer account.</p>"
                . '<p><strong>Reason:</strong> ' . htmlspecialchars($reason, ENT_QUOTES, 'UTF-8') . '</p>'
                . '<p>If you think this is a mistake, please contact the site administrator.</p>');
            $result = $sent ? 'rejected' : 'rejected_nomail';
        }
    }
    $u = $url();
    header('Location: ' . $u . (strpos($u, '?') === false ? '?' : '&') . 'result=' . $result);
    exit();
}

// ---------- counts ----------
$counts = ['Pending' => 0, 'Approved' => 0, 'Rejected' => 0, '' => 0];
foreach ($db->select('users', "COALESCE(employer_status, 'Pending') AS st, COUNT(*) AS n", "user_type = 'employer'", [], 'GROUP BY st') ?: [] as $r) {
    if (isset($counts[$r->st])) { $counts[$r->st] = (int) $r->n; }
    $counts[''] += (int) $r->n;
}

// ---------- list ----------
$from   = 'users u LEFT JOIN companies c ON c.user_id = u.id';
$where  = ["u.user_type = 'employer'"];
$params = [];
if ($status !== '') { $where[] = "COALESCE(u.employer_status, 'Pending') = ?"; $params[] = $status; }
if ($search !== '') { $where[] = '(u.username LIKE ? OR u.email LIKE ? OR c.company_name LIKE ?)'; array_push($params, "%$search%", "%$search%", "%$search%"); }
$whereSql = implode(' AND ', $where);

$r      = $db->select($from, 'COUNT(*) AS n', $whereSql, $params);
$total  = $r ? (int) $r[0]->n : 0;
$pages  = max(1, (int) ceil($total / $perPage));
$pageNo = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pageNo - 1) * $perPage;
$list   = $db->select($from,
    "u.id, u.username, u.email, u.created_at, u.email_verified_at, u.rejection_reason, COALESCE(u.employer_status, 'Pending') AS st, c.company_name, c.poster_type",
    $whereSql, $params, 'ORDER BY u.created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset) ?: [];

$flash = [
    'approved'        => ['success', 'Employer approved and notified by email.'],
    'approved_nomail' => ['warning', 'Employer approved, but the email could not be sent.'],
    'rejected'        => ['success', 'Employer rejected and notified by email.'],
    'rejected_nomail' => ['warning', 'Employer rejected, but the email could not be sent.'],
    'unverified'      => ['warning', 'This employer has not verified their email yet.'],
    'noreason'        => ['warning', 'Please give a reason (up to 255 characters) when rejecting.'],
    'token'           => ['danger', 'Your session expired. Please try again.'],
    'failed'          => ['danger', 'Something went wrong. Please try again.'],
][$_GET['result'] ?? ''] ?? null;

$badge = ['Pending' => 'warning text-dark', 'Approved' => 'success', 'Rejected' => 'danger'];
$csrf  = Session::csrfToken();

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.me-tab { display: inline-block; padding: 7px 14px; border: 1px solid var(--ad-border); border-radius: 8px; background: #fff; color: var(--ad-text); text-decoration: none; font-size: .85rem; }
.me-tab.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
.me-reject { position: relative; display: inline-block; }
.me-reject summary { list-style: none; cursor: pointer; }
.me-reject summary::-webkit-details-marker { display: none; }
.me-reject form { position: absolute; right: 0; z-index: 20; background: #fff; border: 1px solid var(--ad-border); border-radius: 8px; padding: 10px; width: 260px; box-shadow: 0 8px 20px rgba(15,23,42,.12); text-align: left; }
.me-page { min-width: 34px; height: 34px; border: 1px solid var(--ad-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--ad-text); text-decoration: none; font-size: .85rem; background: #fff; }
.me-page.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
</style>

<div class="container-fluid p-4">
    <div class="mb-4">
        <h1 class="h3 fw-bold mb-1">Employer approvals</h1>
        <p class="text-muted mb-0">Review new employer accounts before they can post jobs.</p>
    </div>

    <?php if ($flash): ?><div class="alert alert-<?= $flash[0] ?>"><?= $e($flash[1]) ?></div><?php endif; ?>

    <div class="card p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($tabs as $key => $label): ?>
                    <a class="me-tab <?= $status === $key ? 'active' : '' ?>" href="<?= $e($url(['status' => $key, 'p' => 1])) ?>"><?= $label ?> (<?= $counts[$key] ?>)</a>
                <?php endforeach; ?>
            </div>
            <form method="get" class="d-flex gap-2">
                <input type="hidden" name="status" value="<?= $status === '' ? 'all' : $e($status) ?>">
                <input type="search" name="search" class="form-control" placeholder="Search company, name or email" value="<?= $e($search) ?>">
                <button class="btn btn-outline-primary" type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 no-dt">
                <thead><tr><th>Employer</th><th>Email</th><th>Type</th><th>Joined</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (!$list): ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">No employers here.</td></tr>
                <?php endif; ?>
                <?php foreach ($list as $u): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= $e($u->company_name ?: $u->username) ?></div>
                            <small class="text-muted">@<?= $e($u->username) ?></small>
                        </td>
                        <td>
                            <?= $e($u->email) ?>
                            <div><?= $u->email_verified_at
                                ? '<small class="text-success"><i class="fas fa-circle-check me-1"></i>Verified</small>'
                                : '<small class="text-danger"><i class="fas fa-circle-xmark me-1"></i>Not verified</small>' ?></div>
                        </td>
                        <td><?= $e(ucfirst($u->poster_type ?: 'company')) ?></td>
                        <td class="text-nowrap"><?= date('M j, Y', strtotime($u->created_at)) ?></td>
                        <td>
                            <span class="badge bg-<?= $badge[$u->st] ?? 'secondary' ?>"><?= $e($u->st) ?></span>
                            <?php if ($u->st === 'Rejected' && $u->rejection_reason): ?>
                                <div class="small text-muted mt-1"><?= $e($u->rejection_reason) ?></div>
                            <?php endif; ?>
                        </td>
                        <td class="text-end text-nowrap">
                            <?php if ($u->st !== 'Approved'): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Approve this employer?')">
                                    <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $u->id ?>">
                                    <button name="do" value="approve" class="btn btn-sm btn-success" <?= $u->email_verified_at ? '' : 'disabled title="Email not verified yet"' ?>>Approve</button>
                                </form>
                            <?php endif; ?>
                            <?php if ($u->st !== 'Rejected'): ?>
                                <details class="me-reject">
                                    <summary class="btn btn-sm btn-outline-danger"><?= $u->st === 'Approved' ? 'Revoke' : 'Reject' ?></summary>
                                    <form method="post">
                                        <input type="hidden" name="csrf" value="<?= $e($csrf) ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $u->id ?>">
                                        <label class="form-label small mb-1">Reason (sent to the employer)</label>
                                        <input type="text" name="reason" class="form-control form-control-sm mb-2" maxlength="255" required>
                                        <button name="do" value="reject" class="btn btn-sm btn-danger w-100">Confirm</button>
                                    </form>
                                </details>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
            <span class="small text-muted"><?= $total ? 'Showing ' . ($offset + 1) . '-' . ($offset + count($list)) . ' of ' . $total : 'No results' ?></span>
            <?php if ($pages > 1): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="me-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= $e($url(['p' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>