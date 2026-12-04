@extends('layouts.app')
@section('title','Peta & Evakuasi')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
  #map {
    width: 100%;
    height: 100%;
    min-height: 420px;
    position: relative;
    z-index: 1;
    background: #dbe8f3;
  }
  .leaflet-control-zoom {
    border: 1px solid #cbd5e1 !important;
    border-radius: 10px !important;
    overflow: hidden;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.14) !important;
  }
  .leaflet-control-zoom a {
    color: #0b2545 !important;
    font-weight: 700 !important;
    width: 32px !important;
    height: 32px !important;
    line-height: 32px !important;
  }
  .leaflet-control-zoom a:hover {
    background-color: #f1f5f9 !important;
    color: #f26522 !important;
  }
  .leaflet-control-scale-line {
    background: rgba(255, 255, 255, 0.94) !important;
    border: 1.5px solid #0b2545 !important;
    border-top: none !important;
    color: #0b2545 !important;
    font-weight: 800 !important;
    font-size: 10px !important;
    padding: 1px 6px !important;
    border-radius: 0 0 6px 6px !important;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.12) !important;
  }
  .leaflet-popup-content-wrapper {
    border-radius: 10px;
    border-top: 4px solid #0b2545;
    box-shadow: 0 12px 28px rgba(15, 23, 42, 0.18);
  }
  .leaflet-popup-content {
    margin: 12px 14px;
    font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
  }
  details summary::-webkit-details-marker { display: none; }
  .leaflet-paneJalanAtas-pane,
  .leaflet-paneJalanAtas-pane canvas,
  .leaflet-paneMaskKota-pane,
  .leaflet-paneMaskKota-pane path,
  .leaflet-paneZona-pane,
  .leaflet-paneZona-pane path,
  .leaflet-paneSungai-pane,
  .leaflet-paneSungai-pane path,
  .leaflet-paneAlertBanjir-pane,
  .leaflet-paneAlertBanjir-pane path {
    pointer-events: none !important;
  }
  @keyframes pulsePending {
    0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.75); }
    50% { transform: scale(1.18); box-shadow: 0 0 0 8px rgba(245, 158, 11, 0); }
  }
  .marker-pending-banjir {
    animation: pulsePending 1.5s infinite ease-in-out;
  }
  #map.mode-pilih-titik .leaflet-interactive,
  #map.mode-pilih-titik .leaflet-marker-icon,
  #map.mode-pilih-titik .leaflet-marker-shadow {
    pointer-events: none !important;
    cursor: crosshair !important;
  }
</style>
@endpush
@section('content')
<div class="h-[calc(100vh-64px)] min-h-[560px] flex flex-col md:flex-row overflow-hidden">
  <!-- Sidebar Panel Kontrol -->
  <aside id="petaSidebar" class="w-full md:w-[390px] lg:w-[405px] shrink-0 h-[44vh] md:h-full bg-[#f4f7fb] border-b md:border-b-0 md:border-r border-slate-200 overflow-y-auto scroll-slim p-3.5 space-y-3 z-20">
    <!-- Ringkasan Statistik Cepat -->
    <div class="grid grid-cols-4 gap-2">
      <div class="bg-white border border-slate-200 rounded-xl p-2 text-center shadow-xs">
        <div id="cntKecamatan" class="text-sm font-extrabold text-[#0b2545]">20</div>
        <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Kecamatan</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-2 text-center shadow-xs">
        <div id="cntTES" class="text-sm font-extrabold text-blue-700">-</div>
        <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Posko TES</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-2 text-center shadow-xs">
        <div id="cntBanjir" class="text-sm font-extrabold text-rose-600">-</div>
        <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Titik Banjir</div>
      </div>
      <div class="bg-white border border-slate-200 rounded-xl p-2 text-center shadow-xs">
        <div id="cntRute" class="text-sm font-extrabold text-emerald-600">-</div>
        <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Rute TES</div>
      </div>
    </div>

    <!-- Banner Status Klik Peta -->
    <div id="bannerModeKlik" class="hidden bg-[#0b2545] text-white text-xs px-3 py-2.5 rounded-xl flex items-center justify-between shadow-md border-l-4 border-[#f26522]">
      <div class="flex items-center gap-2 min-w-0">
        <span class="w-2 h-2 rounded-full bg-[#f26522] animate-ping shrink-0"></span>
        <span class="font-medium truncate">Klik lokasi Anda di peta untuk mencari rute evakuasi...</span>
      </div>
      <button type="button" onclick="setModeKlikPeta(false)" class="px-2 py-0.5 rounded bg-white/15 hover:bg-white/25 text-amber-300 font-bold text-[11px] ml-2 shrink-0">Batal</button>
    </div>

    <!-- Tab Switcher -->
    <div class="flex rounded-xl bg-slate-200/80 p-1">
      <button type="button" onclick="setTab('layer')" id="tabLayer" class="tab-btn flex-1 rounded-lg bg-white px-2 py-2 text-xs font-bold text-[#0b2545] shadow-xs transition">Layer &amp; Filter</button>
      <button type="button" onclick="setTab('dss')" id="tabDss" class="tab-btn flex-1 rounded-lg px-2 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 transition">DSS Evakuasi</button>
    </div>

    <!-- TAB 1: LAYER PETA SPASIAL & FILTER -->
    <div id="panelLayer" class="space-y-3">
      <!-- KONTROL LAYER PETA SPASIAL (Selaras WAY-SIGAP P1-P6) -->
      <details open class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden group">
        <summary class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between cursor-pointer select-none list-none">
          <div class="flex items-center gap-2">
            <svg class="w-4 h-4 text-[#0e3468]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            <h2 class="text-xs font-bold uppercase text-[#0b2545] tracking-wide">Layer Peta Spasial</h2>
          </div>
          <svg class="w-4 h-4 text-slate-500 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <div class="p-3.5 space-y-2 text-xs">
          <!-- 1. Curah Hujan CHIRPS v3.0 (P5) -->
          <div class="pb-2 border-b border-slate-100 space-y-1.5">
            <label class="flex items-center justify-between cursor-pointer">
              <span class="flex items-center font-semibold text-[#0b2545]">
                <input type="checkbox" id="chkLayerCurahHujan" checked onchange="toggleCurahHujanLayer(this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
                Curah Hujan CHIRPS v3.0 (P5)
              </span>
              <span class="flex gap-0.5" title="Koroplet Curah Hujan 5 Kelas (mm/bln)">
                <i class="w-2.5 h-2.5 rounded-sm bg-[#dbeafe] border border-slate-300"></i>
                <i class="w-2.5 h-2.5 rounded-sm bg-[#93c5fd]"></i>
                <i class="w-2.5 h-2.5 rounded-sm bg-[#3b82f6]"></i>
                <i class="w-2.5 h-2.5 rounded-sm bg-[#1d4ed8]"></i>
                <i class="w-2.5 h-2.5 rounded-sm bg-[#1e3a8a]"></i>
              </span>
            </label>
            <div class="flex items-center gap-2 pl-6">
              <span class="text-[10.5px] text-slate-400">Opasitas</span>
              <input type="range" id="sliderOpasitasCH" min="20" max="95" value="72" oninput="ubahOpasitasCH(this.value)" class="w-full h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#0e3468]">
            </div>
          </div>

          <!-- 2. Jalur Evakuasi Utama (P6) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkLayerRute" type="checkbox" checked onchange="toggleLayer('rute', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              Jalur Evakuasi Utama (P6)
            </span>
            <span class="flex items-center gap-0.5" title="Sequential Ungu: Cepat (<=8 mnt), Sedang (8-12 mnt), Jauh (>12 mnt)">
              <i class="w-2.5 h-1 rounded-full bg-[#c084fc]"></i>
              <i class="w-2.5 h-1 rounded-full bg-[#9333ea]"></i>
              <i class="w-2.5 h-1.5 rounded-full bg-[#4c1d95]"></i>
            </span>
          </label>

          <!-- 3. Posko TES Dinamis (P2) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkLayerTes" type="checkbox" checked onchange="toggleLayer('tes', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              Posko TES Dinamis (P2)
            </span>
            <span class="px-1.5 py-0.5 bg-blue-600 text-white text-[9px] font-bold rounded">TES</span>
          </label>

          <!-- 4. 13 Titik Awal Evakuasi (P2) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkLayerTitikAwal" type="checkbox" checked onchange="toggleLayer('titikAwal', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              13 Titik Awal Evakuasi (P2)
            </span>
            <span class="w-3 h-3 rounded-full bg-amber-500 border border-white shadow-xs"></span>
          </label>

          <!-- 5. Proporsional Banjir / Kec. (P3) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkLayerProporsional" type="checkbox" checked onchange="toggleLayer('proporsional', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              Proporsional Banjir / Kec. (P3)
            </span>
            <span class="inline-flex items-end gap-0.5" title="Simbol proporsional tanpa kelas (1 warna, centroid kecamatan)">
              <i class="w-1.5 h-1.5 rounded-full bg-[#be123c]/70 border border-[#881337]"></i>
              <i class="w-2.5 h-2.5 rounded-full bg-[#be123c]/70 border border-[#881337]"></i>
              <i class="w-3.5 h-3.5 rounded-full bg-[#be123c]/70 border border-[#881337]"></i>
            </span>
          </label>

          <!-- 6. Titik Kejadian Banjir (P4) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkLayerBanjir" type="checkbox" checked onchange="toggleLayer('banjir', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              Titik Kejadian Banjir (P4)
            </span>
            <span class="w-3 h-3 rounded-full bg-rose-600 border border-white shadow-xs"></span>
          </label>

          <!-- 7. Zona Kerawanan Banjir (P4) -->
          <div class="pt-1.5 pb-2 border-y border-slate-100 space-y-1.5">
            <label class="flex items-center justify-between cursor-pointer">
              <span class="flex items-center text-slate-800">
                <input type="checkbox" id="chkLayerZona" checked onchange="toggleLayer('zona', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
                Zona Kerawanan Banjir (P4)
              </span>
              <span class="flex gap-0.5" title="Merah: Zona Bahaya, Kuning: Sedang, Hijau: Zona Aman">
                <i class="w-2.5 h-2.5 rounded-sm bg-[#ef4444]"></i>
                <i class="w-2.5 h-2.5 rounded-sm bg-[#facc15]"></i>
                <i class="w-2.5 h-2.5 rounded-sm bg-[#22c55e]"></i>
              </span>
            </label>
            <div class="flex items-center gap-2 pl-6">
              <span class="text-[10.5px] text-slate-400">Opasitas</span>
              <input type="range" id="sliderOpasitasZona" min="10" max="100" value="50" oninput="ubahOpasitasZona(this.value)" class="w-full h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#0e3468]">
            </div>
          </div>

          <!-- 8. Jaringan Jalan Kota (P1) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkJalan" type="checkbox" checked onchange="toggleLayer('jalan', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              Jaringan Jalan Kota (P1)
            </span>
            <span class="w-5 h-0.5 bg-slate-500"></span>
          </label>

          <!-- 9. Jaringan Sungai (P2) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkLayerSungai" type="checkbox" checked onchange="toggleLayer('sungai', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              Jaringan Sungai (P2)
            </span>
            <span class="w-5 h-1 rounded-full bg-cyan-400 border border-cyan-700"></span>
          </label>

          <!-- 10. Batas 20 Kecamatan (P1) -->
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center text-slate-800">
              <input id="chkLayerKecamatan" type="checkbox" checked onchange="toggleLayer('kecamatan', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">
              Batas 20 Kecamatan (P1)
            </span>
            <span class="w-4 h-3 border border-slate-600 rounded-sm"></span>
          </label>
        </div>
      </details>

      <!-- FILTER DATA HISTORIS BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <h3 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Filter Historis Banjir</h3>
          </div>
          <span class="text-[10px] bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded-full font-bold">2022–2026</span>
        </div>
        <div class="p-3 space-y-2">
          <div class="grid grid-cols-2 gap-2">
            <select id="tahunFilter" onchange="muatBanjir(true)" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="all">Semua (2022–2026)</option>
              <option value="2026">Tahun 2026</option>
              <option value="2025">Tahun 2025</option>
              <option value="2024">Tahun 2024</option>
              <option value="2023">Tahun 2023</option>
              <option value="2022">Tahun 2022</option>
            </select>
            <select id="modeFilter" onchange="muatBanjir(true)" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="kumulatif">Kumulatif s.d. Tahun</option>
              <option value="exact">Hanya Tahun Terpilih</option>
            </select>
          </div>
          <div class="flex gap-1.5">
            <button type="button" onclick="muatBanjir(true)" class="flex-1 py-1.5 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition">Terapkan Filter</button>
            <button type="button" onclick="resetFilterBanjir()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-xs font-semibold transition">Reset</button>
          </div>
          <div id="ringkasanWilayahHistoris" class="bg-slate-50 p-2 rounded-lg border border-slate-200 text-[11px] text-slate-700 max-h-28 overflow-y-auto scroll-slim">
            Memuat sebaran wilayah terdampak...
          </div>
        </div>
      </div>

      <!-- INFORMASI DETAIL WILAYAH (KECAMATAN) -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2 flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-[#f26522]"></span>
          <h3 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Informasi Detail Wilayah</h3>
        </div>
        <div class="p-3">
          <p id="infoWilayahKosong" class="text-[11px] text-slate-500 leading-relaxed">Klik poligon kecamatan mana saja di peta untuk melihat curah hujan CHIRPS, luas wilayah, jumlah kejadian banjir, dan tingkat risikonya.</p>
          <div id="infoWilayahIsi" class="hidden text-xs space-y-2"></div>
        </div>
      </div>
    </div>

    <!-- TAB 2: DSS EVAKUASI & SIMULASI RUTE -->
    <div id="panelDss" class="hidden space-y-3">
      <div class="rounded-xl border border-slate-200 bg-white p-3.5 space-y-2.5 shadow-xs">
        <div class="flex items-center justify-between">
          <h3 class="text-xs font-bold uppercase text-[#0b2545] tracking-wide">Rekomendasi Kebijakan Evakuasi</h3>
          <span class="text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full font-bold">Top 3 DSS</span>
        </div>
        <label class="block text-xs font-bold text-slate-700">
          Titik Awal Evakuasi
          <select id="selectAwal" onchange="muatRekomendasi(true)" class="mt-1 w-full rounded-lg border border-slate-300 bg-slate-50 px-2.5 py-2 text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]"></select>
        </label>
        <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
          <label for="jumlahOrang" class="text-[11px] font-semibold text-slate-700">Jumlah Orang:</label>
          <div class="flex items-center gap-1">
            <input id="jumlahOrang" type="number" min="1" max="500" value="1" onchange="muatRekomendasi(false)" class="w-16 px-2 py-1 bg-white border border-slate-300 rounded text-xs font-bold text-center text-[#0b2545] outline-none">
            <button type="button" onclick="setJumlahOrang(1)" class="px-1.5 py-1 rounded bg-white hover:bg-slate-200 border border-slate-300 text-[10px] font-bold">1</button>
            <button type="button" onclick="setJumlahOrang(4)" class="px-1.5 py-1 rounded bg-white hover:bg-slate-200 border border-slate-300 text-[10px] font-bold">4</button>
            <button type="button" onclick="setJumlahOrang(10)" class="px-1.5 py-1 rounded bg-white hover:bg-slate-200 border border-slate-300 text-[10px] font-bold">10</button>
          </div>
        </div>
        <label class="flex items-center gap-2 bg-blue-50 border border-blue-200 rounded-lg px-2.5 py-2 text-[11px] font-semibold text-blue-900 cursor-pointer">
          <input id="kelompokRentan" type="checkbox" onchange="muatRekomendasi(true)" class="accent-blue-700">
          Membawa Kelompok Rentan (Lansia / Balita / Disabilitas)
        </label>
        <div class="grid grid-cols-2 gap-2">
          <button type="button" onclick="muatRekomendasi(true)" class="rounded-lg bg-emerald-600 hover:bg-emerald-700 py-2 text-xs font-bold text-white shadow-xs transition">Terapkan DSS</button>
          <button type="button" onclick="setModeKlikPeta(!modeKlikPeta)" class="rounded-lg bg-[#0e3468] hover:bg-[#09203f] py-2 text-xs font-bold text-white shadow-xs transition">Cari Rute Peta</button>
        </div>
        <div id="hasilSimulasiPeta" class="hidden p-2.5 bg-blue-50/80 rounded-lg border border-blue-200 text-xs text-slate-700 space-y-1"></div>
      </div>
      <div id="hasilRute" class="space-y-2"></div>
    </div>
  </aside>

  <!-- Kontainer Peta Utama -->
  <div class="relative flex-1 min-w-0 min-h-0 h-full bg-slate-200">
    <div id="map"></div>

    <!-- Tombol Lipat / Buka Sidebar (Desktop) -->
    <button type="button" onclick="togglePetaSidebar()" title="Tampilkan / Sembunyikan Panel Kontrol" class="hidden md:flex items-center justify-center w-7 h-12 bg-white hover:bg-slate-50 text-[#0b2545] border border-l-0 border-slate-300 rounded-r-lg shadow-md absolute top-1/2 -translate-y-1/2 left-0 z-[450] transition">
      <svg id="iconToggleSidebar" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
      </svg>
    </button>

    <!-- Floating Time Slider Curah Hujan Bulanan (CHIRPS v3.0) -->
    <div id="panelTimeSliderCH" class="absolute top-3 right-3 left-14 md:left-auto z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3.5 py-2.5 md:min-w-[410px] max-w-xl transition-opacity">
      <div class="flex items-center justify-between gap-2 mb-1.5">
        <div class="flex items-center gap-2 min-w-0">
          <span class="w-2 h-2 rounded-full bg-sky-600 shrink-0"></span>
          <span class="text-[11px] font-extrabold text-[#0b2545] uppercase tracking-wide truncate">Curah Hujan (CHIRPS v3.0)</span>
          <span id="labelPeriodeCH" class="px-2 py-0.5 rounded-md bg-[#0b2545] text-white text-[11px] font-bold tracking-wide">-</span>
          <span id="badgeStatusCH" class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-extrabold uppercase">Data Asli</span>
        </div>
        <button type="button" onclick="resetPetaView()" title="Kembalikan tampilan peta ke Bandar Lampung" class="px-2 py-1 rounded-md bg-slate-100 hover:bg-slate-200 border border-slate-300 text-[#0b2545] text-[10px] font-bold shrink-0 transition">
          Reset Peta
        </button>
      </div>
      <div class="flex items-center gap-2.5">
        <button type="button" id="btnPlayCH" onclick="togglePlayCH()" title="Putar / Jeda Animasi Time-Series" class="w-7 h-7 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white flex items-center justify-center shrink-0 shadow-xs transition">
          <svg id="iconPlayCH" class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
          <svg id="iconPauseCH" class="w-3.5 h-3.5 hidden" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
        </button>
        <input id="sliderPeriodeCH" type="range" min="0" max="9" value="9" oninput="onSliderCurahHujan(this.value)" class="flex-1 h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#f26522]">
        <span id="statRataCH" class="text-[11px] font-bold text-slate-700 whitespace-nowrap">Rata: - mm</span>
      </div>
      <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1 px-0.5">
        <span id="labelAwalPeriodeCH">2026-01</span>
        <span class="text-slate-500 font-medium">Geser atau tekan Play untuk animasi bulanan</span>
        <span id="labelAkhirPeriodeCH">2026-10</span>
      </div>
    </div>

    <!-- Legenda Ringkas Portal WebGIS (Selaras Smart-Way P1-P6) -->
    <details open class="hidden sm:block absolute bottom-4 left-3 z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3 py-2 text-[10.5px] text-slate-700 max-w-[330px] group">
      <summary class="font-bold text-[#0b2545] text-[10px] uppercase tracking-wider cursor-pointer select-none flex items-center justify-between gap-2 list-none">
        <span>Legenda Peta Smart-Way (P1–P6)</span>
        <svg class="w-3.5 h-3.5 text-slate-400 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
      </summary>
      <div class="mt-1.5 pt-1.5 border-t border-slate-100 space-y-1.5">
        <div class="pb-1.5 border-b border-slate-100">
          <div class="flex items-center justify-between gap-2 mb-1">
            <span class="text-[10px] font-bold text-slate-600">Curah Hujan CHIRPS (P5 • mm/bln)</span>
            <select id="modeSkalaCH" onchange="renderUlangSkalaCH()" class="text-[9px] font-bold bg-slate-100 border border-slate-300 rounded px-1 py-0.5 text-[#0b2545] outline-none">
              <option value="kuantil">Kuantil (5 Kelas)</option>
              <option value="tetap">Skala Tetap</option>
            </select>
          </div>
          <div id="legendaCHItems" class="grid grid-cols-2 gap-x-3 gap-y-0.5 text-[9.5px]">
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#dbeafe] border border-slate-300 inline-block"></span> &lt; 100</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#93c5fd] inline-block"></span> 100 – 175</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#3b82f6] inline-block"></span> 175 – 250</div>
            <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#1d4ed8] inline-block"></span> 250 – 325</div>
            <div class="flex items-center gap-1.5 col-span-2"><span class="w-3 h-2.5 rounded-xs bg-[#1e3a8a] inline-block"></span> &gt; 325 mm/bln (Tertinggi)</div>
          </div>
        </div>

        <div class="pb-1.5 border-b border-slate-100 space-y-1 text-[10px]">
          <div class="flex items-center justify-between gap-2">
            <span class="font-bold text-slate-600">Banjir / Kec. (P3 • proporsional)</span>
            <span class="inline-flex items-center gap-1.5 text-[9.5px] text-slate-600">
              <span class="inline-flex items-center gap-0.5"><i class="w-2 h-2 rounded-full bg-[#be123c]/55 border border-[#881337]"></i>1</span>
              <span class="inline-flex items-center gap-0.5"><i class="w-3 h-3 rounded-full bg-[#be123c]/55 border border-[#881337]"></i>5</span>
              <span class="inline-flex items-center gap-0.5"><i class="w-4 h-4 rounded-full bg-[#be123c]/55 border border-[#881337]"></i>10</span>
            </span>
          </div>
          <div>
            <span class="font-bold text-slate-600 block mb-0.5">Zona Kerawanan Banjir (P4)</span>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[9.5px]">
              <span class="inline-flex items-center gap-1"><i class="w-2.5 h-2 rounded-xs bg-[#ef4444]"></i> Bahaya (0–250m)</span>
              <span class="inline-flex items-center gap-1"><i class="w-2.5 h-2 rounded-xs bg-[#facc15]"></i> Sedang (250–500m)</span>
              <span class="inline-flex items-center gap-1"><i class="w-2.5 h-2 rounded-xs bg-[#22c55e]"></i> Aman (500–1000m)</span>
            </div>
          </div>
          <div>
            <span class="font-bold text-slate-600 block mb-0.5">Waktu Rute Evakuasi (P6 • menit)</span>
            <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-[9.5px]">
              <span class="inline-flex items-center gap-1"><i class="w-3 h-1 rounded-full bg-[#c084fc] border border-purple-400"></i> Cepat (≤8)</span>
              <span class="inline-flex items-center gap-1"><i class="w-3 h-1 rounded-full bg-[#9333ea]"></i> Sedang (8–12)</span>
              <span class="inline-flex items-center gap-1"><i class="w-3 h-1.5 rounded-full bg-[#4c1d95]"></i> Jauh (&gt;12)</span>
            </div>
          </div>
        </div>

        <div class="grid grid-cols-2 gap-x-3 gap-y-0.5 text-[9.5px]">
          <div class="flex items-center gap-1.5"><span class="px-1 bg-blue-600 text-white text-[8px] font-bold rounded">TES</span> Posko TES (P2)</div>
          <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500 inline-block border border-white shadow-xs"></span> Titik Awal (P2)</div>
          <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-rose-600 inline-block border border-white shadow-xs"></span> Titik Banjir (P4)</div>
          <div class="flex items-center gap-1.5"><span class="w-3.5 h-1 bg-cyan-400 border border-cyan-700 inline-block rounded"></span> Sungai (P2)</div>
          <div class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-400 border-2 border-amber-800 inline-block"></span> Laporan Pending</div>
          <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-red-600/60 border border-red-800 inline-block"></span> Kec. Siaga Banjir</div>
        </div>

        <div class="pt-1.5 border-t border-slate-200 text-[8.8px] leading-tight text-slate-500 space-y-0.5">
          <div><b class="text-[#0b2545]">Sumber:</b> BIG RBI 1:50.000 &bull; OSM &bull; BPBD (2022–2026) &bull; CHIRPS v3.0</div>
          <div><b class="text-[#0b2545]">CRS &amp; Periode:</b> WGS 84 (EPSG:4326) &bull; P5 <span id="legendaPeriodeAktif">2026-01 s.d. 2026-10</span></div>
        </div>
      </div>
    </details>
  </div>
</div>
@endsection
@push('scripts')
<script>
  const map = L.map('map', { zoomControl: true }).setView([-5.425, 105.265], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap | Smart-Way Bandar Lampung • BIG RBI • BPBD • CHIRPS v3.0'
  }).addTo(map);

  // Skala Grafis Metrik & Arah Utara (North Arrow)
  L.control.scale({ position: 'bottomright', metric: true, imperial: false, maxWidth: 150 }).addTo(map);
  const NorthArrowControl = L.Control.extend({
    options: { position: 'topleft' },
    onAdd: function () {
      const div = L.DomUtil.create('div', 'bg-white/95 backdrop-blur-sm border border-slate-300 rounded-xl shadow-md px-2 py-1.5 flex flex-col items-center justify-center select-none pointer-events-none');
      div.title = 'Arah Utara (North Arrow)';
      div.innerHTML = `
        <span class="text-[9px] font-extrabold text-[#0b2545] leading-none tracking-wider">U</span>
        <svg class="w-5 h-5 text-[#0b2545] my-0.5" viewBox="0 0 24 24" fill="none">
          <path d="M12 2L16.5 13L12 10.6L7.5 13L12 2Z" fill="#dc2626"/>
          <path d="M12 22L7.5 13L12 15.4L16.5 13L12 22Z" fill="#0b2545"/>
        </svg>
        <span class="text-[7.5px] font-bold text-slate-500 leading-none">UTARA</span>
      `;
      return div;
    }
  });
  new NorthArrowControl().addTo(map);

  // Custom Panes (Urutan tumpukan kartografi P1-P6 sama dengan WAY-SIGAP)
  function ensurePane(name, zIndex, nonInteractive = false) {
    if (!map.getPane(name)) {
      map.createPane(name);
    }
    const pane = map.getPane(name);
    pane.style.zIndex = zIndex;
    if (nonInteractive) pane.style.pointerEvents = 'none';
    return pane;
  }
  ensurePane('paneMaskKota', 390, true);
  ensurePane('paneBatasKecamatan', 402, false);
  ensurePane('paneChoropleth', 406, false);
  ensurePane('paneAlertBanjir', 408, true);
  ensurePane('paneZona', 410, true);
  ensurePane('paneJalanAtas', 460, true);
  ensurePane('paneSungai', 465, true);
  ensurePane('paneRute', 470, false);
  ensurePane('paneProporsional', 472, false);
  const canvasJalanRenderer = L.canvas({ pane: 'paneJalanAtas', padding: 0.5 });

  // Sinkronisasi ukuran peta otomatis
  const mapEl = document.getElementById('map');
  const syncMapSize = () => map.invalidateSize({ animate: false });
  if (typeof ResizeObserver !== 'undefined' && mapEl) {
    let resizeRaf = null;
    new ResizeObserver(() => {
      if (resizeRaf) cancelAnimationFrame(resizeRaf);
      resizeRaf = requestAnimationFrame(syncMapSize);
    }).observe(mapEl);
  }
  window.addEventListener('resize', () => { syncMapSize(); setTimeout(syncMapSize, 150); });
  setTimeout(syncMapSize, 150);

  // State Global Peta
  const layers = {};
  let kecamatanFeaturesCache = [];
  let lastBanjirRawFeatures = null;
  let lastLabelPeriodeBanjir = 'Semua Tahun (2022–2026)';
  let rekapBanjirLive = {};
  let lastRekapKecNames = [];
  let activeAlertKecamatanSet = new Set();
  let daftarTES = [];
  let tesMarkerById = {};
  let highlight = null;
  let simMarker = null;
  let simRoute = null;
  let modeKlikPeta = false;

  // State Curah Hujan CHIRPS v3.0
  let periodesCH = [];
  let indexPeriodeCH = 0;
  let timerPlayCH = null;
  let lastCurahHujanData = null;
  let batasKelasCH = [100, 175, 250, 325];
  const PALET_CH = ['#dbeafe', '#93c5fd', '#3b82f6', '#1d4ed8', '#1e3a8a'];

  function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }
  function normKey(s) {
    return String(s || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
  }

  function setTab(t) {
    document.getElementById('panelLayer').classList.toggle('hidden', t !== 'layer');
    document.getElementById('panelDss').classList.toggle('hidden', t !== 'dss');
    document.getElementById('tabLayer').className = 'tab-btn flex-1 rounded-lg px-2 py-2 text-xs font-bold transition ' + (t === 'layer' ? 'bg-white text-[#0b2545] shadow-xs' : 'text-slate-600 hover:text-slate-900');
    document.getElementById('tabDss').className = 'tab-btn flex-1 rounded-lg px-2 py-2 text-xs font-bold transition ' + (t === 'dss' ? 'bg-white text-[#0b2545] shadow-xs' : 'text-slate-600 hover:text-slate-900');
    setTimeout(syncMapSize, 50);
  }

  function togglePetaSidebar() {
    const sb = document.getElementById('petaSidebar');
    const ic = document.getElementById('iconToggleSidebar');
    sb.classList.toggle('hidden');
    ic.classList.toggle('rotate-180');
    requestAnimationFrame(syncMapSize);
    setTimeout(syncMapSize, 120);
  }

  function resetPetaView() {
    syncMapSize();
    map.setView([-5.425, 105.265], 12);
  }

  function setModeKlikPeta(aktif) {
    modeKlikPeta = !!aktif;
    map.getContainer().classList.toggle('mode-pilih-titik', modeKlikPeta);
    map.getContainer().style.cursor = modeKlikPeta ? 'crosshair' : '';
    const banner = document.getElementById('bannerModeKlik');
    if (banner) banner.classList.toggle('hidden', !modeKlikPeta);
    if (modeKlikPeta) {
      map.closePopup();
      tampilToast('Klik lokasi Anda pada peta untuk mencari rute evakuasi terdekat', 'info');
    }
  }

  function setJumlahOrang(n) {
    const inp = document.getElementById('jumlahOrang');
    if (inp) inp.value = n;
    muatRekomendasi(false);
  }

  // Helper Geometri & Gaya Spasial (Selaras WAY-SIGAP)
  function infoZona(p) {
    const s = String(p?.kelas_rawan || JSON.stringify(p || {})).toLowerCase();
    if (s.includes('tinggi') || s.includes('bahaya') || s.includes('merah') || s.includes('0-250') || s.includes('0 - 250')) {
      return { fillColor: '#ef4444', color: '#b91c1c', label: 'Zona Bahaya (0–250 m)', order: 3 };
    }
    if (s.includes('sedang') || s.includes('kuning') || s.includes('250-500') || s.includes('250 - 500')) {
      return { fillColor: '#facc15', color: '#ca8a04', label: 'Zona Sedang (250–500 m)', order: 2 };
    }
    return { fillColor: '#22c55e', color: '#15803d', label: 'Zona Aman (500–1000 m)', order: 1 };
  }

  function styleRuteWaktu(waktuMenit) {
    const w = parseFloat(waktuMenit ?? 0);
    if (w <= 8) return { color: '#c084fc', weight: 3.6, kelas: 'Cepat (≤ 8 mnt)', badge: 'bg-purple-100 text-purple-800' };
    if (w <= 12) return { color: '#9333ea', weight: 4.4, kelas: 'Sedang (8–12 mnt)', badge: 'bg-purple-200 text-purple-900' };
    return { color: '#4c1d95', weight: 5.2, kelas: 'Jauh (> 12 mnt)', badge: 'bg-purple-900 text-white' };
  }

  function hitungCentroidRing(ring) {
    if (!ring || ring.length < 3) return null;
    let area2 = 0, cx = 0, cy = 0;
    for (let i = 0; i < ring.length - 1; i++) {
      const [x0, y0] = ring[i];
      const [x1, y1] = ring[i + 1];
      const cross = x0 * y1 - x1 * y0;
      area2 += cross;
      cx += (x0 + x1) * cross;
      cy += (y0 + y1) * cross;
    }
    if (Math.abs(area2) > 1e-12) {
      return { lat: cy / (3 * area2), lng: cx / (3 * area2), area: Math.abs(area2) / 2 };
    }
    let sx = 0, sy = 0;
    ring.forEach(([x, y]) => { sx += x; sy += y; });
    return { lat: sy / ring.length, lng: sx / ring.length, area: 0 };
  }

  function hitungCentroidPoligon(geom) {
    if (!geom) return null;
    if (geom.type === 'Polygon') return hitungCentroidRing(geom.coordinates?.[0]);
    if (geom.type === 'MultiPolygon') {
      let best = null;
      (geom.coordinates || []).forEach(poly => {
        const c = hitungCentroidRing(poly?.[0]);
        if (c && (!best || c.area > best.area)) best = c;
      });
      return best;
    }
    return null;
  }

  function titikDalamRing(lng, lat, ring) {
    let inside = false;
    for (let i = 0, j = ring.length - 1; i < ring.length; j = i++) {
      const xi = ring[i][0], yi = ring[i][1];
      const xj = ring[j][0], yj = ring[j][1];
      const intersect = ((yi > lat) !== (yj > lat)) && (lng < (xj - xi) * (lat - yi) / ((yj - yi) || 1e-12) + xi);
      if (intersect) inside = !inside;
    }
    return inside;
  }

  function cariKecamatanDariKoordinat(lng, lat) {
    for (const f of kecamatanFeaturesCache) {
      const g = f.geometry;
      const nama = f.properties?.nama_kecamatan;
      if (!g || !nama) continue;
      if (g.type === 'Polygon' && titikDalamRing(lng, lat, g.coordinates[0])) return nama;
      if (g.type === 'MultiPolygon') {
        for (const poly of g.coordinates) {
          if (titikDalamRing(lng, lat, poly[0])) return nama;
        }
      }
    }
    return null;
  }

  function geometriMemuatKoordinat(geometry, lng, lat) {
    if (!geometry) return false;
    const polygonContains = polygon => {
      const [outerRing, ...holes] = polygon || [];
      return Boolean(outerRing && titikDalamRing(lng, lat, outerRing) && !holes.some(ring => titikDalamRing(lng, lat, ring)));
    };
    if (geometry.type === 'Polygon') return polygonContains(geometry.coordinates);
    if (geometry.type === 'MultiPolygon') return geometry.coordinates.some(polygonContains);
    return false;
  }

  function pilihTitikAwalKecamatan(feature, latlng) {
    const titikAwal = (layers.titikAwal?.getLayers() || []).map(layer => ({
      layer,
      latlng: layer.getLatLng()
    }));
    if (!titikAwal.length) {
      tampilToast('Data titik awal evakuasi belum termuat.', 'error');
      return;
    }

    const titikDalamKecamatan = titikAwal.filter(titik => geometriMemuatKoordinat(feature.geometry, titik.latlng.lng, titik.latlng.lat));
    const kandidat = titikDalamKecamatan.length ? titikDalamKecamatan : titikAwal;
    kandidat.sort((a, b) => a.latlng.distanceTo(latlng) - b.latlng.distanceTo(latlng));

    const selectAwal = document.getElementById('selectAwal');
    selectAwal.value = String(kandidat[0].layer.feature.properties.id);
    setTab('dss');
    muatRekomendasi(true);
  }

  function tampilkanDetailWilayah(p, modeCH = false) {
    const kn = normKey(p.nama_kecamatan);
    const jmlBanjir = rekapBanjirLive[kn] ?? p.jml_titik_banjir ?? 0;
    document.getElementById('infoWilayahKosong')?.classList.add('hidden');
    const box = document.getElementById('infoWilayahIsi');
    if (!box) return;
    box.classList.remove('hidden');
    const risiko = p.tingkat_risiko_wilayah || 'Rendah';
    const badge = risiko === 'Tinggi' ? 'bg-rose-100 text-rose-700' : (risiko === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700');
    const leftCard = modeCH
      ? `<div class="bg-slate-50 p-2 rounded-lg border border-slate-200"><span class="text-[10px] text-slate-500 block">Curah Hujan (${escHtml(p.periode)})</span><b class="text-sm text-blue-700">${escHtml(p.curah_hujan_mm)} mm/bln</b></div>`
      : `<div class="bg-slate-50 p-2 rounded-lg border border-slate-200"><span class="text-[10px] text-slate-500 block">Luas Wilayah</span><b class="text-sm text-slate-800">${escHtml(p.luas_km2 ?? '-')} km²</b></div>`;
    box.innerHTML = `
      <div class="flex items-center justify-between border-b border-slate-100 pb-2">
        <span class="font-extrabold text-sm text-[#0b2545]">Kec. ${escHtml(p.nama_kecamatan)}</span>
        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge}">Risiko ${escHtml(risiko)}</span>
      </div>
      <div class="grid grid-cols-2 gap-2 pt-1">
        ${leftCard}
        <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
          <span class="text-[10px] text-slate-500 block">Kejadian Banjir</span>
          <b class="text-sm text-rose-600">${jmlBanjir} Titik</b>
        </div>
      </div>
      ${modeCH ? `<div class="text-[10px] text-slate-500 pt-1">Kelas: <b>${escHtml(p.kelas_hujan || '-')}</b> • ${escHtml(p.keterangan || '')}</div>` : ''}
    `;
  }

  // Highlight poligon kecamatan saat koroplet CHIRPS mati / filter tahun aktif
  function highlightPoligonKecamatan(daftarNamaKec, highlightFilterAktif = false) {
    if (!layers.kecamatan) return;
    const choroplethAktif = document.getElementById('chkLayerCurahHujan')?.checked && layers.curahHujan && map.hasLayer(layers.curahHujan);
    if (map.getPane('paneBatasKecamatan')) {
      map.getPane('paneBatasKecamatan').style.pointerEvents = choroplethAktif ? 'none' : 'auto';
    }
    const setTerdampak = new Set((daftarNamaKec || []).map(normKey));
    layers.kecamatan.eachLayer(l => {
      const nama = normKey(l.feature?.properties?.nama_kecamatan || '');
      if (choroplethAktif) {
        l.setStyle({
          color: (highlightFilterAktif && setTerdampak.has(nama)) ? '#e11d48' : (setTerdampak.has(nama) ? '#0f172a' : '#475569'),
          weight: (highlightFilterAktif && setTerdampak.has(nama)) ? 2.8 : (setTerdampak.has(nama) ? 1.5 : 1.0),
          dashArray: (highlightFilterAktif && setTerdampak.has(nama)) ? '5,4' : null,
          fillColor: '#ffffff',
          fillOpacity: 0
        });
      } else if (setTerdampak.has(nama)) {
        l.setStyle({
          color: '#be123c',
          weight: 2.6,
          dashArray: null,
          fillColor: '#f43f5e',
          fillOpacity: 0.42
        });
      } else {
        l.setStyle({
          color: '#64748b',
          weight: 1.2,
          dashArray: null,
          fillColor: '#cbd5e1',
          fillOpacity: 0.08
        });
      }
    });
  }

  // Overlay Merah Siaga untuk Kecamatan dengan Laporan Banjir Warga Terverifikasi
  function bangunLayerDaerahBanjirAktif() {
    if (layers.daerahBanjirAktif) {
      map.removeLayer(layers.daerahBanjirAktif);
      layers.daerahBanjirAktif = null;
    }
    if (!kecamatanFeaturesCache.length || activeAlertKecamatanSet.size === 0) return;
    const matched = kecamatanFeaturesCache.filter(f => activeAlertKecamatanSet.has(normKey(f.properties?.nama_kecamatan)));
    if (!matched.length) return;
    layers.daerahBanjirAktif = L.geoJSON({ type: 'FeatureCollection', features: matched }, {
      pane: 'paneAlertBanjir',
      interactive: false,
      style: { color: '#991b1b', weight: 3.2, opacity: 0.98, fillColor: '#ef4444', fillOpacity: 0.56 }
    }).addTo(map);
  }

  // Layer 5: Simbol Proporsional Banjir / Kecamatan (P3)
  function bangunLayerProporsional() {
    if (!kecamatanFeaturesCache.length || !lastBanjirRawFeatures) return;
    if (layers.proporsional) {
      map.removeLayer(layers.proporsional);
      layers.proporsional = null;
    }
    const counts = {};
    lastBanjirRawFeatures.forEach(f => {
      let k = f.properties?.kecamatan;
      if (!k || k === '-' || k === 'Bandar Lampung' || k === 'Wilayah Bandar Lampung') {
        const coords = f.geometry?.coordinates;
        if (coords && coords.length >= 2) k = cariKecamatanDariKoordinat(coords[0], coords[1]) || k;
      }
      const kn = normKey(k);
      if (kn) counts[kn] = (counts[kn] || 0) + 1;
    });

    const items = [];
    kecamatanFeaturesCache.forEach(f => {
      const nama = f.properties?.nama_kecamatan || '';
      const jml = counts[normKey(nama)] || 0;
      if (jml <= 0) return;
      const c = hitungCentroidPoligon(f.geometry);
      if (!c) return;
      items.push({
        nama,
        jml,
        luas: f.properties?.luas_km2 ?? '-',
        risiko: f.properties?.tingkat_risiko_wilayah ?? '-',
        lat: c.lat,
        lng: c.lng
      });
    });

    items.sort((a, b) => b.jml - a.jml);
    const markers = items.map(it => {
      const radius = Number((5.6 * Math.sqrt(it.jml)).toFixed(2));
      const cm = L.circleMarker([it.lat, it.lng], {
        pane: 'paneProporsional',
        radius,
        fillColor: '#be123c',
        color: '#881337',
        weight: 1.8,
        opacity: 0.95,
        fillOpacity: 0.42
      });
      cm.bindTooltip(`<b>Kec. ${escHtml(it.nama)}</b><br><span class="text-rose-700 font-bold">${it.jml} kejadian banjir</span> <span class="text-[10px] text-slate-500">(Proporsional P3)</span>`, { sticky: true });
      cm.bindPopup(`
        <div class="text-xs space-y-1 min-w-[195px]">
          <div class="font-extrabold text-sm text-[#0b2545]">Kec. ${escHtml(it.nama)}</div>
          <div>Jumlah Kejadian (${escHtml(lastLabelPeriodeBanjir)}): <b class="text-rose-700">${it.jml} kejadian</b></div>
          <div>Luas Wilayah: <b>${escHtml(it.luas)} km²</b> • Risiko: <b>${escHtml(it.risiko)}</b></div>
          <div class="text-[10px] text-slate-500 pt-1 border-t border-slate-100">Simbol proporsional tanpa kelas (P3): luas lingkaran sebanding dengan jumlah kejadian banjir.</div>
        </div>
      `);
      return cm;
    });

    layers.proporsional = L.featureGroup(markers);
    if (document.getElementById('chkLayerProporsional')?.checked !== false) {
      layers.proporsional.addTo(map);
    }
  }

  // Layer 1: Curah Hujan CHIRPS v3.0 (P5)
  function hitungBatasCH(data) {
    const modeSkala = document.getElementById('modeSkalaCH')?.value || 'kuantil';
    if (modeSkala === 'tetap') return [100, 175, 250, 325];
    const vals = (data?.features || []).map(f => Number(f.properties?.curah_hujan_mm || 0)).sort((a, b) => a - b);
    if (vals.length < 5) return [100, 175, 250, 325];
    const idx = p => vals[Math.min(vals.length - 1, Math.floor(p * vals.length))];
    const b1 = Number(idx(0.2).toFixed(1));
    const b2 = Number(idx(0.4).toFixed(1));
    const b3 = Number(idx(0.6).toFixed(1));
    const b4 = Number(idx(0.8).toFixed(1));
    if (b1 === b4) {
      const mn = vals[0], mx = vals[vals.length - 1], step = (mx - mn) / 5 || 1;
      return [
        Number((mn + step).toFixed(1)),
        Number((mn + 2 * step).toFixed(1)),
        Number((mn + 3 * step).toFixed(1)),
        Number((mn + 4 * step).toFixed(1)),
      ];
    }
    return [b1, b2, b3, b4];
  }

  function warnaCurahHujan(mm, breaks = batasKelasCH) {
    if (mm >= breaks[3]) return PALET_CH[4];
    if (mm >= breaks[2]) return PALET_CH[3];
    if (mm >= breaks[1]) return PALET_CH[2];
    if (mm >= breaks[0]) return PALET_CH[1];
    return PALET_CH[0];
  }

  function perbaruiLegendaCH(breaks, data) {
    const box = document.getElementById('legendaCHItems');
    if (!box) return;
    const vals = (data?.features || []).map(f => Number(f.properties?.curah_hujan_mm || 0));
    const mn = vals.length ? Math.min(...vals).toFixed(1) : '0';
    const mx = vals.length ? Math.max(...vals).toFixed(1) : '0';
    const modeSkala = document.getElementById('modeSkalaCH')?.value || 'kuantil';
    const prefixMin = modeSkala === 'tetap' ? '&lt; ' : `${mn} – `;
    const suffixMax = modeSkala === 'tetap' ? `&gt; ${breaks[3]}` : `${breaks[3]} – ${mx}`;
    box.innerHTML = `
      <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#dbeafe] border border-slate-300 inline-block"></span> ${prefixMin}${breaks[0]}</div>
      <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#93c5fd] inline-block"></span> ${breaks[0]} – ${breaks[1]}</div>
      <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#3b82f6] inline-block"></span> ${breaks[1]} – ${breaks[2]}</div>
      <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#1d4ed8] inline-block"></span> ${breaks[2]} – ${breaks[3]}</div>
      <div class="flex items-center gap-1.5 col-span-2"><span class="w-3 h-2.5 rounded-xs bg-[#1e3a8a] inline-block"></span> ${suffixMax} mm/bln (Tertinggi)</div>
    `;
  }

  function ubahOpasitasCH(val) {
    if (layers.curahHujan) {
      layers.curahHujan.setStyle({ fillOpacity: Number(val) / 100 });
    }
  }

  function ubahOpasitasZona(val) {
    if (layers.zona) {
      layers.zona.setStyle({ fillOpacity: Number(val) / 100 });
    }
  }

  function renderUlangSkalaCH() {
    if (!lastCurahHujanData || !layers.curahHujan) return;
    batasKelasCH = hitungBatasCH(lastCurahHujanData);
    perbaruiLegendaCH(batasKelasCH, lastCurahHujanData);
    const opasitas = (parseInt(document.getElementById('sliderOpasitasCH')?.value || '72', 10)) / 100;
    const showBatasKec = document.getElementById('chkLayerKecamatan')?.checked !== false;
    layers.curahHujan.setStyle(f => ({
      color: showBatasKec ? '#0f172a' : 'transparent',
      weight: showBatasKec ? 1.2 : 0,
      fillColor: warnaCurahHujan(Number(f.properties?.curah_hujan_mm || 0), batasKelasCH),
      fillOpacity: opasitas
    }));
  }

  async function muatCurahHujan(periodeDipilih = null) {
    try {
      const url = periodeDipilih ? `/api/curah-hujan?periode=${encodeURIComponent(periodeDipilih)}` : '/api/curah-hujan';
      const data = await fetchJsonSafe(url);
      lastCurahHujanData = data;
      batasKelasCH = hitungBatasCH(data);
      perbaruiLegendaCH(batasKelasCH, data);

      periodesCH = data.periodes || [];
      const periodeAktif = data.periode || (periodesCH.length ? periodesCH[periodesCH.length - 1] : '2026-10');
      indexPeriodeCH = Math.max(0, periodesCH.indexOf(periodeAktif));

      const slider = document.getElementById('sliderPeriodeCH');
      if (slider && periodesCH.length > 0) {
        slider.min = 0;
        slider.max = periodesCH.length - 1;
        slider.value = indexPeriodeCH;
        document.getElementById('labelAwalPeriodeCH').textContent = periodesCH[0];
        document.getElementById('labelAkhirPeriodeCH').textContent = periodesCH[periodesCH.length - 1];
      }
      document.getElementById('labelPeriodeCH').textContent = periodeAktif;
      const elLegPer = document.getElementById('legendaPeriodeAktif');
      if (elLegPer && periodesCH.length > 0) {
        elLegPer.textContent = `${periodesCH[0]} s.d. ${periodesCH[periodesCH.length - 1]} (Aktif: ${periodeAktif})`;
      }
      const minMm = data.summary?.min_mm ?? '-';
      const maxMm = data.summary?.max_mm ?? '-';
      const avgMm = data.summary?.avg_mm ?? '-';
      document.getElementById('statRataCH').textContent = `Rata: ${avgMm} (${minMm}–${maxMm} mm)`;

      const ket = data.summary?.keterangan || 'Data Asli CHIRPS v3.0';
      const isSimulasi = ket.toUpperCase().includes('SIMULASI');
      const badgeStatus = document.getElementById('badgeStatusCH');
      badgeStatus.textContent = isSimulasi ? 'SIMULASI' : 'Data Asli';
      badgeStatus.className = isSimulasi
        ? 'px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300 text-[9px] font-extrabold uppercase'
        : 'px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-extrabold uppercase';

      if (layers.curahHujan) map.removeLayer(layers.curahHujan);
      const opasitas = (parseInt(document.getElementById('sliderOpasitasCH')?.value || '72', 10)) / 100;
      const showBatasKec = document.getElementById('chkLayerKecamatan')?.checked !== false;

      layers.curahHujan = L.geoJSON(data, {
        pane: 'paneChoropleth',
        style: f => ({
          color: showBatasKec ? '#0f172a' : 'transparent',
          weight: showBatasKec ? 1.2 : 0,
          fillColor: warnaCurahHujan(Number(f.properties?.curah_hujan_mm || 0), batasKelasCH),
          fillOpacity: opasitas
        }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          const simBadge = String(p.keterangan || '').toUpperCase().includes('SIMULASI')
            ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">SIMULASI</span>'
            : '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-bold">Data Asli</span>';
          l.bindTooltip(`<b>Kec. ${escHtml(p.nama_kecamatan)}</b><br>${escHtml(p.curah_hujan_mm)} mm/bln (${escHtml(p.periode)})`, { sticky: true });
          l.bindPopup(`
            <div class="text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <b class="text-sm text-[#0b2545]">Kec. ${escHtml(p.nama_kecamatan)}</b>
                ${simBadge}
              </div>
              <div>Periode: <b>${escHtml(p.periode)}</b></div>
              <div>Curah Hujan: <b class="text-blue-700">${escHtml(p.curah_hujan_mm)} mm/bulan</b></div>
              <div>Kelas: <b>${escHtml(p.kelas_hujan)}</b></div>
              <div>Risiko Historis: <b>${escHtml(p.tingkat_risiko_wilayah)}</b> (${escHtml(p.jml_titik_banjir)} titik)</div>
            </div>
          `);
          l.on('click', () => {
            if (modeKlikPeta) return;
            tampilkanDetailWilayah(p, true);
          });
        }
      });

      if (document.getElementById('chkLayerCurahHujan')?.checked !== false) {
        layers.curahHujan.addTo(map);
      }
      const thnAktif = document.getElementById('tahunFilter')?.value || 'all';
      highlightPoligonKecamatan(lastRekapKecNames, thnAktif !== 'all');
    } catch (e) {
      console.warn('Gagal memuat curah hujan CHIRPS:', e);
    }
  }

  function toggleCurahHujanLayer(aktif) {
    if (layers.curahHujan) {
      aktif ? layers.curahHujan.addTo(map) : map.removeLayer(layers.curahHujan);
    } else if (aktif) {
      muatCurahHujan();
    }
    const panelSlider = document.getElementById('panelTimeSliderCH');
    if (panelSlider) panelSlider.classList.toggle('opacity-55', !aktif);
    const thnAktif = document.getElementById('tahunFilter')?.value || 'all';
    highlightPoligonKecamatan(lastRekapKecNames, thnAktif !== 'all');
  }

  function onSliderCurahHujan(val) {
    const idx = parseInt(val, 10);
    if (periodesCH[idx]) muatCurahHujan(periodesCH[idx]);
  }

  function togglePlayCH() {
    const iconPlay = document.getElementById('iconPlayCH');
    const iconPause = document.getElementById('iconPauseCH');
    if (timerPlayCH) {
      clearInterval(timerPlayCH);
      timerPlayCH = null;
      iconPlay.classList.remove('hidden');
      iconPause.classList.add('hidden');
      return;
    }
    if (!periodesCH.length) return;
    iconPlay.classList.add('hidden');
    iconPause.classList.remove('hidden');
    timerPlayCH = setInterval(() => {
      indexPeriodeCH = (indexPeriodeCH + 1) % periodesCH.length;
      muatCurahHujan(periodesCH[indexPeriodeCH]);
    }, 1300);
  }

  // Toggle Layer Umum (Semua 9 layer non-CHIRPS)
  function toggleLayer(k, v) {
    if (k === 'kecamatan') {
      if (layers.kecamatan) v ? layers.kecamatan.addTo(map) : map.removeLayer(layers.kecamatan);
      if (layers.kecamatanOutline) v ? layers.kecamatanOutline.addTo(map) : map.removeLayer(layers.kecamatanOutline);
      if (layers.curahHujan) {
        layers.curahHujan.setStyle({ weight: v ? 1.2 : 0, color: v ? '#0f172a' : 'transparent' });
      }
      return;
    }
    if (!layers[k]) return;
    v ? layers[k].addTo(map) : map.removeLayer(layers[k]);
    if (layers.sungai && map.hasLayer(layers.sungai) && layers.sungai.bringToFront) layers.sungai.bringToFront();
    if (layers.rute && map.hasLayer(layers.rute) && layers.rute.bringToFront) layers.rute.bringToFront();
    if (layers.titikAwal && map.hasLayer(layers.titikAwal) && layers.titikAwal.bringToFront) layers.titikAwal.bringToFront();
    if (layers.proporsional && map.hasLayer(layers.proporsional) && layers.proporsional.bringToFront) layers.proporsional.bringToFront();
  }

  // Muat Batas 20 Kecamatan terlebih dahulu agar cache poligon siap untuk Proporsional (P3) & deteksi kecamatan banjir
  async function muatKecamatan() {
    try {
      const kec = await fetchJsonSafe('/api/layers/kecamatan');
      kecamatanFeaturesCache = kec?.features || [];
      document.getElementById('cntKecamatan').textContent = kecamatanFeaturesCache.length;

      layers.kecamatan = L.geoJSON(kec, {
        pane: 'paneBatasKecamatan',
        style: f => ({
          color: '#334155',
          weight: 1.4,
          fillColor: f.properties?.tingkat_risiko_wilayah === 'Tinggi' ? '#fecaca' : '#e2e8f0',
          fillOpacity: 0.18
        }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          l.bindTooltip(`<b>Kec. ${escHtml(p.nama_kecamatan)}</b>`, { sticky: true });
          l.bindPopup(`<div class="text-xs space-y-1"><b class="text-sm text-[#0b2545]">Kec. ${escHtml(p.nama_kecamatan)}</b><div>Luas Wilayah: <b>${escHtml(p.luas_km2)} km²</b></div><div>Tingkat Risiko: <b>${escHtml(p.tingkat_risiko_wilayah)}</b></div></div>`);
          l.on('click', (e) => {
            if (modeKlikPeta) return;
            tampilkanDetailWilayah(p, false);
            pilihTitikAwalKecamatan(f, e.latlng);
          });
        }
      });
      if (document.getElementById('chkLayerKecamatan')?.checked !== false) {
        layers.kecamatan.addTo(map);
      }

      if (kecamatanFeaturesCache.length) {
        layers.kecamatanOutline = L.geoJSON(kec, {
          pane: 'paneJalanAtas',
          renderer: canvasJalanRenderer,
          interactive: false,
          style: { color: '#0f172a', weight: 2.0, opacity: 0.85, fillOpacity: 0 }
        });
        if (document.getElementById('chkLayerKecamatan')?.checked !== false) {
          layers.kecamatanOutline.addTo(map);
        }

        const worldRing = [[-180, -90], [180, -90], [180, 90], [-180, 90], [-180, -90]];
        const holes = [];
        kecamatanFeaturesCache.forEach(f => {
          const g = f.geometry;
          if (!g) return;
          if (g.type === 'Polygon') holes.push(g.coordinates[0]);
          else if (g.type === 'MultiPolygon') g.coordinates.forEach(p => holes.push(p[0]));
        });
        if (holes.length > 0) {
          L.geoJSON({ type: 'Feature', geometry: { type: 'Polygon', coordinates: [worldRing, ...holes] } }, {
            pane: 'paneMaskKota',
            interactive: false,
            style: { color: 'transparent', fillColor: '#0f172a', fillOpacity: 0.25 }
          }).addTo(map);
        }
      }
    } catch (e) { console.warn('Gagal muat kecamatan:', e); }
  }

  // Muat Layer Spasial Lainnya (13 Titik Awal, Jalur Evakuasi Utama, Zona Kerawanan, Sungai, Jalan)
  async function initStaticAndSpatialLayers() {

    // 4. 13 Titik Awal Evakuasi (P2)
    try {
      const awal = await fetchJsonSafe('/api/layers/titik-awal');
      const sel = document.getElementById('selectAwal');
      sel.innerHTML = '<option value="">-- Pilih Titik Awal Evakuasi --</option>';
      layers.titikAwal = L.geoJSON(awal, {
        pane: 'paneRute',
        pointToLayer: (_f, latlng) => L.circleMarker(latlng, { radius: 7, fillColor: '#f59e0b', color: '#ffffff', weight: 2.5, fillOpacity: 1 }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          l.bindTooltip(`Titik Awal: ${escHtml(p.nama_titik)}`, { sticky: true });
          l.bindPopup(`<b>Titik Awal: ${escHtml(p.nama_titik)}</b><br><span class="text-[11px] text-slate-600">Klik untuk menampilkan Top 3 alternatif Posko TES.</span>`);
          l.on('click', () => {
            if (modeKlikPeta) return;
            sel.value = p.id;
            setTab('dss');
            muatRekomendasi(true);
          });
          const opt = document.createElement('option');
          opt.value = p.id;
          opt.text = `${p.id}. ${p.nama_titik}`;
          sel.appendChild(opt);
        }
      });
      if (document.getElementById('chkLayerTitikAwal')?.checked !== false) {
        layers.titikAwal.addTo(map);
      }
      if ((awal.features || []).length > 0) {
        sel.value = awal.features[0].properties.id;
        muatRekomendasi(false);
      }
    } catch (e) { console.warn('Gagal muat titik awal:', e); }

    // 2. Jalur Evakuasi Utama (P6)
    try {
      const rute = await fetchJsonSafe('/api/layers/rute');
      const allRute = rute.features || [];
      document.getElementById('cntRute').textContent = allRute.length;
      const utama = { type: 'FeatureCollection', features: allRute.filter(x => x.properties?.peringkat_alternatif == 1) };
      const ruteCasing = L.geoJSON(utama, {
        pane: 'paneRute',
        interactive: false,
        style: f => {
          const st = styleRuteWaktu(f.properties?.waktu_menit);
          return { color: '#ffffff', weight: st.weight + 2.4, opacity: 0.85 };
        }
      });
      const ruteGaris = L.geoJSON(utama, {
        pane: 'paneRute',
        style: f => {
          const st = styleRuteWaktu(f.properties?.waktu_menit);
          return { color: st.color, weight: st.weight, opacity: 0.96 };
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const st = styleRuteWaktu(p.waktu_menit);
          l.bindTooltip(`<b>${escHtml(p.nama_asal)} → ${escHtml(p.tujuan_tes)}</b><br>${escHtml(p.jarak_km)} km • <b>${escHtml(p.waktu_menit)} mnt</b> (${st.kelas})`, { sticky: true });
          l.bindPopup(`
            <div class="text-xs space-y-1">
              <div class="font-extrabold text-[#0b2545] text-sm">${escHtml(p.nama_asal)} → ${escHtml(p.tujuan_tes)}</div>
              <div class="flex items-center gap-1.5 flex-wrap">
                <span>Jarak: <b>${escHtml(p.jarak_km)} km</b></span>
                <span>• Estimasi: <b>${escHtml(p.waktu_menit)} menit</b></span>
                <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${st.badge}">${st.kelas}</span>
              </div>
              <div>Lintas Zona Rawan: <b class="${p.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${escHtml(p.persen_lintas_zona_rawan)}%</b></div>
              <div class="text-[10px] text-slate-500">${escHtml(p.rekomendasi_kebijakan || 'Rute Evakuasi Utama (P6)')}</div>
            </div>
          `);
        }
      });
      layers.rute = L.featureGroup([ruteCasing, ruteGaris]);
      if (document.getElementById('chkLayerRute')?.checked !== false) {
        layers.rute.addTo(map);
      }
    } catch (e) { console.warn('Gagal muat rute evakuasi:', e); }

    // 7. Zona Kerawanan Banjir (P4)
    try {
      const zona = await fetchJsonSafe('/api/layers/zona');
      const sortedZona = {
        type: 'FeatureCollection',
        features: [...(zona.features || [])].sort((a, b) => infoZona(a.properties).order - infoZona(b.properties).order)
      };
      const opZona = (parseInt(document.getElementById('sliderOpasitasZona')?.value || '50', 10)) / 100;
      layers.zona = L.geoJSON(sortedZona, {
        pane: 'paneZona',
        interactive: false,
        style: f => {
          const iz = infoZona(f.properties);
          return { color: iz.color, weight: 0.65, fillColor: iz.fillColor, fillOpacity: opZona };
        }
      });
      if (document.getElementById('chkLayerZona')?.checked !== false) {
        layers.zona.addTo(map);
      }
    } catch (e) { console.warn('Gagal muat zona kerawanan:', e); }

    // 9. Jaringan Sungai (P2)
    try {
      const sungai = await fetchJsonSafe('/api/layers/sungai');
      layers.sungai = L.geoJSON(sungai, {
        pane: 'paneSungai',
        interactive: false,
        style: { color: '#0891b2', fillColor: '#22d3ee', weight: 2.6, opacity: 0.95, fillOpacity: 0.65 }
      });
      if (document.getElementById('chkLayerSungai')?.checked !== false) {
        layers.sungai.addTo(map);
      }
    } catch (e) { console.warn('Gagal muat sungai:', e); }

    // 8. Jaringan Jalan Kota (P1) — Canvas renderer cepat
    fetch('/dataset_postgres/02_jaringan_jalan.geojson')
      .then(r => r.ok ? r.json() : fetch('/api/layers/jalan').then(r2 => r2.ok ? r2.json() : null))
      .then(jalan => {
        if (!jalan || !jalan.features) return;
        layers.jalan = L.geoJSON(jalan, {
          pane: 'paneJalanAtas',
          renderer: canvasJalanRenderer,
          interactive: false,
          style: { color: '#334155', weight: 1.25, opacity: 0.78 }
        });
        if (document.getElementById('chkJalan')?.checked !== false) {
          layers.jalan.addTo(map);
        }
      })
      .catch(e => console.warn('Gagal muat jaringan jalan:', e));
  }

  // Layer 3: Posko TES Dinamis (P2)
  async function muatTES() {
    try {
      if (layers.tes) map.removeLayer(layers.tes);
      const data = await fetchJsonSafe('/api/layers/tes');
      daftarTES = [];
      tesMarkerById = {};
      document.getElementById('cntTES').textContent = (data.features || []).length;

      layers.tes = L.geoJSON(data, {
        pointToLayer: (f, latlng) => {
          const p = f.properties;
          daftarTES.push({
            id: p.id,
            nama: p.nama_tes,
            latlng,
            kapasitas_maks: p.kapasitas_maks,
            terisi_saat_ini: p.terisi_saat_ini,
            sisa_kapasitas: p.sisa_kapasitas,
            status_operasional: p.status_operasional,
            fasilitas: p.fasilitas
          });
          const penuh = (p.status_operasional !== 'Aktif' || p.sisa_kapasitas <= 0);
          const hampirPenuh = !penuh && (p.terisi_saat_ini / Math.max(1, p.kapasitas_maks)) >= 0.8;
          const warna = penuh ? '#dc2626' : (hampirPenuh ? '#d97706' : '#2563eb');
          const labelBadge = penuh ? 'TES PENUH' : `TES ${p.terisi_saat_ini}/${p.kapasitas_maks}`;
          const icon = L.divIcon({
            html: `<div style="background:${warna};color:white;border:2px solid white;border-radius:6px;padding:2px 6px;font-weight:800;font-size:9.5px;white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,0.42);">${labelBadge}</div>`,
            className: '',
            iconSize: [74, 22],
            iconAnchor: [37, 11]
          });
          const m = L.marker(latlng, { icon, zIndexOffset: 600 });
          tesMarkerById[p.id] = m;
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const pct = Math.min(100, Math.round((p.terisi_saat_ini / Math.max(1, p.kapasitas_maks)) * 100));
          const penuh = (p.status_operasional !== 'Aktif' || p.sisa_kapasitas <= 0);
          const barCol = penuh ? '#dc2626' : (pct >= 75 ? '#d97706' : '#059669');
          const log = p.status_logistik || {};
          const logBadges = ['makanan', 'air_bersih', 'selimut', 'obat_p3k'].map(k => {
            const v = log[k] || 'Tersedia';
            const cls = v === 'Habis' ? 'bg-red-600 text-white' : (v === 'Menipis' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800');
            return `<span class="px-1 py-0.5 rounded ${cls}">${k.replace('_', ' ')}: ${escHtml(v)}</span>`;
          }).join(' ');
          const fasilitasBadge = `${p.ramah_disabilitas ? '<span class="px-1 py-0.5 rounded bg-blue-100 text-blue-800">Ramah Disabilitas</span>' : ''} ${p.ada_tenaga_medis ? '<span class="px-1 py-0.5 rounded bg-cyan-100 text-cyan-800">Tenaga Medis</span>' : ''}`;
          const safeNama = String(p.nama_tes || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
          l.bindPopup(`
            <div class="text-xs min-w-[215px]">
              <b class="text-blue-700 text-sm">${escHtml(p.nama_tes)}</b><br>
              Status: <b style="color:${penuh ? '#dc2626' : '#059669'}">${escHtml(p.status_operasional)}</b> • Sisa: <b>${p.sisa_kapasitas} jiwa</b>
              <div style="margin:5px 0;background:#e2e8f0;height:6px;border-radius:99px;overflow:hidden;"><div style="width:${pct}%;height:100%;background:${barCol};"></div></div>
              <div class="text-[11px] text-slate-600">Terisi: <b>${p.terisi_saat_ini}/${p.kapasitas_maks} jiwa</b> (${pct}%)</div>
              <div class="text-[11px] text-slate-500 mt-0.5">Fasilitas: ${escHtml(p.fasilitas || '-')}</div>
              <div class="mt-1 flex flex-wrap gap-1 text-[9px]">${logBadges} ${fasilitasBadge}</div>
              ${p.kebutuhan_mendesak ? `<div class="mt-1 px-1.5 py-1 rounded bg-red-50 text-red-700 text-[10px]"><b>Kebutuhan mendesak:</b> ${escHtml(p.kebutuhan_mendesak)}</div>` : ''}
              <button type="button" onclick="pilihRute(${p.id}, '${safeNama}', ${p.sisa_kapasitas})" class="mt-2 w-full py-1.5 px-2 ${penuh ? 'bg-rose-600' : 'bg-emerald-600 hover:bg-emerald-700'} text-white rounded text-[11px] font-bold">
                ${penuh ? 'Posko Penuh' : 'Daftar Evakuasi ke Posko Ini'}
              </button>
            </div>
          `);
        }
      });
      if (document.getElementById('chkLayerTes')?.checked !== false) {
        layers.tes.addTo(map);
      }
    } catch (e) { console.warn('Gagal muat Posko TES:', e); }
  }

  // Layer 6: Titik Kejadian Banjir (P4) + sinkron Proporsional (P3) & Alert Kecamatan
  async function muatBanjir(fokusPeta = false) {
    try {
      if (layers.banjir) map.removeLayer(layers.banjir);
      const thn = document.getElementById('tahunFilter')?.value || 'all';
      const mod = document.getElementById('modeFilter')?.value || 'kumulatif';
      const data = await fetchJsonSafe(`/api/layers/banjir?tahun=${encodeURIComponent(thn)}&mode_tahun=${encodeURIComponent(mod)}`);

      const allFeatures = data.features || [];
      const verifiedFeatures = allFeatures.filter(f => (f.properties?.status_verifikasi || 'Terverifikasi') === 'Terverifikasi');
      const pendingFeatures = allFeatures.filter(f => f.properties?.status_verifikasi === 'Menunggu Verifikasi');
      document.getElementById('cntBanjir').textContent = verifiedFeatures.length;

      const rekapKec = {};
      const rekapNorm = {};
      const alertSet = new Set();

      allFeatures.forEach(f => {
        let k = f.properties?.kecamatan;
        if (!k || k === '-' || k === 'Bandar Lampung') {
          const coords = f.geometry?.coordinates;
          if (coords && coords.length >= 2) {
            k = cariKecamatanDariKoordinat(coords[0], coords[1]) || 'Wilayah Bandar Lampung';
            f.properties.kecamatan = k;
          }
        }
        const isPending = f.properties?.status_verifikasi === 'Menunggu Verifikasi';
        if (!isPending && k) {
          rekapKec[k] = (rekapKec[k] || 0) + 1;
          const kn = normKey(k);
          rekapNorm[kn] = (rekapNorm[kn] || 0) + 1;
          if (f.properties?.is_laporan_warga || String(f.properties?.keterangan || '').includes('[LAPORAN WARGA]')) {
            alertSet.add(kn);
          }
        }
      });

      activeAlertKecamatanSet = alertSet;
      bangunLayerDaerahBanjirAktif();

      if (thn === 'all') rekapBanjirLive = rekapNorm;
      lastRekapKecNames = Object.keys(rekapKec);
      highlightPoligonKecamatan(lastRekapKecNames, thn !== 'all' || fokusPeta);

      const labelPeriode = thn === 'all' ? 'Semua Tahun (2022–2026)' : (mod === 'kumulatif' ? `Tahun 2022 s.d. ${thn}` : `Khusus Tahun ${thn}`);
      lastBanjirRawFeatures = verifiedFeatures;
      lastLabelPeriodeBanjir = labelPeriode;
      bangunLayerProporsional();

      const boxRekap = document.getElementById('ringkasanWilayahHistoris');
      if (boxRekap) {
        const entries = Object.entries(rekapKec).sort((a, b) => b[1] - a[1]);
        const pendingInfo = pendingFeatures.length ? ` <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]">+${pendingFeatures.length} Pending</span>` : '';
        boxRekap.innerHTML = `<div class="font-bold text-rose-800 mb-1.5">${escHtml(labelPeriode)}: ${verifiedFeatures.length} Titik di ${entries.length} Wilayah${pendingInfo}</div>` +
          (entries.length
            ? entries.map(([k, jml]) => `<span class="inline-block bg-rose-50 border border-rose-200 text-rose-900 px-1.5 py-0.5 rounded mr-1 mb-1 font-medium">${escHtml(k)} (${jml})</span>`).join('')
            : '<span class="text-slate-400">Tidak ada kejadian tercatat pada periode ini.</span>');
      }

      layers.banjir = L.geoJSON(data, {
        pointToLayer: (f, latlng) => {
          const p = f.properties;
          const isPending = p.status_verifikasi === 'Menunggu Verifikasi';
          const isWargaVerif = !isPending && (p.is_laporan_warga || String(p.keterangan || '').includes('[LAPORAN WARGA]'));
          const htmlIcon = isPending
            ? '<div class="marker-pending-banjir" style="background:#f59e0b;color:#fff;width:20px;height:20px;border-radius:50%;border:2px solid #78350f;font-weight:900;font-size:11px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 8px rgba(0,0,0,0.5);">!</div>'
            : (isWargaVerif
              ? '<div style="background:#dc2626;color:#fff;width:18px;height:18px;border-radius:50%;border:2.5px solid #ffffff;font-weight:900;font-size:10px;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 3px rgba(220,38,38,0.45);">!</div>'
              : '<div style="background:#e11d48;width:12px;height:12px;border-radius:50%;border:2px solid white;box-shadow:0 1px 5px rgba(0,0,0,0.55);"></div>');
          const sz = isPending ? 20 : (isWargaVerif ? 18 : 12);
          const icon = L.divIcon({ html: htmlIcon, className: '', iconSize: [sz, sz], iconAnchor: [sz / 2, sz / 2] });
          return L.marker(latlng, { icon, zIndexOffset: isPending || isWargaVerif ? 650 : 500 });
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const isPending = p.status_verifikasi === 'Menunggu Verifikasi';
          const isWargaVerif = !isPending && (p.is_laporan_warga || String(p.keterangan || '').includes('[LAPORAN WARGA]'));
          const ketClean = String(p.keterangan || '').replace('[LAPORAN WARGA] ', '');
          const statusBadge = isPending
            ? '<span class="px-1.5 py-0.5 bg-amber-100 text-amber-800 rounded text-[10px] font-bold">Menunggu Verifikasi Admin</span>'
            : (isWargaVerif
              ? '<span class="px-1.5 py-0.5 bg-red-600 text-white rounded text-[10px] font-bold">Terverifikasi • Siaga</span>'
              : `<span class="px-1.5 py-0.5 bg-rose-100 text-rose-800 rounded text-[10px] font-bold">Tahun ${escHtml(p.tahun_kejadian)}</span>`);
          const pendingNotice = isPending
            ? '<div class="mt-1.5 px-2 py-1 rounded bg-amber-50 border border-amber-200 text-[10px] text-amber-900">Verifikasi resmi dilakukan oleh Admin BPBD melalui Portal Admin.</div>'
            : '';
          l.bindPopup(`
            <div class="text-xs min-w-[200px] space-y-0.5">
              <div class="flex items-center justify-between gap-1.5 flex-wrap">
                <b class="${isPending ? 'text-amber-700' : 'text-rose-600'} text-sm">${escHtml(p.nama_lokasi)}</b>
                ${statusBadge}
              </div>
              <div>Kecamatan: <b>${escHtml(p.kecamatan || '-')}</b></div>
              <div>Tinggi Air: <b>${escHtml(p.tinggi_air_cm ?? 40)} cm</b></div>
              <div>Kode Tiket: <b>${escHtml(p.kode_tiket || '-')}</b></div>
              <div class="text-slate-600">${escHtml(ketClean)}</div>
              ${pendingNotice}
            </div>
          `);
        }
      });

      if (document.getElementById('chkLayerBanjir')?.checked !== false) {
        layers.banjir.addTo(map);
      }
      if (fokusPeta && verifiedFeatures.length > 0 && layers.banjir.getBounds().isValid()) {
        map.fitBounds(layers.banjir.getBounds(), { padding: [70, 70], maxZoom: 13 });
      }
    } catch (e) { console.warn('Gagal muat titik banjir:', e); }
  }

  function resetFilterBanjir() {
    document.getElementById('tahunFilter').value = 'all';
    document.getElementById('modeFilter').value = 'kumulatif';
    muatBanjir(true);
  }

  // DSS Rekomendasi Evakuasi (Top 3)
  async function muatRekomendasi(fokusPeta = true) {
    const id = document.getElementById('selectAwal')?.value;
    if (!id) return;
    const j = Math.max(1, parseInt(document.getElementById('jumlahOrang')?.value || '1', 10) || 1);
    const rentan = document.getElementById('kelompokRentan')?.checked ? '1' : '0';
    try {
      const d = await fetchJsonSafe(`/api/rekomendasi/${id}?jumlah_orang=${j}&kelompok_rentan=${rentan}`);
      const box = document.getElementById('hasilRute');
      box.innerHTML = '';
      if (highlight) { map.removeLayer(highlight); highlight = null; }

      (d.alternatif || []).slice(0, 3).forEach((r, idx) => {
        const isUtama = String(r.status_rekomendasi || '').includes('UTAMA');
        const isPenuh = !r.cukup_untuk_rombongan;
        const pct = Math.min(100, Math.round(r.persen_terisi ?? 0));
        const barCol = pct >= 95 ? 'bg-rose-600' : (pct >= 70 ? 'bg-amber-500' : 'bg-emerald-500');
        const safeNama = String(r.tujuan_tes || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");

        const card = document.createElement('div');
        card.className = `rounded-xl border p-3 cursor-pointer transition space-y-1.5 ${isUtama ? 'border-emerald-500 bg-emerald-50/70 ring-1 ring-emerald-400' : (isPenuh ? 'border-rose-200 bg-rose-50/70' : 'border-slate-200 bg-white hover:border-blue-400')}`;
        card.innerHTML = `
          <div class="flex justify-between items-center gap-2">
            <b class="text-xs text-[#0b2545] truncate">#${idx + 1} ${escHtml(r.tujuan_tes)}</b>
            <span class="text-[9px] font-bold px-1.5 py-0.5 rounded shrink-0 ${isUtama ? 'bg-emerald-600 text-white' : (isPenuh ? 'bg-rose-600 text-white' : 'bg-slate-200 text-slate-700')}">${escHtml(r.status_rekomendasi)}</span>
          </div>
          <div class="grid grid-cols-3 gap-1 text-[10.5px] text-slate-600">
            <div>Jarak: <b>${r.jarak_km} km</b></div>
            <div>Rawan: <b class="${r.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${r.persen_lintas_zona_rawan}%</b></div>
            <div>Sisa: <b class="${r.sisa_kapasitas <= 0 ? 'text-rose-600' : 'text-emerald-700'}">${r.sisa_kapasitas}/${r.kapasitas_maks}</b></div>
          </div>
          <div class="flex items-center justify-between text-[10px] text-slate-500">
            <span>Terisi ${r.terisi_saat_ini} jiwa (${pct}%)</span>
            <span class="${r.jumlah_banjir_di_jalur > 0 ? 'text-rose-700 font-bold' : 'text-emerald-700 font-bold'}">${r.jumlah_banjir_di_jalur > 0 ? `⚠ ${r.jumlah_banjir_di_jalur} banjir di jalur` : 'Jalur Bebas Banjir'}</span>
          </div>
          <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden"><div class="h-full ${barCol}" style="width:${pct}%"></div></div>
          ${r.ramah_disabilitas ? '<span class="inline-block rounded bg-blue-100 px-1.5 py-0.5 text-[9px] font-bold text-blue-800">Ramah Disabilitas &amp; Medis</span>' : ''}
          <button type="button" onclick="event.stopPropagation();pilihRute(${r.posko_tes_id},'${safeNama}',${r.sisa_kapasitas})" class="mt-1 w-full rounded-lg ${isUtama ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-slate-900 hover:bg-slate-800'} py-1.5 text-[10.5px] font-bold text-white transition">Pilih &amp; Daftar (${j} Org)</button>
        `;

        const tampilkanRute = (zoomSekarang) => {
          if (!r.geometry) return;
          if (highlight) map.removeLayer(highlight);
          highlight = L.geoJSON(r.geometry, {
            pane: 'paneRute',
            style: { color: isUtama ? '#059669' : (isPenuh ? '#e11d48' : '#d97706'), weight: 6, opacity: 0.95, dashArray: isPenuh ? '6,6' : null }
          }).addTo(map);
          if (zoomSekarang) map.fitBounds(highlight.getBounds(), { padding: [55, 55] });
        };

        card.onclick = () => tampilkanRute(true);
        box.appendChild(card);
        if (idx === 0) tampilkanRute(fokusPeta);
      });
    } catch (e) { console.warn('Gagal memuat rekomendasi DSS:', e); }
  }

  async function pilihRute(posko, nama, sisa) {
    const j = Math.max(1, parseInt(document.getElementById('jumlahOrang')?.value || '1', 10) || 1);
    try {
      const r = await apiFetch('/api/evakuasi/pilih-rute', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          posko_tes_id: posko,
          tujuan_tes: nama,
          titik_awal_id: document.getElementById('selectAwal')?.value || null,
          jumlah_orang: j,
          nama_asal: 'Pilihan dari Peta'
        })
      });
      const d = await r.json();
      tampilToast(d.message || 'Pendaftaran diproses', r.ok ? 'success' : 'error');
      if (r.ok) {
        await muatTES();
        await muatRekomendasi(false);
      }
    } catch (e) {
      tampilToast('Gagal menghubungi server saat mendaftar evakuasi', 'error');
    }
  }

  // Simulasi Rute Warga (Klik Bebas di Peta -> OSRM ke Posko TES Terdekat yang Tersedia)
  map.on('click', async e => {
    if (!modeKlikPeta) return;
    setModeKlikPeta(false);
    const { lat, lng } = e.latlng;
    if (!daftarTES.length) {
      tampilToast('Data Posko TES belum termuat.', 'error');
      return;
    }
    if (simMarker) map.removeLayer(simMarker);
    simMarker = L.marker([lat, lng]).addTo(map).bindPopup('Titik Lokasi Anda').openPopup();

    const jmlOrg = Math.max(1, parseInt(document.getElementById('jumlahOrang')?.value || '1', 10) || 1);
    const sortedAll = [...daftarTES].map(t => ({ ...t, _dist: e.latlng.distanceTo(t.latlng) })).sort((a, b) => a._dist - b._dist);
    const tersedia = sortedAll.filter(t => t.status_operasional === 'Aktif' && t.sisa_kapasitas >= jmlOrg);
    const box = document.getElementById('hasilSimulasiPeta');
    setTab('dss');
    box.classList.remove('hidden');

    if (!tersedia.length) {
      box.innerHTML = `<div class="text-rose-700 font-bold">⚠ Semua Posko TES penuh atau sisa kapasitas &lt; ${jmlOrg} jiwa.</div>`;
      return;
    }
    const terdekat = tersedia[0];
    const safeNama = String(terdekat.nama || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'");
    box.innerHTML = `Menghitung rute ke <b>${escHtml(terdekat.nama)}</b>...`;

    try {
      const url = `https://router.project-osrm.org/route/v1/driving/${lng},${lat};${terdekat.latlng.lng},${terdekat.latlng.lat}?overview=full&geometries=geojson`;
      const res = await (await fetch(url)).json();
      if (res.routes && res.routes[0]) {
        const r = res.routes[0];
        const km = (r.distance / 1000).toFixed(2);
        const mnt = ((r.distance / 1000) / 30 * 60).toFixed(1);
        if (simRoute) map.removeLayer(simRoute);
        simRoute = L.geoJSON(r.geometry, { pane: 'paneRute', style: { color: '#d97706', weight: 5, dashArray: '8,8' } }).addTo(map);
        map.fitBounds(simRoute.getBounds(), { padding: [50, 50] });
        box.innerHTML = `
          <div>Posko Terdekat: <b class="text-blue-700">${escHtml(terdekat.nama)}</b></div>
          <div>Jarak: <b>${km} km</b> • Estimasi: <b>${mnt} menit</b> • Sisa: <b class="text-emerald-700">${terdekat.sisa_kapasitas} jiwa</b></div>
          <button type="button" onclick="pilihRute(${terdekat.id},'${safeNama}',${terdekat.sisa_kapasitas})" class="mt-1.5 w-full py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">✓ Daftar ke Posko Ini (${jmlOrg} Org)</button>
        `;
        return;
      }
    } catch (err) {}

    // Fallback garis lurus bila OSRM tidak terjangkau
    if (simRoute) map.removeLayer(simRoute);
    simRoute = L.polyline([[lat, lng], [terdekat.latlng.lat, terdekat.latlng.lng]], { pane: 'paneRute', color: '#d97706', weight: 4, dashArray: '8,8' }).addTo(map);
    map.fitBounds(simRoute.getBounds(), { padding: [50, 50] });
    box.innerHTML = `
      <div>Posko Terdekat: <b class="text-blue-700">${escHtml(terdekat.nama)}</b> (Sisa ${terdekat.sisa_kapasitas} jiwa)</div>
      <button type="button" onclick="pilihRute(${terdekat.id},'${safeNama}',${terdekat.sisa_kapasitas})" class="mt-1.5 w-full py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">✓ Daftar ke Posko Ini (${jmlOrg} Org)</button>
    `;
  });

  // Inisialisasi Semua 10 Layer Secara Terkoordinasi (Kecamatan dulu, lalu sisanya paralel)
  (async () => {
    await muatKecamatan();
    await Promise.all([
      initStaticAndSpatialLayers(),
      muatTES(),
      muatBanjir(false),
      muatCurahHujan()
    ]);
    highlightPoligonKecamatan(lastRekapKecNames, false);

    const poskoId = new URLSearchParams(location.search).get('posko_id');
    if (poskoId && tesMarkerById[poskoId]) {
      const m = tesMarkerById[poskoId];
      map.setView(m.getLatLng(), 14);
      m.openPopup();
    }
  })();
</script>
@endpush
