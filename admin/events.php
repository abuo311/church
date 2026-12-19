<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('events');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $id = (int)($_POST['id'] ?? 0);
    require_write();
    if ($id) { $s0 = $pdo->prepare('SELECT branch_id FROM events WHERE id = ?'); $s0->execute([$id]); $r0 = $s0->fetch(); if (!$r0 || !in_scope($r0['branch_id'])) { flash('Record not found.', 'danger'); redirect('events.php'); } }
    if (($_POST['action'] ?? '') === 'delete') { $pdo->prepare('DELETE FROM events WHERE id = ?')->execute([$id]); flash('Event deleted.'); redirect('events.php'); }
    $t = fn($k, $m = 200) => mb_substr(trim($_POST[$k] ?? ''), 0, $m);
    $d = vdate($_POST['event_date'] ?? '');
    if ($t('title') === '' || !$d) { flash('Title and a valid date are required.', 'danger'); redirect($id ? "events.php?edit=$id" : 'events.php'); }
    $v = [$t('title'), $t('description', 3000), $d, $t('event_time', 30), $t('location'), (own_branch() ?: ((int)($_POST['branch_id'] ?? 0) ?: null))];
    if ($id) $pdo->prepare('UPDATE events SET title=?, description=?, event_date=?, event_time=?, location=?, branch_id=? WHERE id=?')->execute([...$v, $id]);
    else $pdo->prepare('INSERT INTO events (title, description, event_date, event_time, location, branch_id) VALUES (?,?,?,?,?,?)')->execute($v);
    flash('Event saved.'); redirect('events.php');
}
$edit = null;
if (isset($_GET['edit'])) { $s = $pdo->prepare('SELECT * FROM events WHERE id = ?'); $s->execute([(int)$_GET['edit']]); $edit = $s->fetch() ?: null; if ($edit && (!in_scope($edit['branch_id']) || readonly_user())) $edit = null; }
$f = $edit ?: ['id' => 0, 'title' => '', 'description' => '', 'event_date' => date('Y-m-d'), 'event_time' => '', 'location' => '', 'branch_id' => null];
admin_header('Events'); ?>
<h1 class="h3 mb-3">Events &amp; Programmes</h1>
<?php if (!readonly_user()): ?>
<div class="card mb-4"><div class="card-body p-4"><h2 class="h5 mb-3"><?= $f['id'] ? 'Edit event' : 'Add event' ?></h2>
<form method="post" class="row g-3"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$f['id'] ?>">
  <?= fld('Title', 'title', $f['title'], 'text', 'col-md-6', 'required maxlength="200"') ?>
  <?= fld('Date', 'event_date', $f['event_date'], 'date', 'col-md-3', 'required') ?>
  <?= fld('Time', 'event_time', $f['event_time'], 'text', 'col-md-3', 'placeholder="9:00 AM"') ?>
  <?= fld('Location', 'location', $f['location'], 'text', 'col-md-6') ?>
  <div class="col-md-6"><label class="form-label">Branch / Local</label><?= branch_select('branch_id', $f['branch_id'], 'All branches') ?></div>
  <div class="col-12"><label class="form-label">Description</label><textarea class="form-control" rows="3" name="description"><?= e($f['description']) ?></textarea></div>
  <div class="col-12"><button class="btn btn-primary">Save event</button> <?php if ($f['id']): ?><a class="btn btn-outline-secondary" href="events.php">Cancel</a><?php endif; ?></div>
</form></div></div>
<?php endif; ?>
<div class="table-responsive shadow-sm rounded"><table class="table table-hover align-middle mb-0">
<thead class="table-light"><tr><th>Date</th><th>Event</th><th>Where</th><th>Branch</th><th class="text-end">Actions</th></tr></thead><tbody>
<?php foreach ($pdo->query('SELECT e.*, b.name AS branch FROM events e LEFT JOIN branches b ON b.id = e.branch_id WHERE ' . scope_where('e.branch_id') . ' ORDER BY e.event_date DESC LIMIT 100') as $r): ?>
<tr class="<?= $r['event_date'] < date('Y-m-d') ? 'text-muted' : '' ?>"><td class="text-nowrap"><?= e($r['event_date']) ?> <?= e($r['event_time']) ?></td><td><?= e($r['title']) ?></td><td><?= e($r['location']) ?></td><td><?= e($r['branch'] ?? 'All') ?></td>
<td class="text-end text-nowrap"><?php if (!readonly_user()): ?><a class="btn btn-sm btn-outline-primary" href="?edit=<?= $r['id'] ?>">Edit</a>
<form method="post" class="d-inline" onsubmit="return confirm('Delete this event?')"><?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= $r['id'] ?>"><button class="btn btn-sm btn-outline-danger">Delete</button></form><?php endif; ?></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php admin_footer();
