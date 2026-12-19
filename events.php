<?php
require __DIR__ . '/includes/bootstrap.php';
$sql = "SELECT e.*, b.name AS branch FROM events e LEFT JOIN branches b ON b.id = e.branch_id WHERE ";
$up = $pdo->query($sql . "e.event_date >= CURDATE() ORDER BY e.event_date, e.id")->fetchAll();
$past = $pdo->query($sql . "e.event_date < CURDATE() ORDER BY e.event_date DESC LIMIT 6")->fetchAll();
function ev_card(array $ev, bool $dim = false): void { ?>
  <div class="col-md-6"><div class="card card-lift reveal h-100 <?= $dim ? 'opacity-75' : '' ?>"><div class="card-body d-flex gap-3">
    <?= date_badge($ev['event_date']) ?>
    <div><h3 class="h5 mb-1"><?= e($ev['title']) ?></h3>
      <div class="small text-muted mb-2"><?= e(date('l, j F Y', strtotime($ev['event_date']))) ?><?= $ev['event_time'] ? ' · ' . e($ev['event_time']) : '' ?></div>
      <?php if ($ev['location']): ?><div class="small"><i class="bi bi-geo-alt"></i> <?= e($ev['location']) ?></div><?php endif; ?>
      <?php if ($ev['branch']): ?><div class="small"><i class="bi bi-building"></i> <?= e($ev['branch']) ?></div><?php endif; ?>
      <?php if ($ev['description']): ?><p class="mt-2 mb-0"><?= nl2br(e($ev['description'])) ?></p><?php endif; ?></div>
  </div></div></div>
<?php }
public_header('Events'); ?>
<h1 class="h2 mb-4">Church Events &amp; Programmes</h1>
<?php if (!$up): ?><div class="alert alert-light border">No upcoming events right now. Please check back soon.</div><?php endif; ?>
<div class="row g-3"><?php foreach ($up as $ev) ev_card($ev); ?></div>
<?php if ($past): ?><h2 class="h5 mt-5 mb-3 text-muted">Recent events</h2><div class="row g-3"><?php foreach ($past as $ev) ev_card($ev, true); ?></div><?php endif; ?>
<?php public_footer();
