<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('members');
$dir = __DIR__ . '/../uploads/members/';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
$stat = ['active' => 'Active', 'inactive' => 'Inactive', 'transferred' => 'Transferred', 'deceased' => 'Deceased'];
$sbadge = ['active' => 'success', 'inactive' => 'secondary', 'transferred' => 'info', 'deceased' => 'dark'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) { flash('Photo too large for the server. Use a smaller photo.', 'danger'); redirect('members.php'); }
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    require_write();
    if ($id) { $s0 = $pdo->prepare('SELECT branch_id FROM members WHERE id = ?'); $s0->execute([$id]); $r0 = $s0->fetch(); if (!$r0 || !in_scope($r0['branch_id'])) { flash('Record not found.', 'danger'); redirect('members.php'); } }
    if (($_POST['action'] ?? '') === 'delete') {
        $s = $pdo->prepare('SELECT photo FROM members WHERE id = ?'); $s->execute([$id]);
        if ($ph = $s->fetchColumn()) @unlink($dir . $ph);
        $pdo->prepare('DELETE FROM members WHERE id = ?')->execute([$id]);
        flash('Member deleted.'); redirect('members.php');
    }
    $t = fn($k, $m = 120) => mb_substr(trim($_POST[$k] ?? ''), 0, $m);
    if ($t('first_name') === '' || $t('last_name') === '') { flash('First and last name are required.', 'danger'); redirect($id ? "members.php?edit=$id" : 'members.php?new=1'); }
    $old = '';
    if ($id) { $s = $pdo->prepare('SELECT photo FROM members WHERE id = ?'); $s->execute([$id]); $old = (string)$s->fetchColumn(); }
    $photo = $old !== '' ? $old : null; $photoFail = false;
    if (!empty($_POST['remove_photo']) && $old !== '') { @unlink($dir . $old); $photo = null; $old = ''; }
    $up = $_FILES['photo'] ?? null;
    if ($up && $up['error'] !== UPLOAD_ERR_NO_FILE) {
        $fn = $up['error'] === UPLOAD_ERR_OK ? save_upload_image($up['tmp_name'], $dir . 'm-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)), 600) : null;
        if ($fn) { if ($old !== '') @unlink($dir . $old); $photo = $fn; } else $photoFail = true;
    }
    $v = [
        $t('first_name', 80), $t('last_name', 80),
        in_array($_POST['gender'] ?? '', ['male', 'female'], true) ? $_POST['gender'] : null,
        vdate($_POST['dob'] ?? ''), $t('marital_status', 20) ?: null, $t('phone', 40), $t('email'), $t('address', 255), $t('occupation'),
        (own_branch() ?: ((int)($_POST['branch_id'] ?? 0) ?: null)), vdate($_POST['join_date'] ?? ''), isset($_POST['baptized']) ? 1 : 0,
        isset($stat[$_POST['status'] ?? '']) ? $_POST['status'] : 'active', $t('notes', 2000), $photo,
    ];
    if ($id) {
        $pdo->prepare('UPDATE members SET first_name=?, last_name=?, gender=?, dob=?, marital_status=?, phone=?, email=?, address=?, occupation=?, branch_id=?, join_date=?, baptized=?, status=?, notes=?, photo=? WHERE id=?')->execute([...$v, $id]);
    } else {
        $pdo->prepare('INSERT INTO members (first_name, last_name, gender, dob, marital_status, phone, email, address, occupation, branch_id, join_date, baptized, status, notes, photo) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)')->execute($v);
        $nid = (int)$pdo->lastInsertId();
        $pdo->prepare('UPDATE members SET member_no = ? WHERE id = ?')->execute(['M' . str_pad((string)$nid, 5, '0', STR_PAD_LEFT), $nid]);
    }
    if ($photoFail) flash('Member saved, but the photo was not uploaded (use JPG, PNG, GIF or WEBP).', 'warning'); else flash('Member saved.');
    redirect('members.php');
}

// ---- filters
$q = trim($_GET['q'] ?? ''); $fb = (int)($_GET['branch'] ?? 0); $fs = $_GET['status'] ?? '';
$w = [scope_where('m.branch_id')]; $p = [];
if ($q !== '') { $w[] = '(m.first_name LIKE ? OR m.last_name LIKE ? OR m.phone LIKE ? OR m.member_no LIKE ?)'; $like = '%' . $q . '%'; array_push($p, $like, $like, $like, $like); }
if ($fb) { $w[] = 'm.branch_id = ?'; $p[] = $fb; }
if (isset($stat[$fs])) { $w[] = 'm.status = ?'; $p[] = $fs; } else $fs = '';
$W = implode(' AND ', $w);
$base = "FROM members m LEFT JOIN branches b ON b.id = m.branch_id WHERE $W";

if (isset($_GET['export'])) {
    $s = $pdo->prepare("SELECT m.member_no, m.first_name, m.last_name, m.gender, m.dob, m.marital_status, m.phone, m.email, m.address, m.occupation, b.name AS branch, m.join_date, m.baptized, m.status $base ORDER BY m.last_name, m.first_name");
    $s->execute($p); $rows = array_map('array_values', $s->fetchAll());
    csv_out('members-' . date('Y-m-d') . '.csv', ['Member No', 'First name', 'Last name', 'Gender', 'Date of birth', 'Marital status', 'Phone', 'Email', 'Address', 'Occupation', 'Branch', 'Join date', 'Baptized', 'Status'], $rows);
}

$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM members WHERE id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; if ($edit && (!in_scope($edit['branch_id']) || readonly_user())) $edit = null; }
$showForm = ($edit || isset($_GET['new'])) && !readonly_user();

admin_header('Members');
if ($showForm):
    $m = $edit ?: ['id' => 0, 'first_name' => '', 'last_name' => '', 'gender' => '', 'dob' => '', 'marital_status' => '', 'phone' => '', 'email' => '', 'address' => '', 'occupation' => '', 'branch_id' => null, 'join_date' => date('Y-m-d'), 'baptized' => 0, 'status' => 'active', 'notes' => '', 'photo' => null, 'member_no' => ''];
?>
<h1 class="h3 mb-3"><?= $m['id'] ? 'Edit member ' . e($m['member_no']) : 'Add member' ?></h1>
<div class="card"><div class="card-body p-4">
<form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
  <div class="col-12 d-flex align-items-center gap-3">
    <?php if ($m['photo']): ?><img class="member-photo" src="<?= BASE ?>/uploads/members/<?= e(rawurlencode($m['photo'])) ?>" alt=""><?php endif; ?>
    <div><label class="form-label">Photo (optional)</label><input class="form-control" type="file" name="photo" accept="image/jpeg,image/png,image/gif,image/webp">
    <?php if ($m['photo']): ?><div class="form-check mt-1"><input class="form-check-input" type="checkbox" id="rp" name="remove_photo" value="1"><label class="form-check-label" for="rp">Remove photo</label></div><?php endif; ?></div>
  </div>
  <?= fld('First name', 'first_name', $m['first_name'], 'text', 'col-md-4', 'required maxlength="80"') ?>
  <?= fld('Last name', 'last_name', $m['last_name'], 'text', 'col-md-4', 'required maxlength="80"') ?>
  <?= sel('Gender', 'gender', ['' => '—', 'male' => 'Male', 'female' => 'Female'], $m['gender'], 'col-md-4', true) ?>
  <?= fld('Date of birth', 'dob', $m['dob'], 'date') ?>
  <?= sel('Marital status', 'marital_status', ['' => '—', 'Single' => 'Single', 'Married' => 'Married', 'Divorced' => 'Divorced', 'Widowed' => 'Widowed'], $m['marital_status'], 'col-md-4', true) ?>
  <?= fld('Occupation', 'occupation', $m['occupation']) ?>
  <?= fld('Phone', 'phone', $m['phone']) ?>
  <?= fld('Email', 'email', $m['email'], 'email') ?>
  <div class="col-md-4"><label class="form-label">Branch / Local</label><?= branch_select('branch_id', $m['branch_id'], '— Not assigned —') ?></div>
  <?= fld('Address', 'address', $m['address'], 'text', 'col-md-8') ?>
  <?= fld('Date joined', 'join_date', $m['join_date'], 'date') ?>
  <?= sel('Status', 'status', $stat, $m['status'], 'col-md-4', true) ?>
  <div class="col-md-4 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" id="bp" name="baptized" <?= $m['baptized'] ? 'checked' : '' ?>><label class="form-check-label" for="bp">Baptized</label></div></div>
  <div class="col-12"><label class="form-label">Notes</label><textarea class="form-control" rows="3" name="notes"><?= e($m['notes']) ?></textarea></div>
  <div class="col-12"><button class="btn btn-primary">Save member</button> <a class="btn btn-outline-secondary" href="members.php">Cancel</a></div>
</form></div></div>
<?php else:
    $per = 25; $c = $pdo->prepare("SELECT COUNT(*) $base"); $c->execute($p); $total = (int)$c->fetchColumn();
    $pages = max(1, (int)ceil($total / $per)); $page = min(max(1, (int)($_GET['page'] ?? 1)), $pages); $off = ($page - 1) * $per;
    $s = $pdo->prepare("SELECT m.*, b.name AS branch $base ORDER BY m.last_name, m.first_name LIMIT $per OFFSET $off"); $s->execute($p); $rows = $s->fetchAll();
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Members <span class="badge text-bg-secondary fs-6"><?= $total ?></span></h1>
  <div class="d-flex gap-2"><a class="btn btn-outline-primary" href="<?= e(aqs(['export' => 1])) ?>"><i class="bi bi-download"></i> Export CSV</a><?php if (!readonly_user()): ?><a class="btn btn-primary" href="?new=1">+ Add member</a><?php endif; ?></div>
</div>
<form class="row g-2 mb-3" method="get">
  <div class="col-md-4"><input class="form-control" type="text" name="q" value="<?= e($q) ?>" placeholder="Search name, phone or member no."></div>
  <div class="col-md-3"><?= branch_select('branch', $fb, 'All branches') ?></div>
  <div class="col-md-3"><select class="form-select" name="status"><option value="">All statuses</option><?php foreach ($stat as $k => $l): ?><option value="<?= $k ?>" <?= $fs === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
  <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
</form>
<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th></th><th>No.</th><th>Name</th><th>Branch</th><th>Phone</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td style="width:56px"><?php if ($r['photo']): ?><img class="photo-sm" src="<?= BASE ?>/uploads/members/<?= e(rawurlencode($r['photo'])) ?>" alt=""><?php else: ?><span class="photo-sm d-inline-flex align-items-center justify-content-center bg-secondary-subtle text-secondary"><i class="bi bi-person"></i></span><?php endif; ?></td>
<td class="text-nowrap"><?= e($r['member_no']) ?></td><td><?= e($r['first_name'] . ' ' . $r['last_name']) ?></td><td><?= e($r['branch'] ?? '—') ?></td><td><?= e($r['phone']) ?></td>
<td><span class="badge text-bg-<?= $sbadge[$r['status']] ?>"><?= e($stat[$r['status']]) ?></span></td>
<td class="text-end text-nowrap"><?php if (!readonly_user()): ?><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $r['id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this member?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-muted">No members found.</td></tr><?php endif; ?></tbody></table></div>
<?= pager($page, $pages) ?>
<?php endif; admin_footer();
