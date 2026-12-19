<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
$c = fn($sql) => (int)$pdo->query($sql)->fetchColumn();
$A = BASE . '/admin/';
$ids = scope_ids();
$cards = [];
if (can('members')) $cards[] = ['Active members', $c("SELECT COUNT(*) FROM members WHERE status='active' AND " . scope_where('branch_id')), 'bi-people', 'members.php'];
if ($ids === null) $cards[] = ['Districts', $c('SELECT COUNT(*) FROM districts'), 'bi-diagram-3', can('branches') ? 'branches.php' : ''];
$cards[] = ['Branches / Locals', $c('SELECT COUNT(*) FROM branches WHERE ' . scope_where('id')), 'bi-building', can('branches') ? 'branches.php' : (can('mybranch') ? 'branch.php' : '')];
if (can('finance')) {
    $r = $pdo->query("SELECT COALESCE(SUM(CASE WHEN type='income' THEN amount END),0) i, COALESCE(SUM(CASE WHEN type='expense' THEN amount END),0) x FROM transactions WHERE txn_date >= DATE_FORMAT(CURDATE(), '%Y-%m-01') AND " . scope_where('branch_id'))->fetch();
    $cards[] = ['Income this month', money($r['i']), 'bi-cash-coin', 'finance.php'];
    $cards[] = ['Expenses this month', money($r['x']), 'bi-receipt', 'finance.php'];
}
if (can('attendance')) $cards[] = ['Last service attendance', $c('SELECT COALESCE((SELECT men+women+children+visitors FROM attendance WHERE ' . scope_where('branch_id') . ' ORDER BY service_date DESC, id DESC LIMIT 1), 0)'), 'bi-person-check', 'attendance.php'];
if (can('news')) $cards[] = ['News posts', $c('SELECT COUNT(*) FROM news'), 'bi-newspaper', 'news.php'];
if (can('gallery')) $cards[] = ['Photos', $c('SELECT COUNT(*) FROM gallery'), 'bi-images', 'gallery.php'];
$events = can('events') ? $pdo->query('SELECT * FROM events WHERE event_date >= CURDATE() AND ' . scope_where('branch_id') . ' ORDER BY event_date LIMIT 5')->fetchAll() : [];
$ro = readonly_user();
admin_header('Dashboard'); ?>
<h1 class="h3 mb-1">Welcome, <?= e($_SESSION['admin_name'] ?? 'Admin') ?></h1>
<p class="text-muted mb-4"><?= e(role_label(role())) ?> dashboard<?= $ro ? ' · view only' : '' ?></p>
<div class="row g-3 mb-4">
<?php foreach ($cards as [$label, $val, $icon, $link]): ?>
  <div class="col-6 col-lg-3"><div class="card card-lift h-100"><div class="card-body d-flex align-items-center gap-3">
    <i class="bi <?= $icon ?> fs-1" style="color:var(--primary)"></i>
    <div><div class="stat-num fs-3"><?= $link ? '<a class="text-decoration-none" style="color:inherit" href="' . $A . $link . '">' . e((string)$val) . '</a>' : e((string)$val) ?></div><div class="text-muted small"><?= e($label) ?></div></div>
  </div></div></div>
<?php endforeach; ?>
</div>
<div class="d-flex flex-wrap gap-2 mb-4">
  <?php if (can('members') && !$ro): ?><a class="btn btn-primary" href="members.php?new=1"><i class="bi bi-person-plus"></i> Add member</a><?php endif; ?>
  <?php if (can('finance') && !$ro): ?><a class="btn btn-primary" href="finance.php"><i class="bi bi-cash-coin"></i> Record income/expense</a><?php endif; ?>
  <?php if (can('attendance') && !$ro): ?><a class="btn btn-primary" href="attendance.php"><i class="bi bi-person-check"></i> Record attendance</a><?php endif; ?>
  <?php if (can('mybranch') && in_array(role(), ['catechist', 'minister'], true)): ?><a class="btn btn-outline-primary" href="branch.php"><i class="bi bi-building"></i> <?= role() === 'catechist' ? 'My branch' : 'District branches' ?></a><?php endif; ?>
  <a class="btn btn-outline-primary" href="<?= BASE ?>/map.php" target="_blank"><i class="bi bi-map"></i> Map</a>
  <?php if (can('news')): ?><a class="btn btn-outline-primary" href="news.php?new=1">+ Post news</a><?php endif; ?>
  <?php if (can('gallery')): ?><a class="btn btn-outline-primary" href="gallery.php"><i class="bi bi-images"></i> Upload photos</a><?php endif; ?>
</div>
<?php if ($events): ?><div class="card"><div class="card-body"><h2 class="h5">Upcoming events</h2>
  <?php foreach ($events as $ev): ?><div class="d-flex gap-3 align-items-center mt-2"><?= date_badge($ev['event_date']) ?><div><div class="fw-semibold"><?= e($ev['title']) ?></div><div class="small text-muted"><?= e($ev['event_time']) ?> <?= e($ev['location']) ?></div></div></div><?php endforeach; ?>
</div></div><?php endif; ?>
<?php admin_footer();
