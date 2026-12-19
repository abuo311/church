<?php
require __DIR__ . '/../includes/bootstrap.php';
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $st = $pdo->prepare('SELECT * FROM users WHERE username = ?'); $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password_hash'])) {
        session_regenerate_id(true); $_SESSION['admin_id'] = $u['id']; $_SESSION['admin_role'] = $u['role'] ?? 'admin'; $_SESSION['admin_name'] = $u['full_name'] ?: $u['username']; $_SESSION['admin_district'] = $u['district_id'] ?? null; $_SESSION['admin_branch'] = $u['branch_id'] ?? null; redirect(BASE . '/admin/');
    }
    $err = 'Invalid username or password.'; usleep(400000);
}
page_head('Admin Login'); ?>
<main class="container"><div class="card auth-card"><div class="card-body p-4">
<div class="text-center mb-3">
  <?php if (logo_url()): ?><img class="logo-prev mb-2" src="<?= e(logo_url()) ?>" alt=""><?php endif; ?>
  <h4 class="mb-0"><?= e(setting('site_name')) ?></h4><div class="text-muted">Admin sign in</div>
</div>
<?php if ($err): ?><div class="alert alert-danger"><?= e($err) ?></div><?php endif; ?>
<form method="post"><?= csrf_field() ?>
  <label class="form-label">Username</label><input class="form-control mb-3" type="text" name="username" required autofocus>
  <label class="form-label">Password</label><input class="form-control mb-3" type="password" name="password" required>
  <button class="btn btn-primary w-100">Log in</button>
  <div class="text-center mt-3"><a href="<?= BASE ?>/index.php">&larr; Back to site</a></div>
</form></div></div></main>
<?php page_foot();
