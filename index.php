<?php
require __DIR__ . '/includes/bootstrap.php';
$type = $_GET['type'] ?? 'all';
$did  = (int)($_GET['district'] ?? 0);
$page = max(1, (int)($_GET['page'] ?? 1));
$per  = max(1, (int)setting('news_per_page', '6'));

$where = ['n.is_published = 1', 'n.publish_date <= CURDATE()']; $params = [];
if (in_array($type, ['daily', 'weekly', 'special'], true)) { $where[] = 'n.type = ?'; $params[] = $type; } else { $type = 'all'; }
if ($did) { $where[] = '(n.district_id IS NULL OR n.district_id = ?)'; $params[] = $did; }
$w = implode(' AND ', $where);

$st = $pdo->prepare("SELECT COUNT(*) FROM news n WHERE $w"); $st->execute($params);
$total = (int)$st->fetchColumn(); $pages = max(1, (int)ceil($total / $per)); $page = min($page, $pages);
$off = ($page - 1) * $per;
$st = $pdo->prepare("SELECT n.*, d.name AS district FROM news n LEFT JOIN districts d ON d.id = n.district_id WHERE $w ORDER BY n.publish_date DESC, n.id DESC LIMIT $per OFFSET $off");
$st->execute($params); $items = $st->fetchAll();
$districts = $pdo->query('SELECT id, name FROM districts ORDER BY name')->fetchAll();
$slides = setting('show_slider', '1') === '1' ? $pdo->query('SELECT * FROM gallery ORDER BY id DESC LIMIT 6')->fetchAll() : [];
try { $events = $pdo->query("SELECT e.*, b.name AS branch FROM events e LEFT JOIN branches b ON b.id = e.branch_id WHERE e.event_date >= CURDATE() ORDER BY e.event_date, e.id LIMIT 3")->fetchAll(); }
catch (Throwable $t) { $events = []; }

function qs(array $o): string { return '?' . http_build_query(array_merge($_GET, $o)); }
$badge = ['daily' => 'text-bg-primary', 'weekly' => 'text-bg-success', 'special' => 'badge-accent'];

public_header('News'); ?>
<section class="hero p-4 p-md-5 mb-4">
  <h1 class="display-6 fw-bold mb-1"><?= e(setting('site_name')) ?></h1>
  <p class="lead mb-2"><?= e(setting('tagline')) ?></p>
  <p class="mb-0 opacity-75"><?= e(setting('welcome_text')) ?></p>
</section>

<?php if ($slides): ?>
<div id="hs" class="carousel slide shadow-sm rounded-4 overflow-hidden mb-2 reveal" data-bs-ride="carousel" data-bs-interval="4500">
  <div class="carousel-indicators">
    <?php foreach ($slides as $i => $sl): ?><button type="button" data-bs-target="#hs" data-bs-slide-to="<?= $i ?>" class="<?= $i ? '' : 'active' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach; ?>
  </div>
  <div class="carousel-inner">
    <?php foreach ($slides as $i => $sl): ?>
    <div class="carousel-item <?= $i ? '' : 'active' ?>">
      <img class="d-block w-100 slide-img" src="<?= BASE ?>/uploads/gallery/<?= rawurlencode($sl['filename']) ?>" alt="<?= e($sl['caption']) ?>">
      <div class="carousel-caption text-start">
        <span class="badge badge-accent mb-1"><?= e(gallery_cats()[$sl['category']] ?? '') ?></span>
        <?php if ($sl['caption']): ?><h3 class="h5 mb-0"><?= e($sl['caption']) ?></h3><?php endif; ?>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <button class="carousel-control-prev" type="button" data-bs-target="#hs" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span><span class="visually-hidden">Previous</span></button>
  <button class="carousel-control-next" type="button" data-bs-target="#hs" data-bs-slide="next"><span class="carousel-control-next-icon"></span><span class="visually-hidden">Next</span></button>
</div>
<div class="text-end mb-4"><a href="<?= BASE ?>/gallery.php">View all photos <i class="bi bi-arrow-right"></i></a></div>
<?php endif; ?>

<?php if ($events): ?>
<h2 class="h5 mb-3"><i class="bi bi-calendar-event"></i> Upcoming events</h2>
<div class="row g-3 mb-2">
  <?php foreach ($events as $ev): ?>
  <div class="col-md-4"><div class="card card-lift reveal h-100"><div class="card-body d-flex gap-3">
    <?= date_badge($ev['event_date']) ?>
    <div><div class="fw-semibold"><?= e($ev['title']) ?></div>
      <div class="small text-muted"><?= e(trim(($ev['event_time'] ?: '') . ($ev['location'] ? ' · ' . $ev['location'] : ''), ' ·')) ?></div>
      <?php if ($ev['branch']): ?><div class="small text-muted"><?= e($ev['branch']) ?></div><?php endif; ?></div>
  </div></div></div>
  <?php endforeach; ?>
</div>
<div class="text-end mb-4"><a href="<?= BASE ?>/events.php">All events <i class="bi bi-arrow-right"></i></a></div>
<?php endif; ?>

<div class="d-flex flex-wrap gap-2 align-items-center justify-content-between mb-3">
  <ul class="nav nav-pills gap-1">
    <?php foreach (['all' => 'All News', 'daily' => 'Daily', 'weekly' => 'Weekly', 'special' => 'Special'] as $k => $label): ?>
      <li class="nav-item"><a class="nav-link bg-body border <?= $type === $k ? 'active' : '' ?>" href="<?= e(qs(['type' => $k, 'page' => 1])) ?>"><?= e($label) ?></a></li>
    <?php endforeach; ?>
  </ul>
  <form method="get">
    <input type="hidden" name="type" value="<?= e($type) ?>">
    <select class="form-select" name="district" onchange="this.form.submit()">
      <option value="0">All districts</option>
      <?php foreach ($districts as $d): ?><option value="<?= $d['id'] ?>" <?= $did === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?>
    </select>
  </form>
</div>

<?php if (!$items): ?><div class="alert alert-light border">No news to show yet.</div><?php endif; ?>
<?php foreach ($items as $n): ?>
  <article id="n<?= $n['id'] ?>" class="card news-card card-lift reveal mb-3 overflow-hidden">
    <?php if (!empty($n['image'])): $isrc = BASE . '/uploads/news/' . rawurlencode($n['image']); $cap = $n['image_caption'] ?: $n['title']; ?>
    <a class="news-media" href="<?= e($isrc) ?>" data-lb data-src="<?= e($isrc) ?>" data-caption="<?= e($cap) ?>">
      <img loading="lazy" src="<?= e($isrc) ?>" alt="<?= e($cap) ?>">
      <span class="news-zoom"><i class="bi bi-arrows-fullscreen"></i></span>
      <?php if ($n['image_caption']): ?><span class="news-cap"><i class="bi bi-camera me-1"></i><?= e($n['image_caption']) ?></span><?php endif; ?>
    </a>
    <?php endif; ?>
    <div class="card-body">
      <span class="badge <?= $badge[$n['type']] ?? 'text-bg-secondary' ?> text-uppercase"><?= e($n['type']) ?></span>
      <h2 class="h4 mt-2 mb-1"><?= e($n['title']) ?></h2>
      <div class="text-muted small mb-3"><?= e(date('D, j M Y', strtotime($n['publish_date']))) ?> · <?= $n['district'] ? e($n['district']) . ' District' : 'All districts' ?></div>
      <p class="mb-3"><?= nl2br(e($n['body'])) ?></p>
      <a class="btn btn-sm btn-success" target="_blank" rel="noopener" href="<?= e(wa_link($n['title'] . ' - ' . site_url() . '/index.php#n' . $n['id'], true)) ?>"><i class="bi bi-whatsapp"></i> Share</a>
    </div>
  </article>
<?php endforeach; ?>

<?php if ($pages > 1): ?>
<nav><ul class="pagination justify-content-center mt-4">
  <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(qs(['page' => max(1, $page - 1)])) ?>">&laquo; Newer</a></li>
  <li class="page-item disabled"><span class="page-link">Page <?= $page ?> of <?= $pages ?></span></li>
  <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(qs(['page' => min($pages, $page + 1)])) ?>">Older &raquo;</a></li>
</ul></nav>
<?php endif; ?>
<?php lightbox_modal(); public_footer();
