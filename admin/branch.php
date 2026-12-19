<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('mybranch');
if (!in_array(role(), ['catechist', 'minister'], true)) redirect('branches.php');
$use_map = true;

if (role() === 'catechist') {
    $bid = own_branch();
    if (!$bid) { flash('No branch is assigned to your account yet. Please ask the administrator.', 'danger'); redirect(BASE . '/admin/'); }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
        $t = fn($k, $m = 255) => mb_substr(trim($_POST[$k] ?? ''), 0, $m);
        $pdo->prepare('UPDATE branches SET pastor=?, address=?, phone=?, service_times=?, latitude=?, longitude=? WHERE id=?')
            ->execute([$t('pastor', 120), $t('address'), $t('phone', 40), $t('service_times'), coord($_POST['latitude'] ?? '', -90, 90), coord($_POST['longitude'] ?? '', -180, 180), $bid]);
        flash('Branch details saved.'); redirect('branch.php');
    }
    $s = $pdo->prepare('SELECT b.*, d.name AS district FROM branches b JOIN districts d ON d.id = b.district_id WHERE b.id = ?'); $s->execute([$bid]); $b = $s->fetch();
    if (!$b) { flash('Your branch no longer exists.', 'danger'); redirect(BASE . '/admin/'); }
    admin_header('My Branch'); ?>
<h1 class="h3 mb-1"><?= e($b['name']) ?></h1><p class="text-muted mb-4"><?= e($b['district']) ?> District</p>
<div class="card"><div class="card-body p-4"><form method="post" class="row g-3"><?= csrf_field() ?>
  <?= fld('Pastor / Catechist', 'pastor', $b['pastor'], 'text', 'col-md-6') ?>
  <?= fld('Phone', 'phone', $b['phone'], 'text', 'col-md-6') ?>
  <?= fld('Address / location', 'address', $b['address'], 'text', 'col-12') ?>
  <?= fld('Service times', 'service_times', $b['service_times'], 'text', 'col-12', 'placeholder="Sun 8am &amp; 10am, Wed 6pm"') ?>
  <?= map_fields($b['latitude'], $b['longitude']) ?>
  <div class="col-12"><button class="btn btn-primary">Save branch details</button></div>
</form></div></div>
<?php admin_footer(); exit; }

// District minister: view-only overview of every branch in the district
$did = (int)($_SESSION['admin_district'] ?? 0);
$s = $pdo->prepare('SELECT * FROM districts WHERE id = ?'); $s->execute([$did]); $d = $s->fetch();
if (!$d) { flash('No district is assigned to your account yet. Please ask the administrator.', 'danger'); redirect(BASE . '/admin/'); }
$s = $pdo->prepare("SELECT b.*, (SELECT COUNT(*) FROM members m WHERE m.branch_id = b.id AND m.status = 'active') AS members FROM branches b WHERE b.district_id = ? ORDER BY b.name"); $s->execute([$did]); $rows = $s->fetchAll();
admin_header('District Branches'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
  <div><h1 class="h3 mb-0"><?= e($d['name']) ?> District</h1><p class="text-muted mb-0"><?= count($rows) ?> branches · view only</p></div>
  <a class="btn btn-primary" href="<?= BASE ?>/map.php"><i class="bi bi-map"></i> View on map</a>
</div>
<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>Branch</th><th>Pastor</th><th>Phone</th><th>Service times</th><th>Address</th><th>Active members</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td class="fw-semibold"><?= e($r['name']) ?></td><td><?= e($r['pastor']) ?></td><td><?= e($r['phone']) ?></td><td><?= e($r['service_times']) ?></td><td><?= e($r['address']) ?></td><td><?= (int)$r['members'] ?></td>
<td class="text-end"><?php if ($r['latitude'] !== null): ?><a class="btn btn-sm btn-outline-primary" href="<?= BASE ?>/map.php?b=<?= $r['id'] ?>" target="_blank"><i class="bi bi-geo-alt"></i></a><?php endif; ?></td></tr>
<?php endforeach; if (!$rows): ?><tr><td colspan="7" class="text-muted">No branches in this district yet.</td></tr><?php endif; ?></tbody></table></div>
<p class="text-muted small mt-3">Use the Church and Finance menus to view members, attendance, events, income and reports for these branches.</p>
<?php admin_footer();
