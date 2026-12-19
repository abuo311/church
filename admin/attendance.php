<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('attendance');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    require_write();
    if ($id) { $s0 = $pdo->prepare('SELECT branch_id FROM attendance WHERE id = ?'); $s0->execute([$id]); $r0 = $s0->fetch(); if (!$r0 || !in_scope($r0['branch_id'])) { flash('Record not found.', 'danger'); redirect('attendance.php'); } }
    if (($_POST['action'] ?? '') === 'delete') { $pdo->prepare('DELETE FROM attendance WHERE id = ?')->execute([$id]); flash('Record deleted.'); redirect('attendance.php'); }
    $n = fn($k) => max(0, (int)($_POST[$k] ?? 0));
    $st = in_array($_POST['service_type'] ?? '', service_types(), true) ? $_POST['service_type'] : 'Sunday Service';
    $v = [(own_branch() ?: ((int)($_POST['branch_id'] ?? 0) ?: null)), vdate($_POST['service_date'] ?? '') ?? date('Y-m-d'), $st, $n('men'), $n('women'), $n('children'), $n('visitors'), mb_substr(trim($_POST['notes'] ?? ''), 0, 255)];
    if ($id) $pdo->prepare('UPDATE attendance SET branch_id=?, service_date=?, service_type=?, men=?, women=?, children=?, visitors=?, notes=? WHERE id=?')->execute([...$v, $id]);
    else $pdo->prepare('INSERT INTO attendance (branch_id, service_date, service_type, men, women, children, visitors, notes) VALUES (?,?,?,?,?,?,?,?)')->execute($v);
    flash('Attendance saved.'); redirect('attendance.php');
}
$from = vdate($_GET['from'] ?? '') ?? date('Y-m-01', strtotime('-2 months')); $to = vdate($_GET['to'] ?? '') ?? date('Y-m-d'); $fb = (int)($_GET['branch'] ?? 0);
$w = 'a.service_date BETWEEN ? AND ? AND ' . scope_where('a.branch_id'); $p = [$from, $to]; if ($fb) { $w .= ' AND a.branch_id = ?'; $p[] = $fb; }
$s = $pdo->prepare("SELECT a.*, b.name AS branch FROM attendance a LEFT JOIN branches b ON b.id = a.branch_id WHERE $w ORDER BY a.service_date DESC, a.id DESC LIMIT 200"); $s->execute($p); $rows = $s->fetchAll();
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM attendance WHERE id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; if ($edit && (!in_scope($edit['branch_id']) || readonly_user())) $edit = null; }
$f = $edit ?: ['id' => 0, 'branch_id' => null, 'service_date' => date('Y-m-d'), 'service_type' => 'Sunday Service', 'men' => 0, 'women' => 0, 'children' => 0, 'visitors' => 0, 'notes' => ''];
admin_header('Attendance'); ?>
<h1 class="h3 mb-3">Service Attendance</h1>
<?php if (!readonly_user()): ?>
<div class="card mb-4"><div class="card-body p-4"><h2 class="h5 mb-3"><?= $f['id'] ? 'Edit record' : 'Record attendance' ?></h2>
<form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <div class="col-md-4"><label class="form-label">Branch / Local</label><?= branch_select('branch_id', $f['branch_id'], 'General / Head office') ?></div>
  <?= fld('Service date', 'service_date', $f['service_date'], 'date', 'col-md-4', 'required') ?>
  <?= sel('Service type', 'service_type', service_types(), $f['service_type'], 'col-md-4') ?>
  <?= fld('Men', 'men', $f['men'], 'number', 'col-6 col-md-3', 'min="0"') ?>
  <?= fld('Women', 'women', $f['women'], 'number', 'col-6 col-md-3', 'min="0"') ?>
  <?= fld('Children', 'children', $f['children'], 'number', 'col-6 col-md-3', 'min="0"') ?>
  <?= fld('Visitors', 'visitors', $f['visitors'], 'number', 'col-6 col-md-3', 'min="0"') ?>
  <?= fld('Notes', 'notes', $f['notes'], 'text', 'col-12', 'maxlength="255"') ?>
  <div class="col-12"><button class="btn btn-primary">Save</button> <?php if ($f['id']): ?><a class="btn btn-outline-secondary" href="attendance.php">Cancel</a><?php endif; ?></div>
</form></div></div>
<?php endif; ?>
<form class="row g-2 mb-3" method="get">
  <div class="col-6 col-md-3"><input class="form-control" type="date" name="from" value="<?= e($from) ?>"></div>
  <div class="col-6 col-md-3"><input class="form-control" type="date" name="to" value="<?= e($to) ?>"></div>
  <div class="col-md-4"><?= branch_select('branch', $fb, 'All branches') ?></div>
  <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
</form>
<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>Date</th><th>Branch</th><th>Service</th><th>Men</th><th>Women</th><th>Children</th><th>Visitors</th><th>Total</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td class="text-nowrap"><?= e($r['service_date']) ?></td><td><?= e($r['branch'] ?? 'General') ?></td><td><?= e($r['service_type']) ?></td>
<td><?= $r['men'] ?></td><td><?= $r['women'] ?></td><td><?= $r['children'] ?></td><td><?= $r['visitors'] ?></td><td class="fw-bold"><?= $r['men'] + $r['women'] + $r['children'] + $r['visitors'] ?></td>
<td class="text-end text-nowrap"><?php if (!readonly_user()): ?><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $r['id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this record?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="9" class="text-muted">No attendance recorded for this period.</td></tr><?php endif; ?></tbody></table></div>
<?php admin_footer();
