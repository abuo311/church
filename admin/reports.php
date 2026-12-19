<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('reports');
$year = (int)($_GET['year'] ?? date('Y')); if ($year < 2000 || $year > 2100) $year = (int)date('Y');
$scT = scope_where('branch_id'); $scTt = scope_where('t.branch_id'); $scM = scope_where('m.branch_id'); $scA = scope_where('a.branch_id');
$q = function (string $sql) use ($pdo, $year) { $s = $pdo->prepare($sql); $s->execute([$year]); return $s->fetchAll(); };
$SUM = "SUM(CASE WHEN type='income' THEN amount ELSE 0 END)"; $SUMX = "SUM(CASE WHEN type='expense' THEN amount ELSE 0 END)";

$monthly = array_fill(1, 12, ['i' => 0, 'x' => 0]);
foreach ($q("SELECT MONTH(txn_date) AS m, $SUM AS i, $SUMX AS x FROM transactions WHERE YEAR(txn_date) = ? AND $scT GROUP BY MONTH(txn_date)") as $r) $monthly[(int)$r['m']] = ['i' => (float)$r['i'], 'x' => (float)$r['x']];
$ti = array_sum(array_column($monthly, 'i')); $tx = array_sum(array_column($monthly, 'x')); $maxm = max(1, ...array_map('max', array_column($monthly, 'i'), array_column($monthly, 'x')));
$cats = $q("SELECT type, category, SUM(amount) AS s FROM transactions WHERE YEAR(txn_date) = ? AND $scT GROUP BY type, category ORDER BY s DESC");
$byb = $q("SELECT COALESCE(b.name, 'General / Head office') AS n, $SUM AS i, $SUMX AS x FROM transactions t LEFT JOIN branches b ON b.id = t.branch_id WHERE YEAR(t.txn_date) = ? AND $scTt GROUP BY t.branch_id, b.name ORDER BY n");
$mem = $pdo->query("SELECT COALESCE(b.name, 'Unassigned') AS n, COUNT(*) AS total, SUM(m.status='active') AS active, SUM(m.gender='male') AS male, SUM(m.gender='female') AS female FROM members m LEFT JOIN branches b ON b.id = m.branch_id WHERE $scM GROUP BY m.branch_id, b.name ORDER BY n")->fetchAll();
$att = $q("SELECT COALESCE(b.name, 'General') AS n, COUNT(*) AS c, AVG(a.men+a.women+a.children+a.visitors) AS av, MAX(a.men+a.women+a.children+a.visitors) AS mx FROM attendance a LEFT JOIN branches b ON b.id = a.branch_id WHERE YEAR(a.service_date) = ? AND $scA GROUP BY a.branch_id, b.name ORDER BY n");
$months = ['', 'January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'];
function bar(float $v, float $max, string $cls = 'bg-success'): string { return '<div class="progress" style="height:8px"><div class="progress-bar ' . $cls . '" style="width:' . ($max > 0 ? round($v / $max * 100) : 0) . '%"></div></div>'; }

admin_header('Reports'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
  <h1 class="h3 mb-0">Reports — <?= $year ?></h1>
  <form method="get" class="d-flex gap-2 no-print"><input class="form-control" style="width:110px" type="number" name="year" value="<?= $year ?>" min="2000" max="2100"><button class="btn btn-outline-primary">Go</button><button type="button" class="btn btn-primary" onclick="window.print()"><i class="bi bi-printer"></i> Print</button></form>
</div>
<div class="row g-3 mb-4">
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Total income</div><div class="h4 text-success mb-0"><?= money($ti) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Total expenses</div><div class="h4 text-danger mb-0"><?= money($tx) ?></div></div></div></div>
  <div class="col-md-4"><div class="card"><div class="card-body"><div class="text-muted small">Net balance</div><div class="h4 mb-0"><?= money($ti - $tx) ?></div></div></div></div>
</div>

<div class="card mb-4"><div class="card-body"><h2 class="h5">Monthly income &amp; expenses</h2>
<div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Month</th><th class="text-end">Income</th><th class="text-end">Expenses</th><th class="text-end">Net</th><th style="width:25%"></th></tr></thead><tbody>
<?php for ($i = 1; $i <= 12; $i++): $r = $monthly[$i]; ?>
<tr><td><?= $months[$i] ?></td><td class="text-end text-success"><?= number_format($r['i'], 2) ?></td><td class="text-end text-danger"><?= number_format($r['x'], 2) ?></td><td class="text-end fw-semibold"><?= number_format($r['i'] - $r['x'], 2) ?></td>
<td><?= bar($r['i'], $maxm) ?><div class="mt-1"><?= bar($r['x'], $maxm, 'bg-danger') ?></div></td></tr>
<?php endfor; ?></tbody></table></div></div></div>

<div class="row g-3 mb-4">
<?php foreach (['income' => ['Income by category', 'bg-success', $ti], 'expense' => ['Expenses by category', 'bg-danger', $tx]] as $ty => [$title, $cls, $tot]): ?>
  <div class="col-md-6"><div class="card h-100"><div class="card-body"><h2 class="h5"><?= $title ?></h2>
  <?php $any = false; foreach ($cats as $c): if ($c['type'] !== $ty) continue; $any = true; ?>
    <div class="d-flex justify-content-between small mt-2"><span><?= e($c['category']) ?></span><span><?= number_format((float)$c['s'], 2) ?> (<?= $tot > 0 ? round($c['s'] / $tot * 100) : 0 ?>%)</span></div><?= bar((float)$c['s'], (float)$tot, $cls) ?>
  <?php endforeach; if (!$any): ?><p class="text-muted mb-0">No data.</p><?php endif; ?></div></div></div>
<?php endforeach; ?>
</div>

<div class="card mb-4"><div class="card-body"><h2 class="h5">Finance by branch</h2>
<div class="table-responsive"><table class="table mb-0"><thead><tr><th>Branch</th><th class="text-end">Income</th><th class="text-end">Expenses</th><th class="text-end">Balance</th></tr></thead><tbody>
<?php foreach ($byb as $r): ?><tr><td><?= e($r['n']) ?></td><td class="text-end"><?= number_format((float)$r['i'], 2) ?></td><td class="text-end"><?= number_format((float)$r['x'], 2) ?></td><td class="text-end fw-semibold"><?= number_format($r['i'] - $r['x'], 2) ?></td></tr>
<?php endforeach; if (!$byb): ?><tr><td colspan="4" class="text-muted">No data.</td></tr><?php endif; ?></tbody></table></div></div></div>

<div class="row g-3">
  <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Membership by branch</h2>
  <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Branch</th><th>Total</th><th>Active</th><th>Men</th><th>Women</th></tr></thead><tbody>
  <?php foreach ($mem as $r): ?><tr><td><?= e($r['n']) ?></td><td><?= $r['total'] ?></td><td><?= (int)$r['active'] ?></td><td><?= (int)$r['male'] ?></td><td><?= (int)$r['female'] ?></td></tr>
  <?php endforeach; if (!$mem): ?><tr><td colspan="5" class="text-muted">No members yet.</td></tr><?php endif; ?></tbody></table></div></div></div></div>
  <div class="col-lg-6"><div class="card h-100"><div class="card-body"><h2 class="h5">Attendance by branch (<?= $year ?>)</h2>
  <div class="table-responsive"><table class="table mb-0"><thead><tr><th>Branch</th><th>Services</th><th>Average</th><th>Highest</th></tr></thead><tbody>
  <?php foreach ($att as $r): ?><tr><td><?= e($r['n']) ?></td><td><?= $r['c'] ?></td><td><?= round((float)$r['av']) ?></td><td><?= $r['mx'] ?></td></tr>
  <?php endforeach; if (!$att): ?><tr><td colspan="4" class="text-muted">No attendance recorded.</td></tr><?php endif; ?></tbody></table></div></div></div></div>
</div>
<?php admin_footer();
