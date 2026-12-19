<?php
require __DIR__ . '/includes/bootstrap.php';
$cats = gallery_cats();
$cat  = $_GET['cat'] ?? 'all'; if (!isset($cats[$cat])) $cat = 'all';
$page = max(1, (int)($_GET['page'] ?? 1)); $per = 24;
$w = $cat === 'all' ? '1' : 'category = ?'; $params = $cat === 'all' ? [] : [$cat];
$st = $pdo->prepare("SELECT COUNT(*) FROM gallery WHERE $w"); $st->execute($params);
$pages = max(1, (int)ceil($st->fetchColumn() / $per)); $page = min($page, $pages); $off = ($page - 1) * $per;
$st = $pdo->prepare("SELECT * FROM gallery WHERE $w ORDER BY id DESC LIMIT $per OFFSET $off"); $st->execute($params);
$photos = $st->fetchAll();
function gqs(array $o): string { return '?' . http_build_query(array_merge($_GET, $o)); }

public_header('Gallery'); ?>
<h1 class="h2 mb-3">Photo Gallery</h1>
<ul class="nav nav-pills gap-1 mb-4">
  <li class="nav-item"><a class="nav-link bg-body border <?= $cat === 'all' ? 'active' : '' ?>" href="<?= e(gqs(['cat' => 'all', 'page' => 1])) ?>">All</a></li>
  <?php foreach ($cats as $k => $label): ?>
    <li class="nav-item"><a class="nav-link bg-body border <?= $cat === $k ? 'active' : '' ?>" href="<?= e(gqs(['cat' => $k, 'page' => 1])) ?>"><?= e($label) ?></a></li>
  <?php endforeach; ?>
</ul>

<?php if (!$photos): ?><div class="alert alert-light border">No photos have been uploaded yet.</div><?php endif; ?>
<div class="row g-3">
<?php foreach ($photos as $p): $src = BASE . '/uploads/gallery/' . rawurlencode($p['filename']); ?>
  <div class="col-6 col-md-4 col-lg-3 reveal">
    <a class="g-item" href="<?= e($src) ?>" data-lb data-src="<?= e($src) ?>" data-caption="<?= e($p['caption']) ?>">
      <img loading="lazy" src="<?= e($src) ?>" alt="<?= e($p['caption'] ?: $cats[$p['category']]) ?>">
      <span class="badge badge-accent"><?= e($cats[$p['category']]) ?></span>
      <?php if ($p['caption']): ?><span class="g-cap"><?= e($p['caption']) ?></span><?php endif; ?>
    </a>
  </div>
<?php endforeach; ?>
</div>

<?php if ($pages > 1): ?>
<nav><ul class="pagination justify-content-center mt-4">
  <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(gqs(['page' => max(1, $page - 1)])) ?>">&laquo; Newer</a></li>
  <li class="page-item disabled"><span class="page-link">Page <?= $page ?> of <?= $pages ?></span></li>
  <li class="page-item <?= $page >= $pages ? 'disabled' : '' ?>"><a class="page-link" href="<?= e(gqs(['page' => min($pages, $page + 1)])) ?>">Older &raquo;</a></li>
</ul></nav>
<?php endif; ?>

<div class="modal fade" id="lb" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content bg-dark text-white border-0">
  <div class="modal-header border-0"><span id="lbCap" class="fw-semibold"></span><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button></div>
  <div class="modal-body text-center position-relative p-0">
    <button type="button" class="lb-nav" id="lbPrev" aria-label="Previous"><i class="bi bi-chevron-left"></i></button>
    <img id="lbImg" class="img-fluid" style="max-height:72vh" alt="">
    <button type="button" class="lb-nav" id="lbNext" aria-label="Next"><i class="bi bi-chevron-right"></i></button>
  </div>
  <div class="modal-footer border-0 justify-content-between"><span id="lbCount" class="small opacity-75"></span>
    <a id="lbWa" class="btn btn-success btn-sm" target="_blank" rel="noopener"><i class="bi bi-whatsapp"></i> Share on WhatsApp</a></div>
</div></div></div>
<?php public_footer();
