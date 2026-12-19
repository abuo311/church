<?php
declare(strict_types=1);
session_start();
$config = require __DIR__ . '/../config.php';
// Auto-detect the site's folder so links/CSS work wherever it is installed (falls back to config.php)
$_root = str_replace('\\', '/', (string)realpath(__DIR__ . '/..'));
$_doc  = str_replace('\\', '/', (string)realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
define('BASE', ($_doc !== '' && strpos($_root, $_doc) === 0) ? substr($_root, strlen($_doc)) : rtrim($config['base_path'], '/'));
try {
    $pdo = new PDO(
        "mysql:host={$config['db_host']};dbname={$config['db_name']};charset=utf8mb4",
        $config['db_user'], $config['db_pass'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]
    );
} catch (PDOException $ex) {
    die('Database connection failed. Please check config.php');
}

// Create the gallery table automatically (safe to run on existing installs)
if (empty($_SESSION['schema_v2'])) {
    try {
        $pdo->exec("CREATE TABLE IF NOT EXISTS gallery (id INT AUTO_INCREMENT PRIMARY KEY, category ENUM('service','event','programme') NOT NULL DEFAULT 'service', caption VARCHAR(255) NOT NULL DEFAULT '', filename VARCHAR(120) NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, INDEX (category, id)) ENGINE=InnoDB");
        $_SESSION['schema_v2'] = 1;
    } catch (Throwable $t) {}
}

// Add image columns to news on existing installs
if (empty($_SESSION['schema_v3'])) {
    try {
        if (!$pdo->query("SHOW COLUMNS FROM news LIKE 'image'")->fetch())
            $pdo->exec("ALTER TABLE news ADD COLUMN image VARCHAR(120) NULL AFTER body, ADD COLUMN image_caption VARCHAR(255) NULL AFTER image");
        $_SESSION['schema_v3'] = 1;
    } catch (Throwable $t) {}
}

function gallery_cats(): array { return ['service' => 'Church Service', 'event' => 'Event', 'programme' => 'Programme']; }

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function settings(): array {
    static $s = null;
    global $pdo;
    if ($s === null) {
        $s = [
            'site_name' => 'My Church', 'tagline' => 'Welcome to our family',
            'welcome_text' => 'We are glad you are here. Catch up on our latest daily and weekly news below.',
            'primary_color' => '#1e3a8a', 'accent_color' => '#d97706',
            'footer_text' => '', 'contact_email' => '', 'contact_phone' => '',
            'news_per_page' => '6', 'logo' => '', 'show_slider' => '1', 'currency' => 'GH₵',
            'whatsapp_number' => '', 'whatsapp_message' => 'Hello, I would like to know more about your church.',
            'facebook_url' => '', 'youtube_url' => '', 'instagram_url' => '', 'tiktok_url' => '', 'x_url' => '',
            'map_lat' => '7.9465', 'map_lng' => '-1.0232', 'map_zoom' => '7',
        ];
        try { foreach ($pdo->query('SELECT skey, svalue FROM settings') as $r) $s[$r['skey']] = $r['svalue']; }
        catch (Throwable $t) {}
    }
    return $s;
}
function setting(string $k, string $d = ''): string { return settings()[$k] ?? $d; }
function save_setting(string $k, string $v): void {
    global $pdo;
    $pdo->prepare('INSERT INTO settings (skey, svalue) VALUES (?, ?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)')->execute([$k, $v]);
}

function csrf_token(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">'; }
function csrf_check(): void {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) { http_response_code(400); die('Invalid request token.'); }
}

function is_admin(): bool { return !empty($_SESSION['admin_id']); }
function require_admin(): void {
    if (!is_admin()) { header('Location: ' . BASE . '/admin/login.php'); exit; }
    static $synced = false;   // re-read role/scope from the database so changes and removals apply at once
    if ($synced) return;
    $synced = true;
    global $pdo;
    try {
        $s = $pdo->prepare('SELECT username, full_name, role, district_id, branch_id FROM users WHERE id = ?');
        $s->execute([$_SESSION['admin_id']]);
        $u = $s->fetch();
        if (!$u) { unset($_SESSION['admin_id']); header('Location: ' . BASE . '/admin/login.php'); exit; }
        $_SESSION['admin_role'] = $u['role']; $_SESSION['admin_district'] = $u['district_id']; $_SESSION['admin_branch'] = $u['branch_id'];
        $_SESSION['admin_name'] = $u['full_name'] ?: $u['username'];
    } catch (Throwable $t) {}
}
function flash(?string $msg = null, string $type = 'success'): ?array {
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $m = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $m;
}
function redirect(string $url): void { header('Location: ' . $url); exit; }
function valid_color(string $c): bool { return (bool)preg_match('/^#[0-9a-fA-F]{6}$/', $c); }

require_once __DIR__ . '/schema.php';
require_once __DIR__ . '/mgmt.php';
require_once __DIR__ . '/images.php';
require_once __DIR__ . '/layout.php';
