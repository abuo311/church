<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('gallery');
$dir = __DIR__ . '/../uploads/gallery/';
if (!is_dir($dir)) @mkdir($dir, 0755, true);
$cats = gallery_cats();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Upload too large for the server. Upload fewer or smaller photos, or increase post_max_size and upload_max_filesize in php.ini.', 'danger');
        redirect('gallery.php');
    }
    csrf_check();
    $a = $_POST['action'] ?? ''; $id = (int)($_POST['id'] ?? 0);
    if ($a === 'delete') {
        $st = $pdo->prepare('SELECT filename FROM gallery WHERE id = ?'); $st->execute([$id]);
        if ($fn = $st->fetchColumn()) { @unlink($dir . $fn); $pdo->prepare('DELETE FROM gallery WHERE id = ?')->execute([$id]); flash('Photo deleted.'); }
    } elseif ($a === 'save') {
        $c = isset($cats[$_POST['category'] ?? '']) ? $_POST['category'] : 'service';
        $pdo->prepare('UPDATE gallery SET category = ?, caption = ? WHERE id = ?')->execute([$c, mb_substr(trim($_POST['caption'] ?? ''), 0, 255), $id]);
        flash('Photo updated.');
    } elseif ($a === 'upload') {
        $c = isset($cats[$_POST['category'] ?? '']) ? $_POST['category'] : 'service';
        $cap = mb_substr(trim($_POST['caption'] ?? ''), 0, 255);
        $f = $_FILES['images'] ?? null; $ok = 0; $bad = 0;
        if ($f && is_array($f['name'])) {
            foreach ($f['name'] as $i => $n) {
                if ($f['error'][$i] === UPLOAD_ERR_NO_FILE) continue;
                if ($f['error'][$i] !== UPLOAD_ERR_OK || $f['size'][$i] > 15 * 1024 * 1024) { $bad++; continue; }
                $fn = save_upload_image($f['tmp_name'][$i], $dir . 'g-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)));
                if ($fn) { $pdo->prepare('INSERT INTO gallery (category, caption, filename) VALUES (?,?,?)')->execute([$c, $cap, $fn]); $ok++; } else $bad++;
            }
        }
        if ($ok) flash("$ok photo(s) uploaded." . ($bad ? " $bad failed (only JPG, PNG, GIF or WEBP under the server's size limit are accepted)." : ''), $bad ? 'warning' : 'success');
        else flash('No photos were uploaded. Choose JPG, PNG, GIF or WEBP files (check the server upload size limit).', 'danger');
    }
    redirect('gallery.php');
}

$edit = null;
if (isset($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM gallery WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null; }
$fc = $_GET['cat'] ?? 'all'; if (!isset($cats[$fc])) $fc = 'all';
$q = $fc === 'all' ? $pdo->query('SELECT * FROM gallery ORDER BY id DESC LIMIT 200') : $pdo->prepare('SELECT * FROM gallery WHERE category = ? ORDER BY id DESC LIMIT 200');
if ($fc !== 'all') $q->execute([$fc]);
$photos = $q->fetchAll();

admin_header('Gallery'); ?>
<h1 class="h3 mb-4">Photo Gallery</h1>

<?php if ($edit): ?>
<div class="card mb-4"><div class="card-body p-4"><h2 class="h5 mb-3">Edit photo</h2>
<form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
  <div class="col-md-2"><img class="img-fluid rounded" src="<?= BASE ?>/uploads/gallery/<?= e(rawurlencode($edit['filename'])) ?>" alt=""></div>
  <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category">
    <?php foreach ($cats as $k => $l): ?><option value="<?= $k ?>" <?= $edit['category'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-6"><label class="form-label">Caption</label><input class="form-control" type="text" name="caption" maxlength="255" value="<?= e($edit['caption']) ?>"></div>
  <div class="col-12"><button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="gallery.php">Cancel</a></div>
</form></div></div>
<?php else: ?>
<div class="card mb-4"><div class="card-body p-4"><h2 class="h5 mb-3">Upload photos</h2>
<form method="post" enctype="multipart/form-data" class="row g-3"><?= csrf_field() ?><input type="hidden" name="action" value="upload">
  <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category">
    <?php foreach ($cats as $k => $l): ?><option value="<?= $k ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
  <div class="col-md-8"><label class="form-label">Caption <span class="text-muted">(optional, applied to all photos in this upload)</span></label><input class="form-control" type="text" name="caption" maxlength="255" placeholder="e.g. Sunday Service, 14 Dec"></div>
  <div class="col-12"><label class="form-label">Photos</label><input class="form-control" type="file" name="images[]" accept="image/jpeg,image/png,image/gif,image/webp" multiple required>
    <div class="form-text">Select several at once (hold Ctrl). Large photos are automatically resized for fast loading.</div></div>
  <div class="col-12"><button class="btn btn-primary"><i class="bi bi-cloud-upload"></i> Upload</button></div>
</form></div></div>
<?php endif; ?>

<ul class="nav nav-pills gap-1 mb-3">
  <li class="nav-item"><a class="nav-link bg-body border <?= $fc === 'all' ? 'active' : '' ?>" href="?cat=all">All</a></li>
  <?php foreach ($cats as $k => $l): ?><li class="nav-item"><a class="nav-link bg-body border <?= $fc === $k ? 'active' : '' ?>" href="?cat=<?= $k ?>"><?= e($l) ?></a></li><?php endforeach; ?>
</ul>
<?php if (!$photos): ?><div class="alert alert-light border">No photos yet.</div><?php endif; ?>
<div class="row g-3">
<?php foreach ($photos as $p): ?>
  <div class="col-6 col-md-4 col-lg-3"><div class="card h-100">
    <img class="card-img-top" style="aspect-ratio:4/3;object-fit:cover" loading="lazy" src="<?= BASE ?>/uploads/gallery/<?= e(rawurlencode($p['filename'])) ?>" alt="">
    <div class="card-body p-2"><span class="badge badge-accent"><?= e($cats[$p['category']]) ?></span>
      <div class="small mt-1 text-truncate" title="<?= e($p['caption']) ?>"><?= e($p['caption'] ?: '—') ?></div></div>
    <div class="card-footer bg-transparent border-0 pt-0 pb-2 px-2 d-flex gap-1">
      <a class="btn btn-sm btn-outline-primary flex-fill" href="?edit=<?= $p['id'] ?>">Edit</a>
      <form method="post" class="flex-fill" onsubmit="return confirm('Delete this photo?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn btn-sm btn-outline-danger w-100">Delete</button></form>
    </div></div></div>
<?php endforeach; ?>
</div>
<?php admin_footer();
