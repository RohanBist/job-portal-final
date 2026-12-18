<?php
require_once __DIR__ . '/_guard.php';
// admin/manage_users.php
if (session_status() === PHP_SESSION_NONE) {
    session_name('JOB_PORTAL_ADMIN_SESSION');
    @session_start();
}
require('../configs/configs.php');
require_once('../autoload.php');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: index.php');
    exit();
}

$db = Database::instantiate();
if (empty($_SESSION['admin_users_csrf'])) {
    $_SESSION['admin_users_csrf'] = bin2hex(random_bytes(32));
}

$roles   = ['' => 'All', 'seeker' => 'Job seekers', 'employer' => 'Employers', 'admin' => 'Admins'];
$type    = array_key_exists($_GET['type'] ?? '', $roles) ? ($_GET['type'] ?? '') : '';
$search  = trim($_GET['search'] ?? '');
$perPage = 10;

// Keeps the current filters in every link
$url = function (array $over = []) use ($type, $search) {
    $args = array_merge(['type' => $type, 'search' => $search, 'p' => 1], $over);
    $args = array_filter($args, fn($v) => $v !== '' && $v !== 1);
    return 'manage_users.php' . ($args ? '?' . http_build_query($args) : '');
};

// ---------- delete (POST + CSRF) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_user'])) {
    $target = (int) ($_POST['user_id'] ?? 0);
    $result = 'failed';
    if (!hash_equals($_SESSION['admin_users_csrf'], $_POST['csrf'] ?? '')) {
        $result = 'token';
    } elseif ($target === (int) ($_SESSION['admin_id'] ?? 0)) {
        $result = 'self';
    } elseif ($db->delete('users', 'id = ?', [$target])) {
        $result = 'deleted';
    }
    header('Location: ' . $url() . (strpos($url(), '?') === false ? '?' : '&') . 'result=' . $result);
    exit();
}

// ---------- counts ----------
$counts = ['' => 0, 'seeker' => 0, 'employer' => 0, 'admin' => 0];
foreach ($db->select('users', 'user_type, COUNT(*) AS n', '', [], 'GROUP BY user_type') ?: [] as $r) {
    if (isset($counts[$r->user_type])) { $counts[$r->user_type] = (int) $r->n; }
    $counts[''] += (int) $r->n;
}

// ---------- filtered list with pages ----------
$where = [];
$params = [];
if ($type !== '')   { $where[] = 'user_type = ?'; $params[] = $type; }
if ($search !== '') { $where[] = '(username LIKE ? OR email LIKE ?)'; array_push($params, "%$search%", "%$search%"); }
$whereSql = implode(' AND ', $where);

$total  = $db->count('users', $whereSql, $params);
$pages  = max(1, (int) ceil($total / $perPage));
$pageNo = min($pages, max(1, (int) ($_GET['p'] ?? 1)));
$offset = ($pageNo - 1) * $perPage;
$users  = $db->select('users', '*', $whereSql, $params, 'ORDER BY created_at DESC LIMIT ' . $perPage . ' OFFSET ' . $offset) ?: [];

$flash = [
    'deleted' => ['success', 'User deleted.'],
    'self'    => ['warning', 'You cannot delete your own account.'],
    'token'   => ['danger', 'Your session expired. Please try again.'],
    'failed'  => ['danger', 'Could not delete this user. They may still have jobs or applications linked to them.'],
][$_GET['result'] ?? ''] ?? null;

$pill = ['seeker' => 'success', 'employer' => 'info', 'admin' => 'dark'];
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');

require_once('layout/header.php');
require_once('layout/navigation.php');
?>

<style>
.mu-tab { display: inline-block; padding: 7px 14px; border: 1px solid var(--ad-border); border-radius: 8px; background: #fff; color: var(--ad-text); text-decoration: none; font-size: .85rem; }
.mu-tab.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
.mu-avatar { width: 38px; height: 38px; border-radius: 50%; color: #fff; font-weight: 600; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.mu-pill { padding: 3px 10px; border-radius: 6px; font-size: .75rem; font-weight: 600; background: #f1f5f9; color: #475569; }
.mu-pill.seeker { background: #e7f8f1; color: #047857; }
.mu-pill.employer { background: #e0f2fe; color: #0369a1; }
.mu-pill.admin { background: #e5e7eb; color: #111827; }
.mu-page { min-width: 34px; height: 34px; border: 1px solid var(--ad-border); border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; color: var(--ad-text); text-decoration: none; font-size: .85rem; background: #fff; }
.mu-page.active { background: var(--primary-color); border-color: var(--primary-color); color: #fff; }
</style>

<div class="container-fluid p-4">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="h3 fw-bold mb-1">User management</h1>
            <p class="text-muted mb-0">Manage system users and their accounts.</p>
        </div>
        <a href="add_user.php" class="btn btn-primary"><i class="fas fa-user-plus me-2"></i>Add user</a>
    </div>

    <?php if ($flash): ?>
        <div class="alert alert-<?= $flash[0] ?>"><?= $e($flash[1]) ?></div>
    <?php endif; ?>

    <div class="card p-3 mb-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="d-flex flex-wrap gap-2">
                <?php foreach ($roles as $key => $label): ?>
                    <a class="mu-tab <?= $type === $key ? 'active' : '' ?>" href="<?= $e($url(['type' => $key, 'p' => 1])) ?>"><?= $label ?> (<?= $counts[$key] ?>)</a>
                <?php endforeach; ?>
            </div>
            <form method="get" class="d-flex gap-2">
                <?php if ($type !== ''): ?><input type="hidden" name="type" value="<?= $e($type) ?>"><?php endif; ?>
                <input type="search" name="search" class="form-control" placeholder="Search name or email" value="<?= $e($search) ?>">
                <button class="btn btn-outline-primary" type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
                <?php if ($search !== ''): ?><a class="btn btn-outline-secondary" href="<?= $e($url(['search' => ''])) ?>">Clear</a><?php endif; ?>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 no-dt">
                <thead><tr><th>User</th><th>Email</th><th>Role</th><th>Joined</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php if (!$users): ?>
                    <tr><td colspan="5" class="text-center text-muted py-5">No users match these filters.</td></tr>
                <?php endif; ?>
                <?php foreach ($users as $u):
                    $role = $u->user_type ?: 'unknown';
                    $isMe = (int) $u->id === (int) ($_SESSION['admin_id'] ?? 0);
                ?>
                    <tr>
                        <td>
                            <div class="d-flex align-items-center gap-3">
                                <div class="mu-avatar bg-<?= $pill[$role] ?? 'secondary' ?>"><?= $e(mb_strtoupper(mb_substr($u->username, 0, 1))) ?></div>
                                <div>
                                    <div class="fw-semibold"><?= $e($u->username) ?><?= $isMe ? ' <span class="text-muted small">(you)</span>' : '' ?></div>
                                    <small class="text-muted">ID <?= (int) $u->id ?></small>
                                </div>
                            </div>
                        </td>
                        <td><?= $e($u->email) ?></td>
                        <td><span class="mu-pill <?= $e($role) ?>"><?= $e(ucfirst($role)) ?></span></td>
                        <td class="text-nowrap"><?= date('M j, Y', strtotime($u->created_at)) ?></td>
                        <td class="text-end text-nowrap">
                            <a class="btn btn-sm btn-outline-primary" href="edit_user.php?id=<?= (int) $u->id ?>">Edit</a>
                            <?php if (!$isMe): ?>
                                <form method="post" class="d-inline" onsubmit="return confirm('Delete this user? This cannot be undone.')">
                                    <input type="hidden" name="csrf" value="<?= $e($_SESSION['admin_users_csrf']) ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $u->id ?>">
                                    <button type="submit" name="delete_user" class="btn btn-sm btn-outline-danger">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 p-3 border-top">
            <span class="small text-muted"><?= $total ? 'Showing ' . ($offset + 1) . '-' . ($offset + count($users)) . ' of ' . $total : 'No results' ?></span>
            <?php if ($pages > 1): ?>
                <div class="d-flex flex-wrap gap-1">
                    <?php for ($i = 1; $i <= $pages; $i++): ?>
                        <a class="mu-page <?= $i === $pageNo ? 'active' : '' ?>" href="<?= $e($url(['p' => $i])) ?>"><?= $i ?></a>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once('layout/footer.php'); ?>