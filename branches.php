<?php
require __DIR__ . '/includes/bootstrap.php';
$districts = $pdo->query('SELECT * FROM districts ORDER BY name')->fetchAll();
$by = [];
foreach ($pdo->query('SELECT * FROM branches ORDER BY name') as $b) $by[$b['district_id']][] = $b;
public_header('Branches'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4"><h1 class="h2 mb-0">Our Districts &amp; Branches</h1><a class="btn btn-primary" href="<?= BASE ?>/map.php"><i class="bi bi-map"></i> View on map</a></div>
<?php if (!$districts): ?><div class="alert alert-light border">No districts have been added yet.</div><?php endif; ?>
<?php foreach ($districts as $d): ?>
  <div class="d-flex align-items-baseline flex-wrap gap-2 mt-4 mb-3 pb-2 border-bottom">
    <h2 class="h4 mb-0"><?= e($d['name']) ?> District</h2>
    <?php if ($d['overseer']): ?><span class="text-muted small">Overseer: <?= e($d['overseer']) ?></span><?php endif; ?>
  </div>
  <div class="row g-3">
  <?php foreach ($by[$d['id']] ?? [] as $b): ?>
    <div class="col-md-6 col-lg-4"><div class="card h-100"><div class="card-body">
      <h3 class="h5"><?= e($b['name']) ?></h3>
      <?php if ($b['pastor']): ?><div class="mb-1"><strong>Pastor:</strong> <?= e($b['pastor']) ?></div><?php endif; ?>
      <?php if ($b['address']): ?><div class="mb-1">📍 <?= e($b['address']) ?></div><?php endif; ?>
      <?php if ($b['phone']): ?><div class="mb-1">📞 <?= e($b['phone']) ?></div><?php endif; ?>
      <?php if ($b['service_times']): ?><div>🕒 <?= e($b['service_times']) ?></div><?php endif; ?>
      <?php if ($b['latitude'] !== null): ?><a class="btn btn-sm btn-outline-primary mt-3" href="<?= BASE ?>/map.php?b=<?= $b['id'] ?>"><i class="bi bi-geo-alt"></i> Show on map</a><?php endif; ?>
    </div></div></div>
  <?php endforeach; if (empty($by[$d['id']])): ?><div class="col-12 text-muted">No branches listed yet.</div><?php endif; ?>
  </div>
<?php endforeach; public_footer();
