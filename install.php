<?php
require __DIR__ . '/includes/bootstrap.php';
$msg = ''; $done = false;
try { $exists = (int)$pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() > 0; } catch (Throwable $t) { $exists = false; }
if ($exists) { die('Already installed. For security, delete install.php from your server.'); }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $u = trim($_POST['username'] ?? ''); $p = $_POST['password'] ?? '';
    if ($u === '' || strlen($p) < 8) { $msg = 'Username required and password must be at least 8 characters.'; }
    else {
        $pdo->exec("CREATE TABLE IF NOT EXISTS users (id INT AUTO_INCREMENT PRIMARY KEY, username VARCHAR(50) NOT NULL UNIQUE, password_hash VARCHAR(255) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS settings (skey VARCHAR(50) PRIMARY KEY, svalue TEXT) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS districts (id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, overseer VARCHAR(120), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS branches (id INT AUTO_INCREMENT PRIMARY KEY, district_id INT NOT NULL, name VARCHAR(120) NOT NULL, address VARCHAR(255), phone VARCHAR(40), pastor VARCHAR(120), service_times VARCHAR(255), created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE RESTRICT) ENGINE=InnoDB");
        $pdo->exec("CREATE TABLE IF NOT EXISTS news (id INT AUTO_INCREMENT PRIMARY KEY, title VARCHAR(200) NOT NULL, body TEXT NOT NULL, image VARCHAR(120) NULL, image_caption VARCHAR(255) NULL, type ENUM('daily','weekly','special') NOT NULL DEFAULT 'daily', district_id INT NULL, publish_date DATE NOT NULL, is_published TINYINT(1) NOT NULL DEFAULT 1, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (type, publish_date), FOREIGN KEY (district_id) REFERENCES districts(id) ON DELETE SET NULL) ENGINE=InnoDB");
        $pdo->prepare('INSERT INTO users (username, password_hash) VALUES (?, ?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT)]);
        $done = true;
    }
}
page_head('Install'); ?>
<main class="container"><div class="card auth-card"><div class="card-body p-4">
<h3 class="mb-3">Install</h3>
<?php if ($done): ?>
  <div class="alert alert-success"><b>Installed!</b> Now delete <code>install.php</code> from your server.</div>
  <a class="btn btn-primary" href="<?= BASE ?>/admin/login.php">Go to admin login</a>
<?php else: ?>
  <?php if ($msg): ?><div class="alert alert-danger"><?= e($msg) ?></div><?php endif; ?>
  <p class="text-muted">Create your administrator account.</p>
  <form method="post"><?= csrf_field() ?>
    <label class="form-label">Username</label><input class="form-control mb-3" type="text" name="username" required>
    <label class="form-label">Password (min 8 characters)</label><input class="form-control mb-3" type="password" name="password" required>
    <button class="btn btn-primary w-100">Install</button>
  </form>
<?php endif; ?>
</div></div></main>
<?php page_foot();
