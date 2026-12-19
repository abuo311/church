<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('news');
$dir = __DIR__ . '/../uploads/news/';
if (!is_dir($dir)) @mkdir($dir, 0755, true);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        flash('Image too large for the server. Use a smaller image, or increase post_max_size and upload_max_filesize in php.ini.', 'danger');
        redirect('news.php');
    }
    csrf_check();
    if (($_POST['action'] ?? '') === 'delete') {
        $st = $pdo->prepare('SELECT image FROM news WHERE id = ?'); $st->execute([(int)$_POST['id']]);
        if ($im = $st->fetchColumn()) @unlink($dir . $im);
        $pdo->prepare('DELETE FROM news WHERE id = ?')->execute([(int)$_POST['id']]);
        flash('News deleted.'); redirect('news.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $type = in_array($_POST['type'] ?? '', ['daily', 'weekly', 'special'], true) ? $_POST['type'] : 'daily';
    $did = (int)($_POST['district_id'] ?? 0) ?: null;
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_POST['publish_date'] ?? '') ? $_POST['publish_date'] : date('Y-m-d');
    $title = trim($_POST['title'] ?? ''); $body = trim($_POST['body'] ?? ''); $pub = isset($_POST['is_published']) ? 1 : 0;
    if ($title === '' || $body === '') { flash('Title and body are required.', 'danger'); redirect($id ? "news.php?edit=$id" : 'news.php?new=1'); }

    $old = '';
    if ($id) { $st = $pdo->prepare('SELECT image FROM news WHERE id = ?'); $st->execute([$id]); $old = (string)$st->fetchColumn(); }
    $img = $old !== '' ? $old : null; $imgFail = false;
    if (!empty($_POST['remove_image']) && $old !== '') { @unlink($dir . $old); $img = null; $old = ''; }
    $up = $_FILES['image'] ?? null;
    if ($up && $up['error'] !== UPLOAD_ERR_NO_FILE) {
        $fn = ($up['error'] === UPLOAD_ERR_OK && $up['size'] <= 15 * 1024 * 1024)
            ? save_upload_image($up['tmp_name'], $dir . 'n-' . date('YmdHis') . '-' . bin2hex(random_bytes(4))) : null;
        if ($fn) { if ($old !== '') @unlink($dir . $old); $img = $fn; } else $imgFail = true;
    }
    $cap = $img ? mb_substr(trim($_POST['image_caption'] ?? ''), 0, 255) : '';

    if ($id) {
        $pdo->prepare('UPDATE news SET title=?, body=?, image=?, image_caption=?, type=?, district_id=?, publish_date=?, is_published=? WHERE id=?')
            ->execute([$title, $body, $img, $cap, $type, $did, $date, $pub, $id]);
    } else {
        $pdo->prepare('INSERT INTO news (title, body, image, image_caption, type, district_id, publish_date, is_published) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$title, $body, $img, $cap, $type, $did, $date, $pub]);
    }
    if ($imgFail) flash('News saved, but the image was not uploaded. Use a JPG, PNG, GIF or WEBP within the server size limit.', 'warning');
    else flash('News saved.');
    redirect('news.php');
}

$districts = $pdo->query('SELECT id, name FROM districts ORDER BY name')->fetchAll();
$edit = null;
if (isset($_GET['edit'])) { $st = $pdo->prepare('SELECT * FROM news WHERE id = ?'); $st->execute([(int)$_GET['edit']]); $edit = $st->fetch() ?: null; }
$showForm = $edit || isset($_GET['new']);
$f = $edit ?: ['id' => 0, 'title' => '', 'body' => '', 'image' => null, 'image_caption' => '', 'type' => 'daily', 'district_id' => null, 'publish_date' => date('Y-m-d'), 'is_published' => 1];

admin_header('News'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1 class="h3 mb-0">News</h1>
  <?php if (!$showForm): ?><a class="btn btn-primary" href="?new=1">+ Post news</a><?php endif; ?>
</div>
<?php if ($showForm): ?>
<div class="card"><div class="card-body p-4"><h2 class="h5 mb-3"><?= $f['id'] ? 'Edit' : 'New' ?> news item</h2>
<form method="post" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <div class="mb-3"><label class="form-label">Title</label><input class="form-control" type="text" name="title" value="<?= e($f['title']) ?>" required maxlength="200"></div>
  <div class="row g-3 mb-3">
    <div class="col-md-4"><label class="form-label">Type</label>
      <select class="form-select" name="type"><?php foreach (['daily', 'weekly', 'special'] as $t): ?><option value="<?= $t ?>" <?= $f['type'] === $t ? 'selected' : '' ?>><?= ucfirst($t) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Show for district</label>
      <select class="form-select" name="district_id"><option value="0">All districts</option>
        <?php foreach ($districts as $d): ?><option value="<?= $d['id'] ?>" <?= (int)$f['district_id'] === (int)$d['id'] ? 'selected' : '' ?>><?= e($d['name']) ?></option><?php endforeach; ?></select></div>
    <div class="col-md-4"><label class="form-label">Publish date</label><input class="form-control" type="date" name="publish_date" value="<?= e($f['publish_date']) ?>">
      <div class="form-text">Future dates stay hidden until that day.</div></div>
  </div>
  <div class="mb-3"><label class="form-label">Content</label><textarea class="form-control" rows="7" name="body" required><?= e($f['body']) ?></textarea></div>

  <div class="border rounded p-3 mb-3">
    <label class="form-label fw-semibold"><i class="bi bi-image"></i> News image <span class="text-muted fw-normal">(optional)</span></label>
    <?php if (!empty($f['image'])): ?>
      <div class="mb-2"><img class="img-thumbnail" style="max-width:220px" src="<?= BASE ?>/uploads/news/<?= e(rawurlencode($f['image'])) ?>" alt="">
      <div class="form-check mt-2"><input class="form-check-input" type="checkbox" id="ri" name="remove_image" value="1"><label class="form-check-label" for="ri">Remove this image</label></div>
      <div class="form-text">Choose a new file below to replace it.</div></div>
    <?php endif; ?>
    <input class="form-control mb-2" type="file" name="image" accept="image/jpeg,image/png,image/gif,image/webp">
    <label class="form-label">Image caption</label>
    <input class="form-control" type="text" name="image_caption" maxlength="255" value="<?= e($f['image_caption'] ?? '') ?>" placeholder="e.g. Choir ministering at Sunday service">
  </div>

  <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="pub" name="is_published" <?= $f['is_published'] ? 'checked' : '' ?>><label class="form-check-label" for="pub">Published</label></div>
  <button class="btn btn-primary">Save</button> <a class="btn btn-outline-secondary" href="news.php">Cancel</a>
</form></div></div>
<?php else: ?>
<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>Image</th><th>Date</th><th>Title</th><th>Type</th><th>District</th><th>Status</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($pdo->query('SELECT n.*, d.name AS district FROM news n LEFT JOIN districts d ON d.id = n.district_id ORDER BY n.publish_date DESC, n.id DESC LIMIT 200') as $n): ?>
<tr><td style="width:70px"><?php if (!empty($n['image'])): ?><img src="<?= BASE ?>/uploads/news/<?= e(rawurlencode($n['image'])) ?>" alt="" style="width:56px;height:40px;object-fit:cover;border-radius:6px"><?php endif; ?></td>
<td class="text-nowrap"><?= e($n['publish_date']) ?></td><td><?= e($n['title']) ?></td><td><span class="badge text-bg-secondary"><?= e($n['type']) ?></span></td>
<td><?= e($n['district'] ?? 'All') ?></td><td><?= $n['is_published'] ? '<span class="badge text-bg-success">Live</span>' : '<span class="badge text-bg-warning">Draft</span>' ?></td>
<td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $n['id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this news item?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $n['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php endif; admin_footer();
