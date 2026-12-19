<?php
// ---- Roles: admin = everything, secretary = members/attendance/events/website, treasurer = finance/reports
function can(string $m): bool {
    $r = $_SESSION['admin_role'] ?? 'admin';
    $map = [
        'admin' => ['*'],
        'secretary' => ['dashboard', 'members', 'attendance', 'events', 'news', 'gallery', 'branches'],
        'treasurer' => ['dashboard', 'finance', 'reports'],
        'minister' => ['dashboard', 'members', 'attendance', 'events', 'finance', 'reports', 'mybranch'],
        'catechist' => ['dashboard', 'members', 'attendance', 'events', 'finance', 'reports', 'mybranch'],
    ];
    $p = $map[$r] ?? [];
    return in_array('*', $p, true) || in_array($m, $p, true);
}
function require_can(string $m): void {
    require_admin();
    if (!can($m)) { flash('You do not have permission to open that page.', 'danger'); redirect(BASE . '/admin/'); }
}

// ---- Helpers
function money($n): string { return setting('currency', 'GH₵') . ' ' . number_format((float)$n, 2); }
function vdate(?string $s): ?string {
    if ($s && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int)$m[2], (int)$m[3], (int)$m[1])) return $s;
    return null;
}
function income_cats(): array { return ['Tithe', 'Offering', 'Thanksgiving', 'Donation', 'Building Fund', 'Welfare', 'Other']; }
function expense_cats(): array { return ['Utilities', 'Salaries & Allowances', 'Rent', 'Maintenance', 'Outreach', 'Transport', 'Equipment', 'Welfare', 'Other']; }
function pay_methods(): array { return ['Cash', 'Mobile Money', 'Bank', 'Cheque']; }
function service_types(): array { return ['Sunday Service', 'Midweek Service', 'Prayer Meeting', 'Youth Service', 'Children Service', 'Special Service', 'Other']; }

function branch_select(string $name, $sel = null, ?string $first = null, bool $required = false): string {
    global $pdo;
    $o = '<select class="form-select" name="' . $name . '"' . ($required ? ' required' : '') . '>';
    if ($first !== null && !own_branch()) $o .= '<option value="0">' . e($first) . '</option>';
    $cur = null;
    foreach ($pdo->query('SELECT b.id, b.name, d.name AS d FROM branches b JOIN districts d ON d.id = b.district_id WHERE ' . scope_where('b.id') . ' ORDER BY d.name, b.name') as $r) {
        if ($cur !== $r['d']) { if ($cur !== null) $o .= '</optgroup>'; $o .= '<optgroup label="' . e($r['d']) . '">'; $cur = $r['d']; }
        $o .= '<option value="' . $r['id'] . '"' . ((int)$sel === (int)$r['id'] ? ' selected' : '') . '>' . e($r['name']) . '</option>';
    }
    if ($cur !== null) $o .= '</optgroup>';
    return $o . '</select>';
}
function fld(string $label, string $name, $val = '', string $type = 'text', string $col = 'col-md-4', string $extra = ''): string {
    return '<div class="' . $col . '"><label class="form-label">' . e($label) . '</label><input class="form-control" type="' . $type . '" name="' . $name . '" value="' . e($val) . '" ' . $extra . '></div>';
}
function sel(string $label, string $name, array $opts, $val = '', string $col = 'col-md-4', bool $assoc = false): string {
    $h = '<div class="' . $col . '"><label class="form-label">' . e($label) . '</label><select class="form-select" name="' . $name . '">';
    foreach ($opts as $k => $v) { $o = $assoc ? $k : $v; $h .= '<option value="' . e($o) . '"' . ((string)$o === (string)$val ? ' selected' : '') . '>' . e($v) . '</option>'; }
    return $h . '</select></div>';
}
function aqs(array $o): string { return '?' . http_build_query(array_merge($_GET, $o)); }
function pager(int $page, int $pages): string {
    if ($pages <= 1) return '';
    return '<nav class="no-print"><ul class="pagination justify-content-center mt-3">'
        . '<li class="page-item ' . ($page <= 1 ? 'disabled' : '') . '"><a class="page-link" href="' . e(aqs(['page' => max(1, $page - 1)])) . '">&laquo; Prev</a></li>'
        . '<li class="page-item disabled"><span class="page-link">Page ' . $page . ' of ' . $pages . '</span></li>'
        . '<li class="page-item ' . ($page >= $pages ? 'disabled' : '') . '"><a class="page-link" href="' . e(aqs(['page' => min($pages, $page + 1)])) . '">Next &raquo;</a></li></ul></nav>';
}
function csv_out(string $name, array $head, array $rows): void {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $name . '"');
    echo "\xEF\xBB\xBF";
    $o = fopen('php://output', 'w');
    fputcsv($o, $head, ',', '"', '\\');
    foreach ($rows as $r) fputcsv($o, $r, ',', '"', '\\');
    fclose($o); exit;
}
function date_badge(string $d): string {
    $t = strtotime($d);
    return '<div class="date-badge"><div class="fs-4 fw-bold lh-1">' . date('d', $t) . '</div><div class="small text-uppercase">' . date('M', $t) . '</div></div>';
}

// ---- Data scope: catechist = own branch (read/write), district minister = all branches of own district (read-only)
function role(): string { return $_SESSION['admin_role'] ?? 'admin'; }
function role_label(string $r): string {
    return ['admin' => 'Administrator', 'secretary' => 'Secretary', 'treasurer' => 'Treasurer', 'minister' => 'District Minister', 'catechist' => 'Catechist'][$r] ?? ucfirst($r);
}
function scope_ids(): ?array {   // null = unrestricted
    static $ids = false;
    if ($ids !== false) return $ids;
    global $pdo;
    $r = role();
    if ($r === 'catechist') { $b = (int)($_SESSION['admin_branch'] ?? 0); return $ids = ($b ? [$b] : []); }
    if ($r === 'minister') {
        $d = (int)($_SESSION['admin_district'] ?? 0);
        if (!$d) return $ids = [];
        $s = $pdo->prepare('SELECT id FROM branches WHERE district_id = ?'); $s->execute([$d]);
        return $ids = array_map('intval', $s->fetchAll(PDO::FETCH_COLUMN));
    }
    return $ids = null;
}
function scope_where(string $col): string {
    $ids = scope_ids();
    if ($ids === null) return '1=1';
    return $ids ? "$col IN (" . implode(',', $ids) . ')' : '1=0';
}
function in_scope($branchId): bool {
    $ids = scope_ids();
    if ($ids === null) return true;
    return $branchId !== null && in_array((int)$branchId, $ids, true);
}
function own_branch(): ?int { return role() === 'catechist' ? ((int)($_SESSION['admin_branch'] ?? 0) ?: null) : null; }
function readonly_user(): bool { return role() === 'minister'; }
function require_write(): void {
    if (readonly_user()) { flash('Your role is view-only.', 'danger'); redirect(BASE . '/admin/'); }
}
function coord($v, float $min, float $max): ?string {
    $v = trim((string)$v);
    if ($v === '' || !is_numeric($v)) return null;
    $f = (float)$v;
    return ($f < $min || $f > $max) ? null : number_format($f, 7, '.', '');
}
function map_fields($lat, $lng): string {
    return '<div class="col-md-3"><label class="form-label">Latitude</label><input class="form-control" type="number" step="any" min="-90" max="90" name="latitude" value="' . e($lat) . '"></div>'
        . '<div class="col-md-3"><label class="form-label">Longitude</label><input class="form-control" type="number" step="any" min="-180" max="180" name="longitude" value="' . e($lng) . '"></div>'
        . '<div class="col-md-6 d-flex align-items-end"><button type="button" class="btn btn-outline-secondary" data-geo><i class="bi bi-crosshair"></i> Use my current location</button></div>'
        . '<div class="col-12"><div class="map-picker" style="height:280px"></div><div class="form-text">Click on the map or drag the marker to set the exact location (needs internet for the map tiles).</div></div>';
}
