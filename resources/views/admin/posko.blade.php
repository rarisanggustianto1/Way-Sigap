@extends('layouts.admin')
@section('title', 'Kelola Posko & Logistik')
@section('page_title', 'Manajemen CRUD Posko TES & Logistik')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>#poskoAdminMap { width: 100%; height: 290px; z-index: 1; }</style>
@endpush
@section('topbar_actions')
<a href="/api/export/tes" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-[#0b2545]">Ekspor GeoJSON TES</a>
<button type="button" onclick="resetSemuaKapasitas()" class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold">Reset Semua Kapasitas (0)</button>
@endsection
@section('content')
<div class="max-w-[1500px] mx-auto space-y-5">
  <!-- Bagian Atas: Form Tambah / Edit Posko + Peta Pilih Koordinat -->
  <div class="grid lg:grid-cols-[1.05fr_.95fr] gap-4">
    <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
        <h2 id="formPoskoTitle" class="font-extrabold text-sm text-[#0b2545]">Tambah Posko TES Baru</h2>
        <button type="button" id="btnBatalEditPosko" onclick="resetFormPosko()" class="hidden text-xs font-bold text-slate-500 hover:text-slate-800">Batal Edit</button>
      </div>
      <form onsubmit="simpanPosko(event)" class="p-4 grid sm:grid-cols-2 gap-3 text-xs">
        <input type="hidden" id="editPoskoId">
        <label class="sm:col-span-2 font-bold text-slate-700">Nama Posko TES *
          <input id="pNama" required placeholder="Contoh: Posko TES GOR Saburai" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none focus:border-[#0b2545]">
        </label>
        <label class="font-bold text-slate-700">Kapasitas Maks (Jiwa) *
          <input id="pKapMaks" type="number" min="10" value="350" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none">
        </label>
        <label class="font-bold text-slate-700">Terisi Saat Ini (Jiwa)
          <input id="pTerisi" type="number" min="0" value="0" required class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none">
        </label>
        <label class="font-bold text-slate-700">Status Operasional
          <select id="pStatus" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 bg-white outline-none">
            <option value="Aktif">Aktif</option>
            <option value="Penuh">Penuh</option>
          </select>
        </label>
        <label class="font-bold text-slate-700">Fasilitas
          <input id="pFasilitas" value="Tenda, Pos Kesehatan, Dapur Umum, MCK" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 outline-none">
        </label>
        <label class="font-bold text-slate-700">Latitude *
          <input id="pLat" type="number" step="any" required placeholder="-5.425" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono outline-none">
        </label>
        <label class="font-bold text-slate-700">Longitude *
          <input id="pLng" type="number" step="any" required placeholder="105.265" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2 font-mono outline-none">
        </label>
        <div class="sm:col-span-2 flex justify-end gap-2 pt-1">
          <button type="submit" id="btnSimpanPosko" class="px-5 py-2.5 rounded-xl bg-[#0b2545] hover:bg-[#081a33] text-amber-300 font-extrabold transition">Simpan Posko TES</button>
        </div>
      </form>
    </section>

    <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
      <div class="px-4 py-3 border-b border-slate-200 bg-slate-50">
        <b class="text-xs uppercase tracking-wide text-[#0b2545]">Pilih Titik Posko di Peta</b>
        <p class="text-[10.5px] text-slate-500">Klik lokasi pada peta untuk mengisi otomatis Latitude &amp; Longitude Posko TES.</p>
      </div>
      <div id="poskoAdminMap"></div>
    </section>
  </div>

  <!-- Daftar Posko TES & Logistik -->
  <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
    <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
      <h2 class="font-extrabold text-sm text-[#0b2545]">Daftar Posko TES Aktif &amp; Status Logistik</h2>
      <span id="totalPoskoBadge" class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 text-[10.5px] font-bold">0 Posko</span>
    </div>
    <div id="gridAdminPosko" class="p-4 grid md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
  </section>
</div>

<!-- Modal Kelola Logistik Posko -->
<div id="modalLogistik" class="hidden fixed inset-0 z-[1350] bg-slate-950/70 backdrop-blur-xs items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
    <div class="bg-[#081a33] text-white px-5 py-3.5 border-b-2 border-amber-400 flex items-center justify-between">
      <b id="judulModalLogistik" class="text-sm">Kelola Logistik Posko</b>
      <button type="button" onclick="tutupModalLogistik()" class="text-slate-300 hover:text-white text-xl leading-none">&times;</button>
    </div>
    <div class="p-5 space-y-3 text-xs">
      <input type="hidden" id="logPoskoId">
      <div class="grid grid-cols-2 gap-3">
        <label class="font-bold text-slate-700">Makanan Siap Saji<select id="logMakanan" class="mt-1 w-full border border-slate-300 rounded-lg p-2"><option>Tersedia</option><option>Menipis</option><option>Habis</option></select></label>
        <label class="font-bold text-slate-700">Air Bersih<select id="logAir" class="mt-1 w-full border border-slate-300 rounded-lg p-2"><option>Tersedia</option><option>Menipis</option><option>Habis</option></select></label>
        <label class="font-bold text-slate-700">Selimut / Matras<select id="logSelimut" class="mt-1 w-full border border-slate-300 rounded-lg p-2"><option>Tersedia</option><option>Menipis</option><option>Habis</option></select></label>
        <label class="font-bold text-slate-700">Obat P3K<select id="logP3K" class="mt-1 w-full border border-slate-300 rounded-lg p-2"><option>Tersedia</option><option>Menipis</option><option>Habis</option></select></label>
      </div>
      <label class="block font-bold text-slate-700">Kebutuhan Mendesak
        <input id="logKebutuhan" type="text" placeholder="Contoh: Susu bayi, selimut tambahan" class="mt-1 w-full border border-slate-300 rounded-lg p-2">
      </label>
      <div class="flex gap-4 pt-1">
        <label class="flex items-center gap-1.5 font-semibold"><input id="logDisabilitas" type="checkbox" checked class="accent-[#0b2545]"> Ramah Disabilitas</label>
        <label class="flex items-center gap-1.5 font-semibold"><input id="logMedis" type="checkbox" checked class="accent-[#0b2545]"> Ada Tenaga Medis</label>
      </div>
      <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
        <button type="button" onclick="tutupModalLogistik()" class="px-4 py-2 rounded-lg border border-slate-300 font-bold text-slate-600">Batal</button>
        <button type="button" onclick="simpanLogistik()" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold">Simpan Logistik</button>
      </div>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
  const pMap = L.map('poskoAdminMap').setView([-5.425, 105.265], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap' }).addTo(pMap);

  let poskoList = [];
  let layerPoskoMap = null;
  let draftPin = null;

  pMap.on('click', e => {
    document.getElementById('pLat').value = e.latlng.lat.toFixed(6);
    document.getElementById('pLng').value = e.latlng.lng.toFixed(6);
    if (draftPin) pMap.removeLayer(draftPin);
    draftPin = L.marker(e.latlng).addTo(pMap).bindPopup('Titik Posko Terpilih').openPopup();
  });

  async function muatPoskoAdmin() {
    try {
      const d = await fetchJsonSafe('/api/layers/tes');
      poskoList = d.features || [];
      document.getElementById('totalPoskoBadge').textContent = `${poskoList.length} Posko`;

      if (layerPoskoMap) pMap.removeLayer(layerPoskoMap);
      layerPoskoMap = L.geoJSON(d, {
        pointToLayer: (f, ll) => L.circleMarker(ll, { radius: 8, color: '#fff', weight: 2, fillColor: f.properties.status_operasional === 'Aktif' ? '#2563eb' : '#dc2626', fillOpacity: 0.95 })
          .bindTooltip(f.properties.nama_tes)
      }).addTo(pMap);

      document.getElementById('gridAdminPosko').innerHTML = poskoList.map(f => {
        const p = f.properties;
        const [lng, lat] = f.geometry.coordinates;
        const pct = Math.min(100, Math.round(p.persen_terisi || 0));
        const log = p.status_logistik || {};
        const badgeLog = ['makanan', 'air_bersih', 'selimut', 'obat_p3k'].map(k => {
          const v = log[k] || 'Tersedia';
          const c = v === 'Habis' ? 'bg-red-100 text-red-700' : (v === 'Menipis' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800');
          return `<span class="px-1.5 py-0.5 rounded ${c} text-[9.5px] font-bold">${k.replace('_', ' ')}: ${escHtml(v)}</span>`;
        }).join(' ');

        return `
          <div class="rounded-xl border border-slate-200 p-4 space-y-2.5 bg-slate-50/40">
            <div class="flex items-start justify-between gap-2">
              <div>
                <b class="text-sm text-[#0b2545]">${escHtml(p.nama_tes)}</b>
                <div class="text-[10px] font-mono text-slate-400">${lat.toFixed(4)}, ${lng.toFixed(4)}</div>
              </div>
              <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold ${p.status_operasional === 'Aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-rose-100 text-rose-700'}">${escHtml(p.status_operasional)}</span>
            </div>
            <div class="text-xs text-slate-600">Terisi <b>${p.terisi_saat_ini}/${p.kapasitas_maks}</b> jiwa (${pct}%) • Sisa <b>${p.sisa_kapasitas}</b></div>
            <div class="h-1.5 rounded-full bg-slate-200 overflow-hidden"><div class="h-full ${pct >= 95 ? 'bg-rose-600' : 'bg-emerald-500'}" style="width:${pct}%"></div></div>
            <div class="flex flex-wrap gap-1">${badgeLog}</div>
            ${p.kebutuhan_mendesak ? `<div class="text-[10.5px] text-rose-700 bg-rose-50 border border-rose-200 rounded-lg px-2 py-1"><b>Mendesak:</b> ${escHtml(p.kebutuhan_mendesak)}</div>` : ''}
            <div class="grid grid-cols-2 gap-1.5 pt-1 text-[10.5px]">
              <button type="button" onclick="editPosko(${p.id})" class="py-1.5 rounded-lg bg-[#0b2545] hover:bg-[#081a33] text-white font-bold">Edit Posko</button>
              <button type="button" onclick="bukaModalLogistik(${p.id})" class="py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold">Kelola Logistik</button>
              <button type="button" onclick="resetKapasitasSatu(${p.id})" class="py-1.5 rounded-lg bg-white border border-slate-300 hover:bg-slate-100 text-slate-700 font-bold">Reset Terisi (0)</button>
              <button type="button" onclick="hapusPosko(${p.id})" class="py-1.5 rounded-lg bg-rose-50 border border-rose-200 hover:bg-rose-600 hover:text-white text-rose-700 font-bold transition">Hapus</button>
            </div>
          </div>`;
      }).join('');
    } catch (e) {
      tampilToast('Gagal memuat daftar Posko TES.', 'error');
    }
  }

  function editPosko(id) {
    const f = poskoList.find(x => +x.properties.id === +id);
    if (!f) return;
    const p = f.properties;
    const [lng, lat] = f.geometry.coordinates;
    document.getElementById('editPoskoId').value = p.id;
    document.getElementById('pNama').value = p.nama_tes;
    document.getElementById('pKapMaks').value = p.kapasitas_maks;
    document.getElementById('pTerisi').value = p.terisi_saat_ini;
    document.getElementById('pStatus').value = p.status_operasional === 'Penuh' ? 'Penuh' : 'Aktif';
    document.getElementById('pFasilitas').value = p.fasilitas || '';
    document.getElementById('pLat').value = lat;
    document.getElementById('pLng').value = lng;
    document.getElementById('formPoskoTitle').textContent = `Edit Posko: ${p.nama_tes}`;
    document.getElementById('btnSimpanPosko').textContent = 'Perbarui Posko TES';
    document.getElementById('btnBatalEditPosko').classList.remove('hidden');
    pMap.setView([lat, lng], 14);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function resetFormPosko() {
    document.getElementById('editPoskoId').value = '';
    document.getElementById('pNama').value = '';
    document.getElementById('pKapMaks').value = 350;
    document.getElementById('pTerisi').value = 0;
    document.getElementById('pStatus').value = 'Aktif';
    document.getElementById('pFasilitas').value = 'Tenda, Pos Kesehatan, Dapur Umum, MCK';
    document.getElementById('pLat').value = '';
    document.getElementById('pLng').value = '';
    document.getElementById('formPoskoTitle').textContent = 'Tambah Posko TES Baru';
    document.getElementById('btnSimpanPosko').textContent = 'Simpan Posko TES';
    document.getElementById('btnBatalEditPosko').classList.add('hidden');
    if (draftPin) { pMap.removeLayer(draftPin); draftPin = null; }
  }

  async function simpanPosko(e) {
    e.preventDefault();
    const id = document.getElementById('editPoskoId').value;
    const payload = {
      nama_tes: document.getElementById('pNama').value.trim(),
      kapasitas_maks: +document.getElementById('pKapMaks').value,
      terisi_saat_ini: +document.getElementById('pTerisi').value,
      status_operasional: document.getElementById('pStatus').value,
      fasilitas: document.getElementById('pFasilitas').value.trim(),
      lat: +document.getElementById('pLat').value,
      lng: +document.getElementById('pLng').value,
    };
    const r = await apiFetch(id ? `/api/tes/${id}` : '/api/tes', {
      method: id ? 'PUT' : 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const d = await r.json();
    tampilToast(d.message || 'Data Posko TES tersimpan.', r.ok ? 'success' : 'error');
    if (r.ok) { resetFormPosko(); muatPoskoAdmin(); }
  }

  async function hapusPosko(id) {
    if (!confirm('Hapus Posko TES ini secara permanen?')) return;
    const r = await apiFetch(`/api/tes/${id}`, { method: 'DELETE' });
    const d = await r.json();
    tampilToast(d.message || 'Posko dihapus.', r.ok ? 'success' : 'error');
    muatPoskoAdmin();
  }

  async function resetKapasitasSatu(id) {
    const r = await apiFetch(`/api/admin/tes/${id}/reset-kapasitas`, { method: 'POST' });
    const d = await r.json();
    tampilToast(d.message || 'Kapasitas direset ke 0.', r.ok ? 'success' : 'error');
    muatPoskoAdmin();
  }

  async function resetSemuaKapasitas() {
    if (!confirm('Reset kapasitas terisi seluruh Posko TES menjadi 0?')) return;
    await resetKapasitasSatu(0);
  }

  function bukaModalLogistik(id) {
    const f = poskoList.find(x => +x.properties.id === +id);
    if (!f) return;
    const p = f.properties, log = p.status_logistik || {};
    document.getElementById('logPoskoId').value = p.id;
    document.getElementById('judulModalLogistik').textContent = `Logistik — ${p.nama_tes}`;
    document.getElementById('logMakanan').value = log.makanan || 'Tersedia';
    document.getElementById('logAir').value = log.air_bersih || 'Tersedia';
    document.getElementById('logSelimut').value = log.selimut || 'Tersedia';
    document.getElementById('logP3K').value = log.obat_p3k || 'Tersedia';
    document.getElementById('logKebutuhan').value = p.kebutuhan_mendesak || '';
    document.getElementById('logDisabilitas').checked = !!p.ramah_disabilitas;
    document.getElementById('logMedis').checked = !!p.ada_tenaga_medis;
    const m = document.getElementById('modalLogistik');
    m.classList.remove('hidden');
    m.classList.add('flex');
  }

  function tutupModalLogistik() {
    const m = document.getElementById('modalLogistik');
    m.classList.add('hidden');
    m.classList.remove('flex');
  }

  async function simpanLogistik() {
    const id = document.getElementById('logPoskoId').value;
    const payload = {
      makanan: document.getElementById('logMakanan').value,
      air_bersih: document.getElementById('logAir').value,
      selimut: document.getElementById('logSelimut').value,
      obat_p3k: document.getElementById('logP3K').value,
      kebutuhan_mendesak: document.getElementById('logKebutuhan').value.trim(),
      ramah_disabilitas: document.getElementById('logDisabilitas').checked,
      ada_tenaga_medis: document.getElementById('logMedis').checked,
    };
    const r = await apiFetch(`/api/admin/tes/${id}/logistik`, {
      method: 'PUT',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    const d = await r.json();
    tampilToast(d.message || 'Logistik diperbarui.', r.ok ? 'success' : 'error');
    if (r.ok) { tutupModalLogistik(); muatPoskoAdmin(); }
  }

  muatPoskoAdmin();
  setTimeout(() => pMap.invalidateSize(), 150);
</script>
@endpush
