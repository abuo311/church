<?php
require __DIR__ . '/../includes/bootstrap.php';
require_can('settings');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $a = $_POST['action'] ?? '';
    if ($a === 'password') {
        $st = $pdo->prepare('SELECT password_hash FROM users WHERE id=?'); $st->execute([$_SESSION['admin_id']]);
        if (!password_verify($_POST['current'] ?? '', (string)$st->fetchColumn())) flash('Current password is wrong.', 'danger');
        elseif (strlen($_POST['new'] ?? '') < 8) flash('New password must be at least 8 characters.', 'danger');
        else { $pdo->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($_POST['new'], PASSWORD_DEFAULT), $_SESSION['admin_id']]); flash('Password changed.'); }
        redirect('settings.php');
    }
    foreach (['site_name', 'tagline', 'welcome_text', 'footer_text', 'contact_email', 'contact_phone', 'whatsapp_message', 'currency'] as $k)
        save_setting($k, mb_substr(trim($_POST[$k] ?? ''), 0, 500));
    foreach (['primary_color', 'accent_color'] as $k) if (valid_color($_POST[$k] ?? '')) save_setting($k, $_POST[$k]);
    save_setting('whatsapp_number', preg_replace('/\D/', '', $_POST['whatsapp_number'] ?? ''));
    foreach (['facebook_url', 'youtube_url', 'instagram_url', 'tiktok_url', 'x_url'] as $k) {
        $u = trim($_POST[$k] ?? ''); save_setting($k, preg_match('~^https?://~i', $u) ? mb_substr($u, 0, 300) : '');
    }
    save_setting('show_slider', isset($_POST['show_slider']) ? '1' : '0');
    foreach (['map_lat' => [-90, 90], 'map_lng' => [-180, 180]] as $k => [$lo, $hi]) { $cv = coord($_POST[$k] ?? '', $lo, $hi); if ($cv !== null) save_setting($k, $cv); }
    save_setting('map_zoom', (string)max(2, min(18, (int)($_POST['map_zoom'] ?? 7))));
    save_setting('news_per_page', (string)max(1, min(50, (int)($_POST['news_per_page'] ?? 6))));

    $dir = __DIR__ . '/../uploads/';
    if (!empty($_POST['remove_logo']) && setting('logo')) { @unlink($dir . setting('logo')); save_setting('logo', ''); }
    if (!empty($_FILES['logo']['tmp_name']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $ok = ['image/png' => 'png', 'image/jpeg' => 'jpg', 'image/gif' => 'gif', 'image/webp' => 'webp', 'image/x-icon' => 'ico', 'image/vnd.microsoft.icon' => 'ico'];
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['logo']['tmp_name']);
        if (!isset($ok[$mime]) || $_FILES['logo']['size'] > 2 * 1024 * 1024) flash('Logo must be PNG, JPG, GIF, WEBP or ICO under 2 MB.', 'danger');
        else {
            if (setting('logo')) @unlink($dir . setting('logo'));
            $name = 'logo-' . time() . '.' . $ok[$mime];
            move_uploaded_file($_FILES['logo']['tmp_name'], $dir . $name);
            save_setting('logo', $name);
            flash('Settings saved. Your logo is now the site icon.'); redirect('settings.php');
        }
    }
    if (!isset($_SESSION['flash'])) flash('Settings saved.');
    redirect('settings.php');
}
$s = settings();
admin_header('Settings'); ?>
<h1 class="h3 mb-4">Customize your site</h1>
<div class="card mb-4"><div class="card-body p-4"><form method="post" enctype="multipart/form-data"><?= csrf_field() ?>
  <div class="mb-4">
    <label class="form-label fw-semibold">Logo <span class="text-muted fw-normal">(also used as the browser tab icon)</span></label>
    <?php if ($s['logo']): ?>
      <div class="d-flex align-items-center gap-3 mb-2"><img class="logo-prev" src="<?= e(logo_url()) ?>" alt="Logo">
      <div class="form-check"><input class="form-check-input" type="checkbox" id="rl" name="remove_logo" value="1"><label class="form-check-label" for="rl">Remove current logo</label></div></div>
    <?php endif; ?>
    <input class="form-control" type="file" name="logo" accept="image/png,image/jpeg,image/gif,image/webp,image/x-icon">
  </div>
  <div class="row g-3">
    <div class="col-md-6"><label class="form-label">Church / site name</label><input class="form-control" type="text" name="site_name" value="<?= e($s['site_name']) ?>" required></div>
    <div class="col-md-6"><label class="form-label">Tagline</label><input class="form-control" type="text" name="tagline" value="<?= e($s['tagline']) ?>"></div>
    <div class="col-12"><label class="form-label">Welcome message</label><textarea class="form-control" rows="3" name="welcome_text"><?= e($s['welcome_text']) ?></textarea></div>
    <div class="col-6 col-md-3"><label class="form-label">Main color</label><input class="form-control form-control-color w-100" type="color" name="primary_color" value="<?= e($s['primary_color']) ?>"></div>
    <div class="col-6 col-md-3"><label class="form-label">Accent color</label><input class="form-control form-control-color w-100" type="color" name="accent_color" value="<?= e($s['accent_color']) ?>"></div>
    <div class="col-md-6"><label class="form-label">News items per page</label><input class="form-control" type="number" name="news_per_page" min="1" max="50" value="<?= e($s['news_per_page']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Currency symbol</label><input class="form-control" type="text" name="currency" maxlength="10" value="<?= e($s['currency']) ?>"><div class="form-text">Shown before amounts in the finance pages, e.g. GH₵ or $</div></div>
    <div class="col-md-6"><label class="form-label">Contact email</label><input class="form-control" type="email" name="contact_email" value="<?= e($s['contact_email']) ?>"></div>
    <div class="col-md-6"><label class="form-label">Contact phone</label><input class="form-control" type="text" name="contact_phone" value="<?= e($s['contact_phone']) ?>"></div>
    <div class="col-12"><label class="form-label">Footer text</label><input class="form-control" type="text" name="footer_text" value="<?= e($s['footer_text']) ?>"></div>
    <div class="col-12"><hr><h2 class="h6">WhatsApp &amp; social media</h2></div>
    <div class="col-md-6"><label class="form-label">WhatsApp number</label><input class="form-control" type="text" name="whatsapp_number" value="<?= e($s['whatsapp_number']) ?>" placeholder="233241234567">
      <div class="form-text">International format, digits only, no + or leading 0 (Ghana: 233 + number without the 0). Leave empty to hide the WhatsApp button.</div></div>
    <div class="col-md-6"><label class="form-label">WhatsApp greeting message</label><input class="form-control" type="text" name="whatsapp_message" value="<?= e($s['whatsapp_message']) ?>"></div>
    <div class="col-md-4"><label class="form-label">Facebook page URL</label><input class="form-control" type="text" name="facebook_url" value="<?= e($s['facebook_url']) ?>" placeholder="https://facebook.com/..."></div>
    <div class="col-md-4"><label class="form-label">YouTube URL</label><input class="form-control" type="text" name="youtube_url" value="<?= e($s['youtube_url']) ?>" placeholder="https://youtube.com/..."></div>
    <div class="col-md-4"><label class="form-label">Instagram URL</label><input class="form-control" type="text" name="instagram_url" value="<?= e($s['instagram_url']) ?>" placeholder="https://instagram.com/..."></div>
    <div class="col-md-4"><label class="form-label">TikTok URL</label><input class="form-control" type="text" name="tiktok_url" value="<?= e($s['tiktok_url']) ?>" placeholder="https://tiktok.com/@..."></div>
    <div class="col-md-4"><label class="form-label">X (Twitter) URL</label><input class="form-control" type="text" name="x_url" value="<?= e($s['x_url']) ?>" placeholder="https://x.com/..."></div>
    <div class="col-12"><hr><h2 class="h6">Map starting view</h2></div>
    <div class="col-md-4"><label class="form-label">Centre latitude</label><input class="form-control" type="number" step="any" name="map_lat" value="<?= e($s['map_lat']) ?>"></div>
    <div class="col-md-4"><label class="form-label">Centre longitude</label><input class="form-control" type="number" step="any" name="map_lng" value="<?= e($s['map_lng']) ?>"></div>
    <div class="col-md-4"><label class="form-label">Zoom (2-18)</label><input class="form-control" type="number" min="2" max="18" name="map_zoom" value="<?= e($s['map_zoom']) ?>"></div>
    <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="ss" name="show_slider" <?= $s['show_slider'] === '1' ? 'checked' : '' ?>><label class="form-check-label" for="ss">Show photo slider on the home page</label></div></div>
  </div>
  <button class="btn btn-primary mt-4">Save settings</button>
</form></div></div>

<div class="card"><div class="card-body p-4"><h2 class="h5 mb-3">Change admin password</h2>
<form method="post"><?= csrf_field() ?><input type="hidden" name="action" value="password">
  <div class="row g-3"><div class="col-md-6"><label class="form-label">Current password</label><input class="form-control" type="password" name="current" required></div>
  <div class="col-md-6"><label class="form-label">New password (min 8)</label><input class="form-control" type="password" name="new" required></div></div>
  <button class="btn btn-outline-primary mt-3">Change password</button>
</form></div></div>
<?php admin_footer();
