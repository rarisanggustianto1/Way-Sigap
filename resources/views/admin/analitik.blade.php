@extends('layouts.admin')
@section('title', 'Analitik & Tren CHIRPS')
@section('page_title', 'Analitik Curah Hujan CHIRPS v3.0 & Historis Banjir')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
@endpush
@section('topbar_actions')
<select id="filterWilayah" onchange="muatAnalitik()" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-[#0b2545]">
  <option value="ALL">Semua Wilayah (Rata-rata Kota)</option>
</select>
@endsection
@section('content')
<div class="max-w-[1500px] mx-auto space-y-5">
  <!-- Grafik Tren CHIRPS vs Kejadian Banjir -->
  <section class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs">
    <div class="flex items-center justify-between gap-2 mb-3">
      <div>
        <h2 class="font-extrabold text-sm text-[#0b2545]">Grafik Runtun Waktu Curah Hujan (mm/bln) vs Kejadian Banjir</h2>
        <p class="text-[11px] text-slate-500">Analisis korelasi curah hujan bulanan CHIRPS v3.0 terhadap kejadian banjir di 20 kecamatan Kota Bandar Lampung.</p>
      </div>
      <span class="px-2.5 py-1 rounded-full bg-sky-50 border border-sky-200 text-sky-800 text-[10px] font-extrabold">Khusus Admin</span>
    </div>
    <div class="h-[340px]">
      <canvas id="chartTren"></canvas>
    </div>
  </section>

  <!-- Peta Koroplet CHIRPS + Ranking Tingkat Siaga -->
  <div class="grid lg:grid-cols-[1.15fr_.85fr] gap-5">
    <section class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs space-y-3">
      <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="playRain" onclick="togglePlay()" class="rounded-lg bg-[#0b2545] hover:bg-[#081a33] px-3.5 py-2 text-xs font-bold text-amber-300 transition">Play</button>
        <input id="rainSlider" type="range" min="0" value="0" class="flex-1 accent-amber-500">
        <span id="labelPeriodeAktif" class="px-2.5 py-1 rounded-lg bg-[#0b2545] text-white text-xs font-bold font-mono">-</span>
        <select id="rainScale" onchange="muatChoropleth()" class="rounded-lg border border-slate-300 px-2.5 py-2 text-[11px] font-bold text-[#0b2545]">
          <option value="quantile">Kuantil (5 Kelas)</option>
          <option value="fixed">Skala Tetap</option>
        </select>
      </div>
      <div id="miniRain" class="h-[430px] rounded-xl border border-slate-200"></div>
    </section>

    <section class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs">
      <h2 class="font-extrabold text-sm text-[#0b2545]">Ranking Tingkat Siaga 20 Kecamatan</h2>
      <p class="text-[11px] text-slate-500 mt-0.5">Diurutkan berdasarkan status AWAS &rarr; SIAGA &rarr; WASPADA &rarr; NORMAL dan curah hujan tertinggi.</p>
      <div id="rankingSiaga" class="mt-3 max-h-[430px] overflow-y-auto scroll-slim space-y-2 pr-1"></div>
    </section>
  </div>
</div>
@endsection
@push('scripts')
<script>
  let chartRain = null;
  const miniRain = L.map('miniRain').setView([-5.425, 105.265], 11);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', { attribution: '&copy; OpenStreetMap | Smart-Way Admin' }).addTo(miniRain);

  let rainLayer = null;
  let rainTimer = null;
  let periodes = [];
  const PALET = ['#dbeafe', '#93c5fd', '#3b82f6', '#1d4ed8', '#1e3a8a'];

  async function muatAnalitik() {
    const kec = document.getElementById('filterWilayah').value;
    const d = await fetchJsonSafe('/api/curah-hujan/tren?kecamatan=' + encodeURIComponent(kec));
    if (chartRain) chartRain.destroy();
    chartRain = new Chart(document.getElementById('chartTren'), {
      data: {
        labels: d.labels || [],
        datasets: [
          { type: 'bar', label: 'Curah Hujan (mm/bulan)', data: d.curah_hujan_avg || [], backgroundColor: '#1d4ed8', borderRadius: 6, yAxisID: 'y' },
          { type: 'line', label: 'Kejadian Banjir Terverifikasi', data: d.kejadian_banjir || [], borderColor: '#e11d48', backgroundColor: '#e11d48', borderWidth: 2.5, yAxisID: 'y1', tension: 0.25 }
        ]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          y: { beginAtZero: true, title: { display: true, text: 'Curah Hujan (mm)' } },
          y1: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false }, title: { display: true, text: 'Titik Banjir' } }
        }
      }
    });
    muatRanking();
  }

  async function isiWilayah() {
    const d = await fetchJsonSafe('/api/curah-hujan');
    const s = document.getElementById('filterWilayah');
    const kec = [...new Set((d.features || []).map(f => f.properties.nama_kecamatan))].sort();
    s.innerHTML = '<option value="ALL">Semua Wilayah (Rata-rata Kota)</option>' + kec.map(k => `<option value="${escHtml(k)}">Kec. ${escHtml(k)}</option>`).join('');
  }

  async function muatRanking() {
    const d = await fetchJsonSafe('/api/early-warning');
    const order = ['AWAS', 'SIAGA', 'WASPADA', 'NORMAL'];
    const rows = (d.wilayah || []).sort((a, b) => order.indexOf(a.status) - order.indexOf(b.status) || b.curah_hujan_mm - a.curah_hujan_mm);
    const color = { AWAS: 'bg-red-600 text-white', SIAGA: 'bg-amber-500 text-white', WASPADA: 'bg-yellow-100 text-yellow-800', NORMAL: 'bg-emerald-100 text-emerald-800' };
    document.getElementById('rankingSiaga').innerHTML = rows.map((r, i) => `
      <div class="flex items-center gap-3 rounded-xl border border-slate-200 p-3">
        <b class="w-6 text-xs text-slate-400">#${i + 1}</b>
        <div class="flex-1 min-w-0">
          <b class="text-xs text-[#0b2545] block truncate">${escHtml(r.nama_kecamatan)}</b>
          <div class="text-[10.5px] text-slate-500">${r.curah_hujan_mm} mm/bln • ${r.banjir_aktif} kejadian aktif</div>
        </div>
        <span class="rounded-full px-2.5 py-1 text-[9.5px] font-extrabold shrink-0 ${color[r.status] || 'bg-slate-100'}">${escHtml(r.status)}</span>
      </div>
    `).join('');
  }

  async function muatPeriodeRain() {
    const d = await fetchJsonSafe('/api/curah-hujan');
    periodes = d.periodes || [];
    const slider = document.getElementById('rainSlider');
    slider.max = Math.max(0, periodes.length - 1);
    slider.value = Math.max(0, periodes.length - 1);
    slider.oninput = () => muatChoropleth();
    muatChoropleth();
  }

  async function muatChoropleth() {
    const idx = +document.getElementById('rainSlider').value;
    const p = periodes[idx] || '';
    document.getElementById('labelPeriodeAktif').textContent = p || '-';
    const d = await fetchJsonSafe('/api/curah-hujan?periode=' + encodeURIComponent(p));
    if (rainLayer) miniRain.removeLayer(rainLayer);

    const vals = (d.features || []).map(f => Number(f.properties.curah_hujan_mm || 0)).sort((a, b) => a - b);
    const fixed = document.getElementById('rainScale').value === 'fixed';
    const breaks = fixed || vals.length < 5
      ? [100, 175, 250, 325]
      : [0.2, 0.4, 0.6, 0.8].map(q => vals[Math.min(vals.length - 1, Math.floor(q * vals.length))]);

    const colorFor = mm => mm >= breaks[3] ? PALET[4] : (mm >= breaks[2] ? PALET[3] : (mm >= breaks[1] ? PALET[2] : (mm >= breaks[0] ? PALET[1] : PALET[0])));

    rainLayer = L.geoJSON(d, {
      style: f => ({ color: '#0f172a', weight: 1, fillColor: colorFor(Number(f.properties.curah_hujan_mm || 0)), fillOpacity: 0.76 }),
      onEachFeature: (f, l) => l.bindPopup(`<b>Kec. ${escHtml(f.properties.nama_kecamatan)}</b><br>${f.properties.curah_hujan_mm} mm/bln (${escHtml(p)})`)
    }).addTo(miniRain);
    setTimeout(() => miniRain.invalidateSize(), 100);
  }

  function togglePlay() {
    const b = document.getElementById('playRain');
    if (rainTimer) { clearInterval(rainTimer); rainTimer = null; b.textContent = 'Play'; return; }
    b.textContent = 'Pause';
    rainTimer = setInterval(() => {
      const s = document.getElementById('rainSlider');
      let v = +s.value + 1;
      if (v > +s.max) v = 0;
      s.value = v;
      muatChoropleth();
    }, 1100);
  }

  window.addEventListener('resize', () => { if (chartRain) chartRain.resize(); miniRain.invalidateSize(); });
  (async () => { await isiWilayah(); await muatAnalitik(); await muatPeriodeRain(); })();
</script>
@endpush
