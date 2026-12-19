<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('branches');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    $t = fn($k, $max = 255) => mb_substr(trim($_POST[$k] ?? ''), 0, $max);
    if ($a === 'save_district') {
        if ($t('name') === '') { flash('District name is required.', 'danger'); redirect('branches.php'); }
        $la = coord($_POST['latitude'] ?? '', -90, 90); $lo = coord($_POST['longitude'] ?? '', -180, 180);
        if ($id) $pdo->prepare('UPDATE districts SET name=?, overseer=?, latitude=?, longitude=? WHERE id=?')->execute([$t('name', 120), $t('overseer', 120), $la, $lo, $id]);
        else $pdo->prepare('INSERT INTO districts (name, overseer, latitude, longitude) VALUES (?,?,?,?)')->execute([$t('name', 120), $t('overseer', 120), $la, $lo]);
        flash('District saved.');
    } elseif ($a === 'delete_district') {
        $st = $pdo->prepare('SELECT COUNT(*) FROM branches WHERE district_id = ?'); $st->execute([$id]);
        if ($st->fetchColumn() > 0) flash('Remove or move this district\'s branches first.', 'danger');
        else { $pdo->prepare('DELETE FROM districts WHERE id = ?')->execute([$id]); flash('District deleted.'); }
    } elseif ($a === 'save_branch') {
        $did = (int)($_POST['district_id'] ?? 0);
        if ($t('name') === '' || !$did) { flash('Branch name and district are required.', 'danger'); redirect('branches.php'); }
        $v = [$did, $t('name', 120), $t('address'), $t('phone', 40), $t('pastor', 120), $t('service_times'), coord($_POST['latitude'] ?? '', -90, 90), coord($_POST['longitude'] ?? '', -180, 180)];
        if ($id) $pdo->prepare('UPDATE branches SET district_id=?, name=?, address=?, phone=?, pastor=?, service_times=?, latitude=?, longitude=? WHERE id=?')->execute([...$v, $id]);
        else $pdo->prepare('INSERT INTO branches (district_id, name, address, phone, pastor, service_times, latitude, longitude) VALUES (?,?,?,?,?,?,?,?)')->execute($v);
        flash('Branch saved.');
    } elseif ($a === 'delete_branch') {
        $pdo->prepare('DELETE FROM branches WHERE id = ?')->execute([$id]); flash('Branch deleted.');
    }
    redirect('branches.php');
}

$districts = $pdo->query('SELECT * FROM districts ORDER BY name')->fetchAll();
$ed = $eb = null;
if (isset($_GET['edit_district'])) { $s = $pdo->prepare('SELECT * FROM districts WHERE id=?'); $s->execute([(int)$_GET['edit_district']]); $ed = $s->fetch() ?: null; }
if (isset($_GET['edit_branch'])) { $s = $pdo->prepare('SELECT * FROM branches WHERE id=?'); $s->execute([(int)$_GET['edit_branch']]); $eb = $s->fetch() ?: null; }
$d = $ed ?: ['id' => 0, 'name' => '', 'overseer' => '', 'latitude' => null, 'longitude' => null];
$b = $eb ?: ['id' => 0, 'district_id' => 0, 'name' => '', 'address' => '', 'phone' => '', 'pastor' => '', 'service_times' => '', 'latitude' => null, 'longitude' => null];

$use_map = true;
admin_header('Districts & Branches'); ?>
<h1 class="h3 mb-4">Districts &amp; Branches</h1>

<div class="card mb-3"><div class="card-body p-4"><h2 class="h5 mb-3"><?= $d['id'] ? 'Edit' : 'Add' ?> district</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_district"><input type="hidden" name="id" value="<?= (int)$d['id'] ?>">
  <div class="row g-3 mb-3">
    <div class="col-md-6"><label class="form-label">District name</label><input class="form-control" type="text" name="name" value="<?= e($d['name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">District overseer</label><input class="form-control" type="text" name="overseer" value="<?= e($d['overseer']) ?>"></div>
  <?= map_fields($d['latitude'], $d['longitude']) ?>
  </div>
  <button class="btn btn-primary">Save district</button> <?php if ($d['id']): ?><a class="btn btn-outline-secondary" href="branches.php">Cancel</a><?php endif; ?>
</form></div></div>

<div class="table-responsive shadow-sm rounded mb-5"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>District</th><th>Overseer</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($districts as $x): ?>
<tr><td><?= e($x['name']) ?></td><td><?= e($x['overseer']) ?></td><td class="text-end text-nowrap">
<a class="btn btn-sm btn-outline-primary" href="?edit_district=<?= $x['id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this district?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_district"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
<?php endforeach; if (!$districts): ?><tr><td colspan="3" class="text-muted">No districts yet. Add one above.</td></tr><?php endif; ?></tbody></table></div>

<?php if ($districts): ?>
<div class="card mb-3"><div class="card-body p-4"><h2 class="h5 mb-3"><?= $b['id'] ? 'Edit' : 'Add' ?> branch</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="save_branch"><input type="hidden" name="id" value="<?= (int)$b['id'] ?>">
  <div class="row g-3 mb-3">
    <div class="col-md-6"><label class="form-label">District</label><select class="form-select" name="district_id" required>
      <?php foreach ($districts as $x): ?><option value="<?= $x['id'] ?>" <?= (int)$b['district_id'] === (int)$x['id'] ? 'selected' : '' ?>><?= e($x['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-6"><label class="form-label">Branch name</label><input class="form-control" type="text" name="name" value="<?= e($b['name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Pastor</label><input class="form-control" type="text" name="pastor" value="<?= e($b['pastor']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" type="text" name="phone" value="<?= e($b['phone']) ?>"></div>
    <div class="col-12"><label class="form-label">Address / location</label><input class="form-control" type="text" name="address" value="<?= e($b['address']) ?>"></div>
    <div class="col-12"><label class="form-label">Service times</label><input class="form-control" type="text" name="service_times" value="<?= e($b['service_times']) ?>" placeholder="Sun 8am &amp; 10am, Wed 6pm"></div>
  <?= map_fields($b['latitude'], $b['longitude']) ?>
  </div>
  <button class="btn btn-primary">Save branch</button> <?php if ($b['id']): ?><a class="btn btn-outline-secondary" href="branches.php">Cancel</a><?php endif; ?>
</form></div></div>

<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>Branch</th><th>District</th><th>Pastor</th><th>Service times</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($pdo->query('SELECT b.*, d.name AS district FROM branches b JOIN districts d ON d.id=b.district_id ORDER BY d.name, b.name') as $x): ?>
<tr><td><?= e($x['name']) ?></td><td><?= e($x['district']) ?></td><td><?= e($x['pastor']) ?></td><td><?= e($x['service_times']) ?></td><td class="text-end text-nowrap">
<a class="btn btn-sm btn-outline-primary" href="?edit_branch=<?= $x['id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this branch?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete_branch"><input type="hidden" name="id" value="<?= $x['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; admin_footer();
