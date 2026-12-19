<?php
function hex_rgb(string $h): string {
    $h = ltrim($h, '#');
    return hexdec(substr($h, 0, 2)) . ',' . hexdec(substr($h, 2, 2)) . ',' . hexdec(substr($h, 4, 2));
}
function logo_url(): string {
    $l = setting('logo');
    if (!$l) return '';
    $f = __DIR__ . '/../uploads/' . $l;
    return BASE . '/uploads/' . rawurlencode($l) . '?v=' . (is_file($f) ? filemtime($f) : 0);
}
function site_url(): string {
    $s = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    return $s . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . BASE;
}
function wa_link(?string $text = null, bool $share = false): string {
    if ($share) return 'https://wa.me/?text=' . rawurlencode((string)$text);
    return 'https://wa.me/' . setting('whatsapp_number') . '?text=' . rawurlencode($text ?? setting('whatsapp_message'));
}

function page_head(string $title): void {
    $logo = logo_url(); $p = setting('primary_color'); $a = setting('accent_color'); $rgb = hex_rgb($p); ?>
<!DOCTYPE html>
<html lang="en" data-bs-theme="light"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> | <?= e(setting('site_name')) ?></title>
<script>try{document.documentElement.classList.add('js');var t=localStorage.getItem('theme');if(t)document.documentElement.setAttribute('data-bs-theme',t)}catch(e){}</script>
<?php if ($logo): ?><link rel="icon" href="<?= e($logo) ?>"><link rel="apple-touch-icon" href="<?= e($logo) ?>"><?php endif; ?>
<link rel="stylesheet" href="<?= BASE ?>/assets/vendor/bootstrap.min.css">
<link rel="stylesheet" href="<?= BASE ?>/assets/vendor/icons/bootstrap-icons.min.css">
<link rel="stylesheet" href="<?= BASE ?>/assets/style.css">
<?php if (!empty($GLOBALS['use_map'])): ?><link rel="stylesheet" href="<?= BASE ?>/assets/vendor/leaflet/leaflet.css"><?php endif; ?>
<style>:root{--primary:<?= e($p) ?>;--accent:<?= e($a) ?>;--bs-primary:<?= e($p) ?>;--bs-primary-rgb:<?= $rgb ?>;--bs-link-color-rgb:<?= $rgb ?>;--bs-link-hover-color-rgb:<?= $rgb ?>}</style>
</head><body class="bg-body-tertiary">
<?php }

function page_foot(): void {
    echo '<script src="' . BASE . '/assets/vendor/bootstrap.bundle.min.js"></script>';
    if (!empty($GLOBALS['use_map'])) echo '<script src="' . BASE . '/assets/vendor/leaflet/leaflet.js"></script><script src="' . BASE . '/assets/maps.js"></script>';
    echo '<script src="' . BASE . '/assets/app.js"></script></body></html>';
}

function brand(): string {
    $logo = logo_url();
    return '<a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="' . BASE . '/index.php">' .
           ($logo ? '<img class="brand-logo" src="' . e($logo) . '" alt="">' : '') . '<span>' . e(setting('site_name')) . '</span></a>';
}

function navbar(array $links): void { $cur = basename($_SERVER['SCRIPT_NAME']); ?>
<nav class="navbar navbar-expand-lg app-nav shadow-sm sticky-top" data-bs-theme="dark">
  <div class="container">
    <?= brand() ?>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
    <div class="collapse navbar-collapse" id="mainNav">
      <ul class="navbar-nav ms-auto align-items-lg-center">
        <?php foreach ($links as [$file, $label, $href, $extra]):
          if ($file === 'dd'): ?>
          <li class="nav-item dropdown"><a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown"><?= e($label) ?></a>
            <ul class="dropdown-menu dropdown-menu-end">
              <?php foreach ($href as [$cf, $cl, $ch]): ?><li><a class="dropdown-item <?= $cur === $cf ? 'active' : '' ?>" href="<?= e($ch) ?>"><?= e($cl) ?></a></li><?php endforeach; ?>
            </ul></li>
        <?php else: ?>
          <li class="nav-item"><a class="nav-link <?= $cur === $file ? 'active fw-semibold' : '' ?>" href="<?= e($href) ?>" <?= $extra ?>><?= e($label) ?></a></li>
        <?php endif; endforeach; ?>
        <li class="nav-item"><button class="btn btn-sm btn-outline-light ms-lg-3 my-2 my-lg-0" id="themeToggle" type="button" aria-label="Toggle dark mode"><i class="bi bi-moon-stars"></i></button></li>
      </ul>
    </div>
  </div>
</nav>
<?php }

function public_header(string $title): void {
    page_head($title);
    navbar([
        ['index.php', 'News', BASE . '/index.php', ''],
        ['events.php', 'Events', BASE . '/events.php', ''],
        ['gallery.php', 'Gallery', BASE . '/gallery.php', ''],
        ['branches.php', 'Branches', BASE . '/branches.php', ''],
        ['map.php', 'Map', BASE . '/map.php', ''],
        ['admin', 'Admin', BASE . '/admin/', ''],
    ]);
    echo '<main class="container py-4">';
}

function social_links(): string {
    $o = '';
    $nets = ['facebook_url' => ['facebook', 'Facebook'], 'youtube_url' => ['youtube', 'YouTube'], 'instagram_url' => ['instagram', 'Instagram'],
             'tiktok_url' => ['tiktok', 'TikTok'], 'x_url' => ['twitter-x', 'X']];
    foreach ($nets as $k => [$i, $label])
        if ($u = setting($k)) $o .= '<a class="social social-' . $i . '" href="' . e($u) . '" target="_blank" rel="noopener" aria-label="' . $label . '" title="' . $label . '"><i class="bi bi-' . $i . '"></i></a>';
    if (setting('whatsapp_number')) $o .= '<a class="social social-whatsapp" href="' . e(wa_link()) . '" target="_blank" rel="noopener" aria-label="WhatsApp" title="WhatsApp"><i class="bi bi-whatsapp"></i></a>';
    return $o;
}

function public_footer(): void { $sl = social_links(); $em = setting('contact_email'); $ph = setting('contact_phone'); ?>
</main>
<footer class="app-foot mt-5 pt-5 pb-3">
  <div class="container">
    <div class="row g-4">
      <div class="col-md-4">
        <h5 class="text-white"><?= e(setting('site_name')) ?></h5>
        <p class="opacity-75 mb-0"><?= e(setting('tagline')) ?></p>
      </div>
      <div class="col-6 col-md-2">
        <h6 class="text-white">Quick links</h6>
        <ul class="list-unstyled footer-links mb-0">
          <li><a href="<?= BASE ?>/index.php">News</a></li>
          <li><a href="<?= BASE ?>/events.php">Events</a></li>
          <li><a href="<?= BASE ?>/gallery.php">Gallery</a></li>
          <li><a href="<?= BASE ?>/branches.php">Branches</a></li>
          <li><a href="<?= BASE ?>/map.php">Map</a></li>
        </ul>
      </div>
      <?php if ($em || $ph): ?>
      <div class="col-6 col-md-3">
        <h6 class="text-white">Contact</h6>
        <ul class="list-unstyled footer-links mb-0">
          <?php if ($em): ?><li><i class="bi bi-envelope me-2"></i><a href="mailto:<?= e($em) ?>"><?= e($em) ?></a></li><?php endif; ?>
          <?php if ($ph): ?><li><i class="bi bi-telephone me-2"></i><?= e($ph) ?></li><?php endif; ?>
        </ul>
      </div>
      <?php endif; ?>
      <?php if ($sl): ?>
      <div class="col-md-3">
        <h6 class="text-white">Follow us</h6>
        <div class="d-flex flex-wrap gap-2"><?= $sl ?></div>
      </div>
      <?php endif; ?>
    </div>
    <hr class="border-secondary mt-4">
    <div class="text-center small opacity-75"><?= e(setting('footer_text') ?: '© ' . date('Y') . ' ' . setting('site_name')) ?></div>
  </div>
</footer>
<?php if (setting('whatsapp_number')): ?>
<a class="wa-float" href="<?= e(wa_link()) ?>" target="_blank" rel="noopener" aria-label="Chat with us on WhatsApp"><i class="bi bi-whatsapp"></i></a>
<?php endif; ?>
<button class="to-top" id="toTop" type="button" aria-label="Back to top"><i class="bi bi-arrow-up"></i></button>
<?php page_foot(); }

function admin_header(string $title): void {
    page_head($title);
    $A = BASE . '/admin/';
    $links = [['index.php', 'Dashboard', $A, '']];
    $church = []; $fin = []; $web = []; $setup = [];
    if (can('members')) $church[] = ['members.php', 'Members', $A . 'members.php'];
    if (can('attendance')) $church[] = ['attendance.php', 'Attendance', $A . 'attendance.php'];
    if (can('events')) $church[] = ['events.php', 'Events', $A . 'events.php'];
    if (can('finance')) $fin[] = ['finance.php', 'Income & Expenses', $A . 'finance.php'];
    if (can('reports')) $fin[] = ['reports.php', 'Reports', $A . 'reports.php'];
    if (can('news')) $web[] = ['news.php', 'News', $A . 'news.php'];
    if (can('gallery')) $web[] = ['gallery.php', 'Gallery', $A . 'gallery.php'];
    if (can('settings')) $web[] = ['settings.php', 'Site Settings', $A . 'settings.php'];
    if (can('branches')) $setup[] = ['branches.php', 'Districts & Branches', $A . 'branches.php'];
    if (can('mybranch') && in_array(role(), ['catechist', 'minister'], true)) $setup[] = ['branch.php', role() === 'catechist' ? 'My Branch' : 'District Branches', $A . 'branch.php'];
    if (can('users')) $setup[] = ['users.php', 'Users & Roles', $A . 'users.php'];
    if ($church) $links[] = ['dd', 'Church', $church, ''];
    if ($fin) $links[] = ['dd', 'Finance', $fin, ''];
    if ($web) $links[] = ['dd', 'Website', $web, ''];
    if ($setup) $links[] = ['dd', 'Setup', $setup, ''];
    $links[] = ['_site', 'View site', BASE . '/index.php', 'target="_blank"'];
    $links[] = ['dd', $_SESSION['admin_name'] ?? 'Account', [['account.php', 'Change password', $A . 'account.php'], ['_out', 'Logout', $A . 'logout.php']], ''];
    navbar($links);
    echo '<main class="container py-4">';
    if ($m = flash()) echo '<div class="alert alert-' . e($m[1]) . ' alert-dismissible fade show no-print" role="alert">' . e($m[0]) .
        '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
}

function lightbox_modal(): void { ?>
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
<?php }

function admin_footer(): void { echo '</main>'; page_foot(); }
