<?php
require __DIR__ . '/includes/bootstrap.php';
$palette = ['#d9480f', '#1c7ed6', '#2f9e44', '#ae3ec9', '#e8590c', '#0c8599', '#c2255c', '#5c940d', '#364fc7', '#862e9c'];
$f = fn($v) => $v === null ? null : (float)$v;
$districts = []; $branches = []; $withCoords = 0;
foreach ($pdo->query('SELECT * FROM districts ORDER BY name')->fetchAll() as $i => $d) {
    $districts[] = ['id' => (int)$d['id'], 'name' => $d['name'], 'overseer' => $d['overseer'], 'lat' => $f($d['latitude']), 'lng' => $f($d['longitude']), 'color' => $palette[$i % count($palette)]];
    if ($d['latitude'] !== null) $withCoords++;
}
foreach ($pdo->query('SELECT * FROM branches ORDER BY name')->fetchAll() as $b) {
    $branches[] = ['id' => (int)$b['id'], 'district_id' => (int)$b['district_id'], 'name' => $b['name'], 'pastor' => $b['pastor'], 'phone' => $b['phone'], 'address' => $b['address'], 'times' => $b['service_times'], 'lat' => $f($b['latitude']), 'lng' => $f($b['longitude'])];
    if ($b['latitude'] !== null) $withCoords++;
}
$use_map = true;
public_header('Map'); ?>
<h1 class="h2 mb-3"><i class="bi bi-map"></i> Where to find us</h1>
<?php if (!$withCoords): ?><div class="alert alert-light border">Locations have not been added to the map yet. Please check back soon.</div><?php endif; ?>
<div class="row g-3">
  <div class="col-lg-8"><div id="map"></div>
    <div class="small text-muted mt-2"><i class="bi bi-star-fill"></i> District headquarters &nbsp; <i class="bi bi-geo-alt-fill"></i> Branch / local church</div></div>
  <div class="col-lg-4"><div class="card h-100"><div class="card-body map-legend"><h2 class="h6 text-muted text-uppercase">Districts &amp; branches</h2><div id="mapLegend"></div></div></div></div>
</div>
<script>
window.MAP_CFG = <?= json_encode(['lat' => (float)setting('map_lat', '7.9465'), 'lng' => (float)setting('map_lng', '-1.0232'), 'zoom' => (int)setting('map_zoom', '7')]) ?>;
window.MAP_DATA = <?= json_encode(['districts' => $districts, 'branches' => $branches], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
</script>
<?php public_footer();
