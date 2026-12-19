<?php
require __DIR__ . '/../includes/bootstrap.php';
require_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $s = $pdo->prepare('SELECT password_hash FROM users WHERE id = ?'); $s->execute([$_SESSION['admin_id']]);
    if (!password_verify($_POST['current'] ?? '', (string)$s->fetchColumn())) flash('Current password is wrong.', 'danger');
    elseif (strlen($_POST['new'] ?? '') < 8) flash('New password must be at least 8 characters.', 'danger');
    else { $pdo->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $_SESSION['admin_id']]); flash('Password changed.'); }
    redirect('account.php');
}
admin_header('Change password'); ?>
<h1 class="h3 mb-3">Change my password</h1>
<div class="card" style="max-width:520px"><div class="card-body p-4"><form method="post"><?= csrf_field() ?>
  <label class="form-label">Current password</label><input class="form-control mb-3" type="password" name="current" required>
  <label class="form-label">New password (min 8 characters)</label><input class="form-control mb-3" type="password" name="new" required>
  <button class="btn btn-primary">Change password</button></form></div></div>
<?php admin_footer();
