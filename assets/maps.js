(function () {
  if (!window.L) return;
  var cfg = window.MAP_CFG || { lat: 7.9465, lng: -1.0232, zoom: 7 };
  function base(el, c, z) {
    var map = L.map(el).setView(c, z);
    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', { maxZoom: 19, attribution: '&copy; OpenStreetMap contributors' }).addTo(map);
    return map;
  }
  function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]; }); }

  // ---- Admin: click-to-pick location
  document.querySelectorAll('.map-picker').forEach(function (el) {
    var form = el.closest('form'), la = form.querySelector('[name=latitude]'), lo = form.querySelector('[name=longitude]');
    var has = la.value !== '' && lo.value !== '';
    var map = base(el, has ? [+la.value, +lo.value] : [+cfg.lat, +cfg.lng], has ? 15 : +cfg.zoom), mk = null;
    function setVals(lat, lng) { la.value = lat.toFixed(7); lo.value = lng.toFixed(7); }
    function put(lat, lng, zoom) {
      if (!mk) { mk = L.marker([lat, lng], { draggable: true }).addTo(map); mk.on('dragend', function () { var p = mk.getLatLng(); setVals(p.lat, p.lng); }); }
      else mk.setLatLng([lat, lng]);
      if (zoom) map.setView([lat, lng], zoom);
    }
    if (has) put(+la.value, +lo.value);
    map.on('click', function (e) { put(e.latlng.lat, e.latlng.lng); setVals(e.latlng.lat, e.latlng.lng); });
    [la, lo].forEach(function (i) {
      i.addEventListener('change', function () { if (la.value !== '' && lo.value !== '' && !isNaN(+la.value) && !isNaN(+lo.value)) put(+la.value, +lo.value, 15); });
    });
    var g = form.querySelector('[data-geo]');
    if (g) g.addEventListener('click', function () {
      if (!navigator.geolocation) { alert('Location is not supported by this browser.'); return; }
      navigator.geolocation.getCurrentPosition(
        function (p) { put(p.coords.latitude, p.coords.longitude, 16); setVals(p.coords.latitude, p.coords.longitude); },
        function () { alert('Could not get your location. Allow location access, or click on the map instead.'); });
    });
    setTimeout(function () { map.invalidateSize(); }, 300);
  });

  // ---- Public: districts & branches map
  var D = window.MAP_DATA, mapEl = document.getElementById('map');
  if (D && mapEl) {
    var map = base(mapEl, [+cfg.lat, +cfg.lng], +cfg.zoom), groups = {}, bounds = [], bm = {}, legend = document.getElementById('mapLegend');
    function pin(color, icon, size) {
      return L.divIcon({ className: 'map-pin-wrap', iconSize: [size, size], iconAnchor: [size / 2, size / 2], popupAnchor: [0, -size / 2],
        html: '<span class="map-pin" style="background:' + color + ';width:' + size + 'px;height:' + size + 'px"><i class="bi ' + icon + '"></i></span>' });
    }
    D.districts.forEach(function (d) {
      groups[d.id] = L.layerGroup().addTo(map);
      if (d.lat != null && d.lng != null) {
        L.marker([d.lat, d.lng], { icon: pin(d.color, 'bi-star-fill', 38), zIndexOffset: 500 }).addTo(groups[d.id])
          .bindPopup('<strong>' + esc(d.name) + ' District</strong>' + (d.overseer ? '<br>Overseer: ' + esc(d.overseer) : '') + '<br><small>District headquarters</small>');
        bounds.push([d.lat, d.lng]);
      }
    });
    D.branches.forEach(function (b) {
      if (b.lat == null || b.lng == null || !groups[b.district_id]) return;
      var dist = D.districts.filter(function (d) { return d.id === b.district_id; })[0];
      var html = '<strong>' + esc(b.name) + '</strong><br><small>' + esc(dist.name) + ' District</small>' +
        (b.pastor ? '<br>Pastor: ' + esc(b.pastor) : '') + (b.address ? '<br>' + esc(b.address) : '') +
        (b.phone ? '<br><a href="tel:' + esc(b.phone) + '">' + esc(b.phone) + '</a>' : '') + (b.times ? '<br>🕒 ' + esc(b.times) : '') +
        '<br><a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=' + b.lat + ',' + b.lng + '">Get directions</a>';
      bm[b.id] = L.marker([b.lat, b.lng], { icon: pin(dist.color, 'bi-geo-alt-fill', 30) }).addTo(groups[b.district_id]).bindPopup(html);
      bounds.push([b.lat, b.lng]);
    });
    if (bounds.length) map.fitBounds(bounds, { padding: [40, 40], maxZoom: 14 });

    if (legend) {
      D.districts.forEach(function (d) {
        var list = D.branches.filter(function (b) { return b.district_id === d.id; }), div = document.createElement('div');
        div.innerHTML = '<label class="fw-semibold"><input type="checkbox" class="form-check-input me-1" checked> <span class="dot" style="background:' + d.color + '"></span>' + esc(d.name) + ' (' + list.length + ')</label><ul>' +
          list.map(function (b) { return '<li>' + (b.lat != null ? '<a href="#" data-b="' + b.id + '">' + esc(b.name) + '</a>' : '<span class="text-muted">' + esc(b.name) + ' <small>(no location yet)</small></span>') + '</li>'; }).join('') + '</ul>';
        div.querySelector('input').addEventListener('change', function () { if (this.checked) map.addLayer(groups[d.id]); else map.removeLayer(groups[d.id]); });
        legend.appendChild(div);
      });
      legend.addEventListener('click', function (e) {
        var a = e.target.closest('a[data-b]'); if (!a) return; e.preventDefault();
        var m = bm[a.dataset.b]; if (m) { map.setView(m.getLatLng(), 15); m.openPopup(); mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
      });
    }
    var want = new URLSearchParams(location.search).get('b');
    if (want && bm[want]) { map.setView(bm[want].getLatLng(), 15); bm[want].openPopup(); }
  }
})();
