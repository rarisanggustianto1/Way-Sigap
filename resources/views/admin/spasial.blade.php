@extends('layouts.admin')
@section('title', 'Spasial & Curah Hujan')
@section('page_title', 'Manajemen CRUD Titik Banjir & Periode Curah Hujan')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>#spasialAdminMap { width: 100%; height: 310px; z-index: 1; }</style>
@endpush
@section('topbar_actions')
<a href="/api/export/banjir" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-[#0b2545]">Ekspor GeoJSON Banjir</a>
@endsection
@section('content')
<div class="max-w-[1500px] mx-auto space-y-5">
  <!-- SECTION 1: CRUD TITIK BANJIR -->
  <div class="grid lg:grid-cols-[1.05fr_.95fr] gap-4">
    <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-200 bg-slate-50">
        <h2 class="font-extrabold text-sm text-[#0b2545]">Tambah Titik Banjir Resmi (Admin)</h2>
        <p class="text-[10.5px] text-slate-500">Klik lokasi di peta atau ketik koordinat untuk menambahkan titik banjir langsung berstatus Terverifikasi.</p>
      </div>
      <form onsubmit="simpanTitikBanjir(event)" class="p-4 grid sm:grid-cols-2 gap-3 text-xs">
        <label class="sm:col-span-2 font-bold text-slate-700">Nama Lokasi / Jalan *
          <input id="bNama" required placeholder="Contoh: Jl. Imam Bonjol / Simpang Kemiling" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-[#0b2545]">
        </label>
        <label class="font-bold text-slate-700">Kecamatan
          <select id="bKec" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 bg-white outline-none"></select>
        </label>
        <label class="font-bold text-slate-700">Tinggi Air (cm)
          <input id="bTinggi" type="number" min="5" max="500" value="50" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none">
        </label>
        <label class="font-bold text-slate-700">Latitude *
          <input id="bLat" type="number" step="any" required placeholder="-5.425" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono outline-none">
        </label>
        <label class="font-bold text-slate-700">Longitude *
          <input id="bLng" type="number" step="any" required placeholder="105.265" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono outline-none">
        </label>
        <label class="font-bold text-slate-700">Periode (YYYY-MM)
          <input id="bPeriode" value="2026-10" pattern="\d{4}-(0[1-9]|1[0-2])" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono outline-none">
        </label>
        <label class="font-bold text-slate-700">Keterangan
          <input id="bKet" placeholder="Input resmi Admin BPBD" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none">
        </label>
        <div class="sm:col-span-2 flex justify-end">
          <button type="submit" class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-extrabold transition">Simpan Titik Banjir</button>
        </div>
      </form>
    </section>

    <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-200 bg-slate-50">
        <b class="text-xs uppercase tracking-wide text-[#0b2545]">Pilih Titik Lokasi di Peta</b>
        <p class="text-[10.5px] text-slate-500">Klik area Bandar Lampung untuk mengisi otomatis koordinat &amp; kecamatan.</p>
      </div>
      <div id="spasialAdminMap"></div>
    </section>
  </div>

  <!-- Daftar Titik Banjir (Kelola / Hapus) -->
  <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-extrabold text-sm text-[#0b2545]">Daftar Titik Banjir di Database</h2>
      <input id="cariTitikBanjir" oninput="renderTabelBanjir()" placeholder="Cari lokasi / kecamatan..." class="px-3 py-1.5 rounded-lg border border-slate-300 text-xs outline-none w-56">
    </div>
    <div class="overflow-x-auto max-h-[320px] overflow-y-auto scroll-slim">
      <table class="w-full text-left text-xs">
        <thead class="bg-slate-50 text-[10.5px] uppercase text-slate-500 sticky top-0 border-b border-slate-200">
          <tr>
            <th class="px-4 py-2.5">Lokasi</th>
            <th class="px-3 py-2.5">Kecamatan</th>
            <th class="px-3 py-2.5">Periode</th>
            <th class="px-3 py-2.5">Tinggi</th>
            <th class="px-3 py-2.5">Status</th>
            <th class="px-4 py-2.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody id="tbodyBanjir" class="divide-y divide-slate-100"></tbody>
      </table>
    </div>
  </section>

  <!-- SECTION 2: CRUD CURAH HUJAN CHIRPS v3.0 -->
  <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
    <div class="px-4 py-3.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
      <div>
        <h2 class="font-extrabold text-sm text-[#0b2545]">Manajemen Periode Curah Hujan (CHIRPS v3.0)</h2>
        <p class="text-[11px] text-slate-500">Tambah periode baru melalui form 20 kecamatan atau upload file CSV, serta kelola periode aktif.</p>
      </div>
      <div class="flex gap-1.5 text-xs">
        <button type="button" id="btnTabChForm" onclick="setTabCH('form')" class="px-3 py-1.5 rounded-lg bg-[#0b2545] text-amber-300 font-bold">Form 20 Kecamatan</button>
        <button type="button" id="btnTabChCsv" onclick="setTabCH('csv')" class="px-3 py-1.5 rounded-lg bg-slate-200 text-slate-700 font-bold">Upload CSV</button>
      </div>
    </div>

    <div class="p-4 space-y-4">
      <!-- Daftar Periode Tersedia -->
      <div>
        <div class="text-[11px] font-bold text-slate-600 mb-2">Periode Tersimpan di Database:</div>
        <div id="daftarPeriodeCH" class="flex flex-wrap gap-2"></div>
      </div>

      <!-- Tab Form 20 Kecamatan -->
      <div id="panelChForm" class="space-y-3 border-t border-slate-100 pt-4">
        <div class="grid sm:grid-cols-3 gap-3 text-xs">
          <label class="font-bold text-slate-700">Periode Baru (YYYY-MM)
            <input id="chPeriode" value="2026-11" pattern="\d{4}-(0[1-9]|1[0-2])" oninput="syncCsvTemplateLink()" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono font-bold">
          </label>
          <label class="font-bold text-slate-700">Label / Keterangan
            <select id="chKeterangan" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 bg-white">
              <option value="SIMULASI">SIMULASI (Demo / Skenario)</option>
              <option value="Data Asli CHIRPS v3.0 (UCSB)">Data Asli CHIRPS v3.0</option>
            </select>
          </label>
          <div class="flex items-end gap-1.5">
            <label class="flex-1 font-bold text-slate-700">Isi Cepat (mm)
              <input id="chNilaiDasar" type="number" value="310" min="0" max="1500" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-2">
            </label>
            <button type="button" onclick="isiCepatCH(true)" class="px-2.5 py-2 rounded-lg bg-[#0b2545] text-white text-[11px] font-bold">+ Variasi</button>
            <button type="button" onclick="isiCepatCH(false)" class="px-2.5 py-2 rounded-lg border border-slate-300 text-slate-700 text-[11px] font-bold">Sama</button>
          </div>
        </div>
        <div id="gridInputCH" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-2"></div>
        <div class="flex justify-end">
          <button type="button" onclick="simpanCHForm()" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-extrabold transition">Simpan Periode Curah Hujan</button>
        </div>
      </div>

      <!-- Tab Upload CSV -->
      <div id="panelChCsv" class="hidden space-y-3 border-t border-slate-100 pt-4 text-xs">
        <div class="rounded-xl bg-sky-50 border border-sky-200 p-3.5 flex flex-wrap items-center justify-between gap-3">
          <div>
            <b class="text-[#0b2545]">Format Kolom CSV:</b> <code class="bg-white px-1.5 py-0.5 rounded border text-[11px]">nama_kecamatan,periode,curah_hujan_mm,keterangan</code>
          </div>
          <a id="linkTemplateCsv" href="/api/curah-hujan/template-csv?periode=2026-11" class="px-3 py-1.5 rounded-lg bg-white border border-sky-300 text-sky-800 font-bold hover:bg-sky-100 transition">Unduh Template CSV</a>
        </div>
        <div class="flex flex-wrap items-center gap-3">
          <input type="file" id="chCsvFile" accept=".csv,text/csv" class="flex-1 text-xs border border-slate-300 rounded-lg p-1.5">
          <button type="button" onclick="simpanCHCsv()" class="px-5 py-2.5 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-extrabold">Upload &amp; Simpan CSV</button>
        </div>
      </div>
    </div>
  </section>
</div>
@endsection
@push('scripts')
<script>
  const sMap = L.map('spasialAdminMap').setView([-5.425, 105.265], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(sMap);

  let kecFeatures = [];
  let daftarKecNama = [];
  let allBanjir = [];
  let draftPin = null;

  function titikDalamRing(lng, lat, ring) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      const xi = ring[i][0], yi = ring[i][1], xj = ring[j][0], yj = ring[j][1];
      const intersect = ((yi > lat) !== (yj > lat)) && (lng < (xj - xi) * (lat - yi) / ((yj - yi) || 1e-12) + xi);
      if (intersect) inside = !inside;
    }
    return inside;
  }

  function deteksiKec(lng, lat) {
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

  sMap.on('click', e => {
    const { lat, lng } = e.latlng;
    document.getElementById('bLat').value = lat.toFixed(6);
    document.getElementById('bLng').value = lng.toFixed(6);
    const k = deteksiKec(lng, lat);
    if (k) document.getElementById('bKec').value = k;
    if (draftPin) sMap.removeLayer(draftPin);
    draftPin = L.marker([lat, lng]).addTo(sMap).bindPopup(k ? `Kec. ${k}` : 'Titik Baru').openPopup();
  });

  function setTabCH(tab) {
    document.getElementById('panelChForm').classList.toggle('hidden', tab !== 'form');
    document.getElementById('panelChCsv').classList.toggle('hidden', tab !== 'csv');
    document.getElementById('btnTabChForm').className = 'px-3 py-1.5 rounded-lg font-bold ' + (tab === 'form' ? 'bg-[#0b2545] text-amber-300' : 'bg-slate-200 text-slate-700');
    document.getElementById('btnTabChCsv').className = 'px-3 py-1.5 rounded-lg font-bold ' + (tab === 'csv' ? 'bg-[#0b2545] text-amber-300' : 'bg-slate-200 text-slate-700');
  }

  function syncCsvTemplateLink() {
    const p = document.getElementById('chPeriode').value.trim() || '2026-11';
    document.getElementById('linkTemplateCsv').href = `/api/curah-hujan/template-csv?periode=${encodeURIComponent(p)}`;
  }

  function renderGridCH(dasar = 310, variasi = true) {
    document.getElementById('gridInputCH').innerHTML = daftarKecNama.map((nama, i) => {
      const val = variasi ? (dasar * (0.88 + ((i % 7) * 0.04))).toFixed(1) : Number(dasar).toFixed(1);
      return `
        <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-[11px]">
          <span class="font-semibold text-slate-700 truncate">${escHtml(nama)}</span>
          <input type="number" step="0.1" min="0" data-kec="${escHtml(nama)}" value="${val}" class="ch-inp w-20 px-2 py-1 bg-white border border-slate-300 rounded font-bold text-right">
        </div>`;
    }).join('');
  }

  function isiCepatCH(variasi) {
    const v = parseFloat(document.getElementById('chNilaiDasar').value || '310');
    renderGridCH(isNaN(v) ? 310 : v, variasi);
  }

  function renderTabelBanjir() {
    const q = (document.getElementById('cariTitikBanjir').value || '').toLowerCase();
    const list = allBanjir.filter(f => {
      const p = f.properties;
      return !q || String(p.nama_lokasi || '').toLowerCase().includes(q) || String(p.kecamatan || '').toLowerCase().includes(q);
    });
    document.getElementById('tbodyBanjir').innerHTML = list.slice(0, 80).map(f => {
      const p = f.properties;
      const badge = p.status_verifikasi === 'Menunggu Verifikasi' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800';
      return `
        <tr class="hover:bg-slate-50">
          <td class="px-4 py-2 font-semibold text-[#0b2545]">${escHtml(p.nama_lokasi)}</td>
          <td class="px-3 py-2 text-slate-600">${escHtml(p.kecamatan || '-')}</td>
          <td class="px-3 py-2 font-mono text-slate-500">${escHtml(p.periode || p.tahun_kejadian)}</td>
          <td class="px-3 py-2 font-bold">${p.tinggi_air_cm ?? 40} cm</td>
          <td class="px-3 py-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge}">${escHtml(p.status_verifikasi)}</span></td>
          <td class="px-4 py-2 text-right">
            <button type="button" onclick="hapusTitikBanjir(${p.id})" class="px-2.5 py-1 rounded bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-[10.5px] font-bold transition">Hapus</button>
          </td>
        </tr>`;
    }).join('') || '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">Tidak ada titik banjir ditemukan.</td></tr>';
  }

  async function muatBanjirAdmin() {
    const d = await fetchJsonSafe('/api/layers/banjir');
    allBanjir = d.features || [];
    renderTabelBanjir();
  }

  async function simpanTitikBanjir(e) {
    e.preventDefault();
    const payload = {
      nama_lokasi: document.getElementById('bNama').value.trim(),
      kecamatan: document.getElementById('bKec').value || 'Bandar Lampung',
      tinggi_air_cm: +document.getElementById('bTinggi').value,
      lat: +document.getElementById('bLat').value,
      lng: +document.getElementById('bLng').value,
      periode: document.getElementById('bPeriode').value.trim(),
      keterangan: document.getElementById('bKet').value.trim() || 'Input Resmi Admin BPBD',
      status_verifikasi: 'Terverifikasi'
    };
    const r = await apiFetch('/api/banjir', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const d = await r.json();
    tampilToast(d.message || 'Titik banjir ditambahkan.', r.ok ? 'success' : 'error');
    if (r.ok) {
      document.getElementById('bNama').value = '';
      document.getElementById('bKet').value = '';
      muatBanjirAdmin();
    }
  }

  async function hapusTitikBanjir(id) {
    if (!confirm('Hapus titik banjir ini dari database?')) return;
    const r = await apiFetch(`/api/banjir/${id}`, { method: 'DELETE' });
    const d = await r.json();
    tampilToast(d.message || 'Titik banjir dihapus.', r.ok ? 'success' : 'error');
    muatBanjirAdmin();
  }

  async function muatPeriodeCH() {
    const d = await fetchJsonSafe('/api/curah-hujan');
    const periodes = d.periodes || [];
    document.getElementById('daftarPeriodeCH').innerHTML = periodes.map(p => `
      <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 text-sky-900 text-xs font-bold font-mono">
        ${escHtml(p)}
        ${p > '2026-10' ? `<button type="button" onclick="hapusPeriodeCH('${escHtml(p)}')" title="Hapus periode" class="text-rose-600 hover:text-rose-800 font-black">&times;</button>` : ''}
      </span>
    `).join('');
  }

  async function simpanCHForm() {
    const periode = document.getElementById('chPeriode').value.trim();
    const keterangan = document.getElementById('chKeterangan').value;
    const items = Array.from(document.querySelectorAll('.ch-inp')).map(el => ({
      nama_kecamatan: el.dataset.kec,
      curah_hujan_mm: parseFloat(el.value || '0')
    }));
    const r = await apiFetch('/api/curah-hujan', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ periode, keterangan, items })
    });
    const d = await r.json();
    tampilToast(d.message || 'Periode curah hujan disimpan.', r.ok ? 'success' : 'error');
    if (r.ok) muatPeriodeCH();
  }

  async function simpanCHCsv() {
    const inp = document.getElementById('chCsvFile');
    if (!inp.files || !inp.files[0]) { tampilToast('Pilih file CSV terlebih dahulu.', 'error'); return; }
    const fd = new FormData();
    fd.append('csv_file', inp.files[0]);
    fd.append('periode', document.getElementById('chPeriode').value.trim());
    fd.append('keterangan', document.getElementById('chKeterangan').value);
    const r = await apiFetch('/api/curah-hujan', { method: 'POST', body: fd });
    const d = await r.json();
    tampilToast(d.message || 'CSV curah hujan berhasil diimpor.', r.ok ? 'success' : 'error');
    if (r.ok) muatPeriodeCH();
  }

  async function hapusPeriodeCH(periode) {
    if (!confirm(`Hapus seluruh data curah hujan periode ${periode}?`)) return;
    const r = await apiFetch(`/api/curah-hujan/${encodeURIComponent(periode)}`, { method: 'DELETE' });
    const d = await r.json();
    tampilToast(d.message || 'Periode dihapus.', r.ok ? 'success' : 'error');
    muatPeriodeCH();
  }

  (async () => {
    const kec = await fetchJsonSafe('/api/layers/kecamatan');
    kecFeatures = kec.features || [];
    L.geoJSON(kec, { style: { color: '#334155', weight: 1.2, fillColor: '#e2e8f0', fillOpacity: 0.14 } }).addTo(sMap);
    daftarKecNama = [...new Set(kecFeatures.map(f => f.properties.nama_kecamatan))].sort();
    document.getElementById('bKec').innerHTML = daftarKecNama.map(n => `<option value="${escHtml(n)}">${escHtml(n)}</option>`).join('');
    renderGridCH();
    await Promise.all([muatBanjirAdmin(), muatPeriodeCH()]);
    setTimeout(() => sMap.invalidateSize(), 150);
  })();
</script>
@endpush
