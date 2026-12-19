<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('users');
$roles = [
    'admin' => 'Administrator (everything)',
    'secretary' => 'Secretary (members, attendance, events, website, branches)',
    'treasurer' => 'Treasurer (finance & reports)',
    'minister' => 'District Minister (view-only, all branches in a district)',
    'catechist' => 'Catechist (manage one local branch)',
];
$me = (int)$_SESSION['admin_id'];
$admins = fn() => (int)$pdo->query("SELECT COUNT(*) FROM users WHERE role = 'admin'")->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $role = isset($roles[$_POST['role'] ?? '']) ? $_POST['role'] : 'secretary';
    $name = mb_substr(trim($_POST['full_name'] ?? ''), 0, 100);
    $did = $role === 'minister' ? ((int)($_POST['district_id'] ?? 0) ?: null) : null;
    $bid = $role === 'catechist' ? ((int)($_POST['branch_id'] ?? 0) ?: null) : null;
    $needs = ($role === 'minister' && !$did) ? 'Choose the district for this District Minister.' : (($role === 'catechist' && !$bid) ? 'Choose the branch for this Catechist.' : '');
    if ($a === 'add' || $a === 'update') {
        if ($needs) { flash($needs, 'danger'); redirect($id ? "users.php?edit=$id" : 'users.php'); }
    }
    if ($a === 'add') {
        $u = trim($_POST['username'] ?? ''); $pw = $_POST['password'] ?? '';
        if (strlen($u) < 3 || strlen($u) > 50 || strlen($pw) < 8) flash('Username needs 3+ characters and password 8+ characters.', 'danger');
        else {
            try { $pdo->prepare('INSERT INTO users (username, password_hash, role, full_name, district_id, branch_id) VALUES (?,?,?,?,?,?)')->execute([$u, password_hash($pw, PASSWORD_DEFAULT), $role, $name ?: null, $did, $bid]); flash('User created.'); }
            catch (PDOException $ex) { flash('That username is already taken.', 'danger'); }
        }
    } elseif ($a === 'update') {
        $s = $pdo->prepare('SELECT role FROM users WHERE id = ?'); $s->execute([$id]); $cur = $s->fetchColumn();
        if ($cur === false) flash('User not found.', 'danger');
        elseif ($cur === 'admin' && $role !== 'admin' && $admins() < 2) flash('There must be at least one administrator.', 'danger');
        else {
            $pdo->prepare('UPDATE users SET full_name = ?, role = ?, district_id = ?, branch_id = ? WHERE id = ?')->execute([$name ?: null, $role, $did, $bid, $id]);
            if (($_POST['password'] ?? '') !== '') {
                if (strlen($_POST['password']) < 8) flash('Saved, but the new password must be 8+ characters, so it was not changed.', 'warning');
                else $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($_POST['password'], PASSWORD_DEFAULT), $id]);
            }
            if (!isset($_SESSION['flash'])) flash('User updated.');
        }
    } elseif ($a === 'delete') {
        $s = $pdo->prepare('SELECT role FROM users WHERE id = ?'); $s->execute([$id]); $cur = $s->fetchColumn();
        if ($id === $me) flash('You cannot delete your own account.', 'danger');
        elseif ($cur === 'admin' && $admins() < 2) flash('There must be at least one administrator.', 'danger');
        else { $pdo->prepare('DELETE FROM users WHERE id = ?')->execute([$id]); flash('User deleted.'); }
    }
    redirect('users.php');
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM users WHERE id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; }
$dists = $pdo->query('SELECT id, name FROM districts ORDER BY name')->fetchAll();
admin_header('Users & Roles'); ?>
<h1 class="h3 mb-3">Users &amp; Roles</h1>
<div class="card mb-4"><div class="card-body p-4"><h2 class="h5 mb-3"><?= $edit ? 'Edit ' . e($edit['username']) : 'Add a user' ?></h2>
<form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="<?= $edit ? 'update' : 'add' ?>"><input type="hidden" name="id" value="<?= (int)($edit['id'] ?? 0) ?>">
  <?php if (!$edit) echo fld('Username', 'username', '', 'text', 'col-md-3', 'required minlength="3" maxlength="50"'); ?>
  <?= fld('Full name', 'full_name', $edit['full_name'] ?? '', 'text', 'col-md-3') ?>
  <?= sel('Role', 'role', $roles, $edit['role'] ?? 'secretary', 'col-md-6', true) ?>
  <div class="col-md-6"><label class="form-label">District <span class="text-muted">(for District Ministers)</span></label>
    <select class="form-select" name="district_id"><option value="0">— none —</option>
      <?php foreach ($dists as $d): ?><option value="<?= $d['id'] ?>" <?= (int)($edit['district_id'] ?? 0) === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Branch <span class="text-muted">(for Catechists)</span></label><?= branch_select('branch_id', $edit['branch_id'] ?? null, '— none —') ?></div>
  <?= fld($edit ? 'New password (leave blank to keep)' : 'Password (min 8)', 'password', '', 'password', 'col-md-6', $edit ? '' : 'required') ?>
  <div class="col-12"><button class="btn btn-primary"><?= $edit ? 'Save changes' : 'Add user' ?></button> <?php if ($edit): ?><a class="btn btn-outline-secondary" href="users.php">Cancel</a><?php endif; ?></div>
</form></div></div>
<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>Username</th><th>Name</th><th>Role</th><th>Assigned to</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($pdo->query('SELECT u.*, d.name AS dname, b.name AS bname FROM users u LEFT JOIN districts d ON d.id = u.district_id LEFT JOIN branches b ON b.id = u.branch_id ORDER BY u.username') as $u): ?>
<tr><td><?= e($u['username']) ?><?= (int)$u['id'] === $me ? ' <span class="badge text-bg-info">you</span>' : '' ?></td><td><?= e($u['full_name']) ?></td><td><span class="badge text-bg-secondary"><?= e(role_label($u['role'])) ?></span></td>
<td><?= e($u['role'] === 'minister' ? ($u['dname'] ?? '—') : ($u['role'] === 'catechist' ? ($u['bname'] ?? '—') : '')) ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $u['id'] ?>">Edit</a>
<?php if ((int)$u['id'] !== $me): ?><form method="post" class="d-inline" onsubmit="return confirm('Delete this user?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php admin_footer();
