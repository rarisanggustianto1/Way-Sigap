@extends('layouts.admin')
@section('title', 'Verifikasi Laporan Masuk')
@section('page_title', 'Verifikasi Laporan Banjir Masuk dari Warga')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>window.__SKIP_SIDEBAR_LAPORAN_FETCH = true;</script>
<style>
  #adminLaporanMap { width: 100%; height: 100%; min-height: 520px; z-index: 1; background: #dbe8f3; }
  .leaflet-paneMaskAdmin-pane,
  .leaflet-paneMaskAdmin-pane path,
  .leaflet-paneZonaAdmin-pane,
  .leaflet-paneZonaAdmin-pane path,
  .leaflet-paneAlertAdmin-pane,
  .leaflet-paneAlertAdmin-pane path,
  .leaflet-paneOutlineAdmin-pane,
  .leaflet-paneOutlineAdmin-pane path {
    pointer-events: none !important;
  }
  @keyframes pulsePending {
    0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.8); }
    50% { transform: scale(1.18); box-shadow: 0 0 0 9px rgba(245, 158, 11, 0); }
  }
  .marker-pending-banjir { animation: pulsePending 1.5s infinite ease-in-out; }
</style>
@endpush
@section('topbar_actions')
<button type="button" onclick="muatLaporanVerifikasi()" class="px-3 py-1.5 rounded-lg bg-[#0b2545] hover:bg-[#081a33] text-amber-300 text-xs font-bold transition">↻ Muat Ulang</button>
@endsection
@section('content')
<div class="max-w-[1500px] mx-auto space-y-4">
  <!-- Ringkasan Status Antrean -->
  <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
    <div class="rounded-2xl bg-amber-50 border border-amber-300 p-4 flex items-center justify-between">
      <div>
        <div id="cntAdmPending" class="text-2xl font-black text-amber-700">0</div>
        <div class="text-xs font-bold text-amber-900">Menunggu Verifikasi</div>
      </div>
      <span class="w-9 h-9 rounded-full bg-amber-500 text-white font-black flex items-center justify-center">!</span>
    </div>
    <div class="rounded-2xl bg-red-50 border border-red-300 p-4 flex items-center justify-between">
      <div>
        <div id="cntAdmMerah" class="text-2xl font-black text-red-700">0</div>
        <div class="text-xs font-bold text-red-900">Terverifikasi (Merah Siaga)</div>
      </div>
      <span class="w-9 h-9 rounded-full bg-red-600 text-white font-black flex items-center justify-center">✓</span>
    </div>
    <div class="rounded-2xl bg-emerald-50 border border-emerald-300 p-4 flex items-center justify-between">
      <div>
        <div id="cntAdmSurut" class="text-2xl font-black text-emerald-700">0</div>
        <div class="text-xs font-bold text-emerald-900">Sudah Surut (Nonaktif)</div>
      </div>
      <span class="w-9 h-9 rounded-full bg-emerald-600 text-white font-black flex items-center justify-center">✓</span>
    </div>
  </div>

  <!-- Split Daftar Antrean + Peta Verifikasi -->
  <div class="grid xl:grid-cols-[460px_1fr] gap-4 items-start">
    <!-- Daftar Laporan Masuk -->
    <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
      <div class="p-3.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
        <b class="text-xs uppercase tracking-wide text-[#0b2545]">Antrean Laporan Warga</b>
        <div class="flex gap-1 text-[10.5px]">
          <button type="button" onclick="setFilterStatus('all')" id="flt-all" class="px-2.5 py-1 rounded-lg bg-[#0b2545] text-white font-bold">Semua</button>
          <button type="button" onclick="setFilterStatus('Menunggu Verifikasi')" id="flt-pending" class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 font-bold">Pending</button>
          <button type="button" onclick="setFilterStatus('Terverifikasi')" id="flt-verif" class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 font-bold">Merah</button>
          <button type="button" onclick="setFilterStatus('Surut')" id="flt-surut" class="px-2.5 py-1 rounded-lg bg-slate-200 text-slate-700 font-bold">Surut</button>
        </div>
      </div>
      <div id="daftarVerifikasi" class="p-3.5 space-y-2.5 max-h-[640px] overflow-y-auto scroll-slim">
        <div class="text-xs text-slate-400 text-center py-8">Memuat laporan masuk dari warga...</div>
      </div>
    </section>

    <!-- Peta Verifikasi Langsung -->
    <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
        <div>
          <b class="text-xs uppercase tracking-wide text-[#0b2545]">Peta Pemantauan &amp; Verifikasi Lokasi</b>
          <p class="text-[10.5px] text-slate-500">Klik <b>Verifikasi (Ubah Merah)</b> agar poligon kecamatan langsung berubah merah siaga secara real-time.</p>
        </div>
        <div class="flex items-center gap-2">
          <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-600 cursor-pointer select-none">
            <input type="checkbox" id="chkAdmZona" checked onchange="toggleZonaAdmin(this.checked)" class="accent-rose-600">
            <span>Zona Rawan</span>
          </label>
          <button type="button" onclick="admMap.setView([-5.425, 105.265], 12)" class="px-2.5 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-[11px] font-bold text-[#0b2545]">Reset Peta</button>
        </div>
      </div>
      <div class="h-[640px] relative">
        <div id="adminLaporanMap"></div>
      </div>
    </section>
  </div>
</div>
@endsection
@push('scripts')
<script>
  const admMap = L.map('adminLaporanMap').setView([-5.425, 105.265], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap | Smart-Way Admin' }).addTo(admMap);
  L.control.scale({ position: 'bottomright', imperial: false }).addTo(admMap);

  const AdmNorthArrow = L.Control.extend({
    options: { position: 'topleft' },
    onAdd: function () {
      const div = L.DomUtil.create('div', 'bg-white/95 border border-slate-300 rounded-xl shadow-sm px-2 py-1.5 flex flex-col items-center justify-center select-none pointer-events-none');
      div.innerHTML = '<span class="text-[9px] font-extrabold text-[#0b2545] leading-none">U</span><svg class="w-4 h-4 my-0.5" viewBox="0 0 24 24" fill="none"><path d="M12 2L16.5 13L12 10.6L7.5 13L12 2Z" fill="#dc2626"/><path d="M12 22L7.5 13L12 15.4L16.5 13L12 22Z" fill="#0b2545"/></svg>';
      return div;
    }
  });
  new AdmNorthArrow().addTo(admMap);

  function mkPane(name, z, nonInteractive = false) {
    admMap.createPane(name);
    admMap.getPane(name).style.zIndex = z;
    if (nonInteractive) admMap.getPane(name).style.pointerEvents = 'none';
  }
  mkPane('paneMaskAdmin', 390, true);
  mkPane('paneBatasAdmin', 402, false);
  mkPane('paneZonaAdmin', 405, true);
  mkPane('paneAlertAdmin', 410, true);
  mkPane('paneOutlineAdmin', 415, true);

  let kecFeatures = [];
  let kecLayerByNorm = {};
  let allLaporanItems = [];
  let filterStatus = 'all';
  let layerZonaAdmin = null;
  let layerMarkers = null;
  let layerAlertPolys = null;
  let markersById = {};
  let sedangProses = false;

  function normKey(s) {
    return String(s || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
  }

  function titikDalamRing(lng, lat, ring) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      const xi = ring[i][0], yi = ring[i][1], xj = ring[j][0], yj = ring[j][1];
      const intersect = ((yi > lat) !== (yj > lat)) && (lng < (xj - xi) * (lat - yi) / ((yj - yi) || 1e-12) + xi);
      if (intersect) inside = !inside;
    }
    return inside;
  }

  function cariKecDariKoord(lng, lat) {
    for (const f of kecFeatures) {
      const g = f.geometry, nm = f.properties?.nama_kecamatan;
      if (!g || !nm) continue;
      if (g.type === 'Polygon' && titikDalamRing(lng, lat, g.coordinates[0])) return nm;
      if (g.type === 'MultiPolygon') {
        for (const p of g.coordinates) if (titikDalamRing(lng, lat, p[0])) return nm;
      }
    }
    return null;
  }

  function infoZonaAdm(p) {
    const s = String(p?.kelas_rawan || '').toLowerCase();
    if (s.includes('tinggi') || s.includes('bahaya') || s.includes('merah') || s.includes('0-250')) return { fillColor: '#ef4444', color: '#b91c1c', order: 3 };
    if (s.includes('sedang') || s.includes('kuning') || s.includes('250-500')) return { fillColor: '#facc15', color: '#ca8a04', order: 2 };
    return { fillColor: '#22c55e', color: '#15803d', order: 1 };
  }

  function toggleZonaAdmin(show) {
    if (!layerZonaAdmin) return;
    show ? layerZonaAdmin.addTo(admMap) : admMap.removeLayer(layerZonaAdmin);
  }

  function setFilterStatus(st) {
    filterStatus = st;
    const mapId = { 'all': 'flt-all', 'Menunggu Verifikasi': 'flt-pending', 'Terverifikasi': 'flt-verif', 'Surut': 'flt-surut' };
    Object.entries(mapId).forEach(([k, id]) => {
      const b = document.getElementById(id);
      if (b) b.className = 'px-2.5 py-1 rounded-lg font-bold ' + (k === st ? 'bg-[#0b2545] text-white' : 'bg-slate-200 text-slate-700');
    });
    renderDaftarVerifikasi();
  }

  function syncCountersDariMemori() {
    let pending = 0, merah = 0, surut = 0;
    allLaporanItems.forEach(it => {
      if (it.status_verifikasi === 'Menunggu Verifikasi') pending++;
      else if (it.status_verifikasi === 'Terverifikasi') merah++;
      else if (it.status_verifikasi === 'Surut') surut++;
    });
    document.getElementById('cntAdmPending').textContent = pending;
    document.getElementById('cntAdmMerah').textContent = merah;
    document.getElementById('cntAdmSurut').textContent = surut;
    const sideBadge = document.getElementById('sidebarPendingBadge');
    if (sideBadge) {
      sideBadge.textContent = pending;
      sideBadge.classList.toggle('hidden', pending <= 0);
    }
  }

  async function initBatasKec() {
    try {
      const kec = await fetchJsonSafe('/api/layers/kecamatan');
      kecFeatures = kec.features || [];
      kecLayerByNorm = {};

      L.geoJSON(kec, {
        pane: 'paneBatasAdmin',
        style: { color: '#475569', weight: 1.2, fillColor: '#e2e8f0', fillOpacity: 0.14 },
        onEachFeature: (f, l) => {
          const nm = f.properties?.nama_kecamatan;
          if (nm) {
            kecLayerByNorm[normKey(nm)] = l;
            l.bindTooltip(`Kec. ${escHtml(nm)}`, { sticky: true });
          }
        }
      }).addTo(admMap);

      L.geoJSON(kec, {
        pane: 'paneOutlineAdmin',
        interactive: false,
        style: { color: '#0f172a', weight: 1.8, opacity: 0.85, fillOpacity: 0 }
      }).addTo(admMap);

      const worldRing = [[-180, -90], [180, -90], [180, 90], [-180, 90], [-180, -90]];
      const holes = [];
      kecFeatures.forEach(f => {
        const g = f.geometry;
        if (!g) return;
        if (g.type === 'Polygon') holes.push(g.coordinates[0]);
        else if (g.type === 'MultiPolygon') g.coordinates.forEach(p => holes.push(p[0]));
      });
      if (holes.length) {
        L.geoJSON({ type: 'Feature', geometry: { type: 'Polygon', coordinates: [worldRing, ...holes] } }, {
          pane: 'paneMaskAdmin',
          interactive: false,
          style: { color: 'transparent', fillColor: '#0f172a', fillOpacity: 0.24 }
        }).addTo(admMap);
      }
    } catch (e) { console.warn('Gagal muat batas kecamatan:', e); }
  }

  async function initZonaAdmin() {
    try {
      const zona = await fetchJsonSafe('/api/layers/zona');
      const sorted = {
        type: 'FeatureCollection',
        features: [...(zona.features || [])].sort((a, b) => infoZonaAdm(a.properties).order - infoZonaAdm(b.properties).order)
      };
      layerZonaAdmin = L.geoJSON(sorted, {
        pane: 'paneZonaAdmin',
        interactive: false,
        style: f => {
          const iz = infoZonaAdm(f.properties);
          return { color: iz.color, weight: 0.6, fillColor: iz.fillColor, fillOpacity: 0.30 };
        }
      });
      if (document.getElementById('chkAdmZona')?.checked !== false) {
        layerZonaAdmin.addTo(admMap);
      }
    } catch (e) {}
  }

  function renderDaftarVerifikasi() {
    const box = document.getElementById('daftarVerifikasi');
    const list = filterStatus === 'all' ? allLaporanItems : allLaporanItems.filter(it => it.status_verifikasi === filterStatus);
    if (!list.length) {
      box.innerHTML = '<div class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-400">Tidak ada laporan pada filter ini.</div>';
      return;
    }

    box.innerHTML = list.map(it => {
      const isPending = it.status_verifikasi === 'Menunggu Verifikasi';
      const isSurut = it.status_verifikasi === 'Surut';
      const cardCls = isPending ? 'bg-amber-50/85 border-amber-300' : (isSurut ? 'bg-emerald-50/70 border-emerald-300' : 'bg-red-50/85 border-red-300');
      const pillCls = isPending ? 'bg-amber-500 text-white' : (isSurut ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white');
      const pillTxt = isPending ? 'PENDING' : (isSurut ? 'SURUT' : 'MERAH AKTIF');

      const btns = isPending
        ? `<button type="button" onclick="prosesVerifikasi(${it.id}, 'verifikasi', this)" class="flex-1 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 disabled:opacity-60 text-white text-[11px] font-bold transition">✓ Verifikasi (Ubah Merah)</button>
           <button type="button" onclick="prosesVerifikasi(${it.id}, 'tolak', this)" class="px-3 py-1.5 rounded-lg bg-slate-600 hover:bg-slate-700 disabled:opacity-60 text-white text-[11px] font-bold transition">Tolak</button>`
        : (isSurut
          ? `<button type="button" onclick="prosesVerifikasi(${it.id}, 'verifikasi', this)" class="flex-1 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 disabled:opacity-60 text-white text-[11px] font-bold transition">Aktifkan Merah Lagi</button>
             <button type="button" onclick="prosesVerifikasi(${it.id}, 'hapus', this)" class="px-3 py-1.5 rounded-lg bg-slate-600 hover:bg-slate-700 disabled:opacity-60 text-white text-[11px] font-bold transition">Hapus</button>`
          : `<button type="button" onclick="prosesVerifikasi(${it.id}, 'surut', this)" class="flex-1 py-1.5 rounded-lg bg-emerald-700 hover:bg-emerald-800 disabled:opacity-60 text-white text-[11px] font-bold transition">Tandai Surut (Nonaktifkan Merah)</button>
             <button type="button" onclick="prosesVerifikasi(${it.id}, 'hapus', this)" class="px-3 py-1.5 rounded-lg bg-slate-600 hover:bg-slate-700 disabled:opacity-60 text-white text-[11px] font-bold transition">Hapus</button>`);

      return `
        <div class="rounded-xl border p-3 space-y-2 ${cardCls}">
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <div class="font-extrabold text-xs text-[#0b2545] truncate">${escHtml(it.nama_lokasi)}</div>
              <div class="text-[10.5px] text-slate-600 mt-0.5">Kec. <b>${escHtml(it.kecamatan)}</b> • Air <b>${it.tinggi_air_cm} cm</b> • Tiket <b class="font-mono">${escHtml(it.kode_tiket || '-')}</b></div>
            </div>
            <span class="px-2 py-0.5 rounded-full text-[9px] font-extrabold shrink-0 ${pillCls}">${pillTxt}</span>
          </div>
          <div class="text-[11px] text-slate-700">${escHtml(it.keterangan)}</div>
          <input id="cat-${it.id}" type="text" value="${escHtml(it.catatan_tindak_lanjut || '')}" placeholder="Tambahkan catatan tindak lanjut BPBD (opsional)..." class="w-full px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-[11px] outline-none focus:border-[#0b2545]">
          <div class="flex items-center gap-1.5">
            <button type="button" onclick="fokusLaporan(${it.id}, ${it.lat}, ${it.lng})" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-[#0b2545] text-[11px] font-bold">Lihat Peta</button>
            ${btns}
          </div>
        </div>
      `;
    }).join('');
  }

  function renderPetaVerifikasi(fokusKecNorm = null) {
    if (layerMarkers) { admMap.removeLayer(layerMarkers); layerMarkers = null; }
    if (layerAlertPolys) { admMap.removeLayer(layerAlertPolys); layerAlertPolys = null; }
    markersById = {};

    const alertSet = new Set();
    const markers = [];

    allLaporanItems.forEach(it => {
      if (it.status_verifikasi === 'Surut') return;
      const isPending = it.status_verifikasi === 'Menunggu Verifikasi';
      if (!isPending) {
        let kNama = it.kecamatan;
        if (!kNama || kNama === '-' || normKey(kNama) === 'BANDARLAMPUNG') {
          kNama = cariKecDariKoord(it.lng, it.lat) || kNama;
        }
        if (kNama) alertSet.add(normKey(kNama));
      }

      const html = isPending
        ? '<div class="marker-pending-banjir" style="background:#f59e0b;color:#fff;width:22px;height:22px;border-radius:50%;border:2.5px solid #78350f;font-weight:900;font-size:12px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,0.45);">!</div>'
        : '<div style="background:#dc2626;color:#fff;width:20px;height:20px;border-radius:50%;border:2.5px solid #fff;font-weight:900;font-size:11px;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 3px rgba(220,38,38,0.45);">!</div>';
      const sz = isPending ? 22 : 20;
      const m = L.marker([it.lat, it.lng], {
        icon: L.divIcon({ html, className: '', iconSize: [sz, sz], iconAnchor: [sz / 2, sz / 2] }),
        zIndexOffset: isPending ? 750 : 700
      });

      const quickAct = isPending
        ? `<div class="flex gap-1.5 mt-2"><button type="button" onclick="prosesVerifikasi(${it.id}, 'verifikasi', this)" class="flex-1 py-1 bg-emerald-600 text-white rounded text-[11px] font-bold">✓ Verifikasi Merah</button><button type="button" onclick="prosesVerifikasi(${it.id}, 'tolak', this)" class="px-2 py-1 bg-slate-600 text-white rounded text-[11px] font-bold">Tolak</button></div>`
        : `<div class="flex gap-1.5 mt-2"><button type="button" onclick="prosesVerifikasi(${it.id}, 'surut', this)" class="flex-1 py-1 bg-emerald-700 text-white rounded text-[11px] font-bold">Tandai Surut</button><button type="button" onclick="prosesVerifikasi(${it.id}, 'hapus', this)" class="px-2 py-1 bg-rose-600 text-white rounded text-[11px] font-bold">Hapus</button></div>`;

      m.bindPopup(`<div class="text-xs min-w-[205px] space-y-0.5"><b class="text-sm text-[#0b2545]">${escHtml(it.nama_lokasi)}</b><div>Kec. <b>${escHtml(it.kecamatan)}</b> • Air <b>${it.tinggi_air_cm} cm</b></div><div>Tiket: <b class="font-mono">${escHtml(it.kode_tiket || '-')}</b></div><div class="text-slate-600">${escHtml(it.keterangan)}</div>${quickAct}</div>`);
      markersById[it.id] = m;
      markers.push(m);
    });

    layerMarkers = L.featureGroup(markers).addTo(admMap);

    if (kecFeatures.length && alertSet.size) {
      const matched = kecFeatures.filter(f => alertSet.has(normKey(f.properties?.nama_kecamatan)));
      if (matched.length) {
        layerAlertPolys = L.geoJSON({ type: 'FeatureCollection', features: matched }, {
          pane: 'paneAlertAdmin',
          interactive: false,
          style: { color: '#991b1b', weight: 3.2, opacity: 0.98, fillColor: '#ef4444', fillOpacity: 0.56 }
        }).addTo(admMap);
      }
    }

    if (fokusKecNorm && kecLayerByNorm[fokusKecNorm]) {
      admMap.fitBounds(kecLayerByNorm[fokusKecNorm].getBounds(), { padding: [50, 50], maxZoom: 13 });
    }
  }

  function fokusLaporan(id, lat, lng) {
    admMap.invalidateSize();
    admMap.setView([lat, lng], 15);
    if (markersById[id]) markersById[id].openPopup();
  }

  async function muatLaporanVerifikasi() {
    try {
      const r = await apiFetch('/api/admin/laporan-banjir');
      const d = await r.json();
      allLaporanItems = d.items || [];
      syncCountersDariMemori();
      renderDaftarVerifikasi();
      renderPetaVerifikasi();
    } catch (e) {
      tampilToast('Gagal memuat daftar laporan warga.', 'error');
    }
  }

  async function prosesVerifikasi(id, aksi, btnEl = null) {
    if (sedangProses) return;
    sedangProses = true;
    admMap.closePopup();

    const prevText = btnEl ? btnEl.textContent : '';
    if (btnEl) {
      btnEl.disabled = true;
      btnEl.textContent = 'Memproses...';
    }

    try {
      const cat = document.getElementById('cat-' + id)?.value || '';
      const r = await apiFetch(`/api/admin/laporan-banjir/${id}/verifikasi`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ aksi, catatan_tindak_lanjut: cat })
      });
      const d = await r.json();
      if (!r.ok) {
        tampilToast(d.message || 'Gagal memperbarui status laporan.', 'error');
        if (btnEl) { btnEl.disabled = false; btnEl.textContent = prevText; }
        return;
      }

      // Perbarui state lokal & gambar ulang poligon merah SECARA INSTAN (tanpa delay round-trip tambahan!)
      let fokusKec = null;
      if (aksi === 'tolak' || aksi === 'hapus') {
        allLaporanItems = allLaporanItems.filter(it => +it.id !== +id);
      } else {
        const target = allLaporanItems.find(it => +it.id === +id);
        if (target) {
          target.status_verifikasi = aksi === 'surut' ? 'Surut' : 'Terverifikasi';
          if (cat) target.catatan_tindak_lanjut = cat;
          if (aksi === 'verifikasi') {
            let kn = target.kecamatan;
            if (!kn || kn === '-' || normKey(kn) === 'BANDARLAMPUNG') kn = cariKecDariKoord(target.lng, target.lat) || kn;
            fokusKec = normKey(kn);
          }
        }
      }

      syncCountersDariMemori();
      renderDaftarVerifikasi();
      renderPetaVerifikasi(fokusKec);
      tampilToast(d.message || 'Status laporan diperbarui.', aksi === 'verifikasi' ? 'success' : 'info');
    } catch (e) {
      tampilToast('Gagal memproses aksi verifikasi.', 'error');
      if (btnEl) { btnEl.disabled = false; btnEl.textContent = prevText; }
    } finally {
      sedangProses = false;
    }
  }

  (async () => {
    await Promise.all([initBatasKec(), initZonaAdmin()]);
    await muatLaporanVerifikasi();
    setTimeout(() => admMap.invalidateSize(), 120);
  })();
</script>
@endpush
