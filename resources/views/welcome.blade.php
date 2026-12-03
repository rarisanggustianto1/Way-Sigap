<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="csrf-token" content="{{ csrf_token() }}" />
  <title>WAY-SIGAP | Portal WebGIS Kebencanaan & Evakuasi Banjir Kota Bandar Lampung</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
  <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <style>
    html, body {
      height: 100%;
      margin: 0;
      font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
    }
    #map {
      width: 100%;
      height: 100%;
      min-height: 360px;
      z-index: 1;
      background: #dbe8f3;
    }
    .scroll-slim::-webkit-scrollbar { width: 5px; }
    .scroll-slim::-webkit-scrollbar-track { background: transparent; }
    .scroll-slim::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
    .scroll-slim::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

    /* Penyempurnaan kontrol Leaflet agar senada dengan portal BNPB */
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
      font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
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
    /* Saat mode pilih titik aktif (Simulasi Rute / Tambah Titik), klik tembus langsung ke map.on('click') */
    #map.mode-pilih-titik .leaflet-interactive,
    #map.mode-pilih-titik .leaflet-marker-icon,
    #map.mode-pilih-titik .leaflet-marker-shadow {
      pointer-events: none !important;
      cursor: crosshair !important;
    }
  </style>
</head>
<body class="h-screen flex flex-col bg-slate-100 text-slate-800 overflow-hidden antialiased">

  <!-- Header Resmi Portal Kebencanaan (Gaya BNPB / BPBD) -->
  <header class="h-16 shrink-0 bg-gradient-to-r from-[#09203f] via-[#0e3468] to-[#0b2545] text-white border-b-[3px] border-[#f26522] px-4 md:px-6 flex items-center justify-between shadow-md z-40">
    <div class="flex items-center gap-3.5 min-w-0">
      <img src="{{ asset('images/logo-bnpb.svg') }}" alt="Logo BNPB" class="w-10 h-10 md:w-11 md:h-11 rounded-full object-cover shrink-0 shadow-md ring-2 ring-white/25">
      <div class="min-w-0">
        <div class="flex items-center gap-2">
          <span class="hidden sm:inline-block px-1.5 py-0.5 rounded bg-[#f26522] text-[9px] font-extrabold tracking-wider uppercase text-white">BNPB • BPBD</span>
          <span class="text-[10px] font-semibold tracking-wide text-amber-300 uppercase truncate">Kota Bandar Lampung • 20 Kecamatan</span>
        </div>
        <h1 class="font-extrabold text-sm md:text-base tracking-tight text-white truncate">
          WAY-SIGAP — WebGIS Analisis Wilayah Banjir &amp; Rute Evakuasi
        </h1>
      </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
      <div id="adminSessionPill" class="hidden lg:flex items-center gap-1.5 bg-emerald-500/15 border border-emerald-400/40 text-emerald-200 text-[11px] font-semibold px-2.5 py-1.5 rounded-lg">
        <span class="w-2 h-2 rounded-full bg-emerald-400"></span>
        <span id="adminUserName">Admin</span>
      </div>
      <div class="bg-[#071933]/80 p-1 rounded-lg flex items-center gap-1 text-xs border border-white/15">
        <button id="btnModePublik" onclick="setMode('publik')" class="px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition">
          Publik &amp; Kebijakan
        </button>
        <button id="btnModeAdmin" onclick="setMode('admin')" class="flex items-center gap-1.5 px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition">
          <svg id="iconAdminLock" class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
          <span>Admin (CRUD)</span>
        </button>
      </div>
      <button id="btnLogoutAdmin" onclick="bukaModalKonfirmasiLogout()" title="Keluar dari sesi Admin" class="hidden items-center gap-1 bg-rose-600 hover:bg-rose-700 border border-rose-400/40 text-white text-xs px-2.5 py-2 rounded-lg font-semibold transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
        </svg>
        <span class="hidden sm:inline">Keluar</span>
      </button>
      <button onclick="resetView()" title="Kembalikan tampilan peta ke Bandar Lampung" class="flex items-center gap-1.5 bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs px-3 py-2 rounded-lg font-semibold transition">
        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
        </svg>
        <span class="hidden sm:inline">Reset Peta</span>
      </button>
    </div>
  </header>

  <!-- Kontainer Utama: Sidebar + Peta -->
  <div class="flex-1 min-h-0 flex flex-col md:flex-row overflow-hidden">

    <!-- Sidebar Panel Kontrol -->
    <aside id="appSidebar" class="w-full md:w-[390px] lg:w-[410px] shrink-0 h-[44vh] md:h-full bg-[#f4f7fb] border-b md:border-b-0 md:border-r border-slate-200 overflow-y-auto scroll-slim p-3.5 space-y-3 z-20">

      <!-- Ringkasan Statistik Daerah -->
      <div class="grid grid-cols-4 gap-2">
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div class="text-base font-extrabold text-[#0b2545]">20</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Kecamatan</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div id="cntTES" class="text-base font-extrabold text-blue-700">5</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Posko TES</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div id="cntBanjir" class="text-base font-extrabold text-rose-600">37</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Titik Banjir</div>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl p-2.5 text-center shadow-sm">
          <div class="text-base font-extrabold text-emerald-600">39</div>
          <div class="text-[10px] font-semibold text-slate-500 mt-0.5">Rute TES</div>
        </div>
      </div>

      <!-- Banner Status Klik Peta -->
      <div id="bannerAksi" class="hidden bg-[#0b2545] text-white text-xs px-3.5 py-2.5 rounded-xl flex items-center justify-between shadow-md border-l-4 border-[#f26522]">
        <div class="flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-[#f26522] animate-ping"></span>
          <span id="labelAksi" class="font-medium">Klik lokasi pada peta...</span>
        </div>
        <button onclick="setAksi(null)" class="px-2 py-0.5 rounded bg-white/15 hover:bg-white/25 text-amber-300 font-bold text-[11px] ml-2 shrink-0">Batal</button>
      </div>

      <!-- PANEL MODE ADMIN (CRUD DINAMIS) -->
      <div id="panelAdmin" class="hidden bg-white border border-amber-300 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-amber-500/10 border-b border-amber-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
            <h2 class="font-bold text-xs text-slate-800 uppercase tracking-wide">Manajemen Spasial (Admin)</h2>
          </div>
          <span class="text-[10px] bg-amber-100 text-amber-900 border border-amber-300 px-2 py-0.5 rounded-full font-bold">PostgreSQL Live</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <p class="text-[11px] text-slate-600 leading-relaxed">Tambah titik baru, geser marker, ubah kapasitas/status Posko TES, atau hapus titik langsung dari peta.</p>
          <div class="grid grid-cols-2 gap-2">
            <button onclick="setAksi('tambah_tes')" class="py-2 px-2.5 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white font-semibold text-xs shadow-sm transition">+ Posko TES</button>
            <button onclick="setAksi('tambah_banjir')" class="py-2 px-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm transition">+ Titik Banjir</button>
          </div>
          <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 bg-slate-50 p-2 rounded-lg border border-slate-200 cursor-pointer hover:bg-slate-100 transition">
            <input type="checkbox" id="chkDrag" onchange="toggleDrag(this.checked)" class="accent-[#f26522] w-3.5 h-3.5">
            <span>Aktifkan Mode Geser Marker (Drag &amp; Drop)</span>
          </label>
          <div class="grid grid-cols-2 gap-2 pt-1 border-t border-slate-100">
            <a href="/api/export/tes" class="flex items-center justify-center gap-1 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700 transition">
              <svg class="w-3.5 h-3.5 text-blue-700" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
              GeoJSON TES
            </a>
            <a href="/api/export/banjir" class="flex items-center justify-center gap-1 py-1.5 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-lg text-[11px] font-semibold text-slate-700 transition">
              <svg class="w-3.5 h-3.5 text-rose-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
              GeoJSON Banjir
            </a>
          </div>

          <!-- Verifikasi Laporan Banjir Warga (Admin -> Daerah Berubah Merah) -->
          <div class="pt-2 border-t border-amber-200/70 space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-bold text-rose-800 uppercase tracking-wide">Verifikasi Laporan Warga</span>
              <div class="flex items-center gap-1">
                <span id="adminBadgeLaporanPending" class="px-1.5 py-0.5 rounded bg-slate-200 text-slate-700 text-[10px] font-bold">0 Pending</span>
                <button type="button" onclick="muatLaporanWargaAdmin()" class="px-1.5 py-0.5 rounded bg-[#0e3468] hover:bg-[#09203f] text-white text-[10px] font-bold transition" title="Muat ulang laporan warga">↻</button>
              </div>
            </div>
            <div id="adminListLaporanWarga" class="max-h-44 overflow-y-auto scroll-slim space-y-1.5 pr-0.5 text-[11px] text-slate-600">
              <div class="text-[11px] text-slate-400">Memuat laporan banjir dari masyarakat...</div>
            </div>
          </div>

          <!-- Monitoring Pengungsi Live & Reset Kapasitas Posko -->
          <div class="pt-2 border-t border-amber-200/70 space-y-1.5">
            <div class="flex items-center justify-between gap-2">
              <span class="text-[11px] font-bold text-[#0b2545] uppercase tracking-wide">Kapasitas Pengungsi (Live)</span>
              <button type="button" onclick="resetKapasitasTES(0)" class="px-2 py-0.5 rounded bg-slate-100 hover:bg-rose-100 text-slate-700 hover:text-rose-700 border border-slate-300 text-[10px] font-bold transition" title="Reset seluruh kapasitas terisi Posko TES ke 0">
                Reset Kapasitas (0)
              </button>
            </div>
            <div id="adminRingkasanEvakuasi" class="bg-slate-50 border border-slate-200 rounded-lg p-2 text-[11px] text-slate-600">
              Memuat kapasitas Posko TES...
            </div>
          </div>

          <!-- Pantauan Kejadian Banjir pada Jalur Evakuasi (Admin) -->
          <div class="pt-2 border-t border-amber-200/70 space-y-2">
            <div class="flex items-center justify-between gap-1.5">
              <span class="text-[11px] font-bold text-rose-800 uppercase tracking-wide">Banjir di Jalur Evakuasi</span>
              <div class="flex items-center gap-1">
                <select id="adminRadiusJalur" onchange="muatMonitoringBanjirJalur()" class="px-1.5 py-0.5 bg-white border border-slate-300 rounded text-[10px] font-semibold text-slate-700 outline-none">
                  <option value="150">Radius 150m</option>
                  <option value="300" selected>Radius 300m</option>
                  <option value="500">Radius 500m</option>
                </select>
                <button type="button" onclick="muatMonitoringBanjirJalur()" class="px-1.5 py-0.5 rounded bg-[#0e3468] hover:bg-[#09203f] text-white text-[10px] font-bold transition" title="Muat ulang pantauan jalur">↻</button>
              </div>
            </div>
            <div class="flex items-center justify-between text-[10px] text-slate-600">
              <label class="inline-flex items-center gap-1.5 cursor-pointer font-semibold">
                <input type="checkbox" id="adminFilterRuteUtama" onchange="muatMonitoringBanjirJalur()" class="accent-rose-600 w-3 h-3">
                <span>Hanya Rute Utama</span>
              </label>
              <span id="adminBadgeBanjirJalur" class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-800 font-bold">Memuat...</span>
            </div>
            <div id="adminSummaryBanjirJalur" class="grid grid-cols-3 gap-1.5 text-center"></div>
            <div id="adminListBanjirJalur" class="max-h-52 overflow-y-auto scroll-slim space-y-1.5 pr-0.5">
              <div class="text-[11px] text-slate-400">Memuat pantauan kejadian banjir di jalur evakuasi...</div>
            </div>
          </div>
        </div>
      </div>

      <!-- PANEL REKOMENDASI KEBIJAKAN EVAKUASI -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Rekomendasi Kebijakan Evakuasi</h2>
          </div>
          <span class="text-[10px] bg-emerald-50 text-emerald-700 border border-emerald-200 px-2 py-0.5 rounded-full font-bold">Top 3 DSS</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <p class="text-[11px] text-slate-600 leading-relaxed">Pilih titik awal &amp; jumlah orang yang akan dievakuasi (1 perwakilan dapat menginput sekeluarga/rombongan). Kapasitas Posko TES otomatis terupdate &amp; dialihkan jika penuh:</p>
          <div class="flex gap-1.5">
            <select id="selectTitikAwal" onchange="muatRekomendasi(this.value, true)" class="flex-1 min-w-0 px-3 py-2 bg-slate-50 border border-slate-300 focus:border-[#0e3468] focus:ring-2 focus:ring-blue-100 outline-none rounded-lg text-xs font-semibold text-slate-800 transition">
              <option value="">-- Pilih Titik Awal Evakuasi --</option>
            </select>
            <button type="button" onclick="muatRekomendasi(document.getElementById('selectTitikAwal').value, true)" class="px-3 py-2 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white text-xs font-bold shrink-0 shadow-xs transition">
              Terapkan
            </button>
          </div>
          <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
            <label for="inputJumlahOrangDSS" class="text-[11px] font-semibold text-slate-700 whitespace-nowrap">Jumlah Orang:</label>
            <div class="flex items-center gap-1">
              <input type="number" id="inputJumlahOrangDSS" min="1" max="500" value="1" onchange="muatRekomendasi(document.getElementById('selectTitikAwal').value, false)" class="w-16 px-2 py-1 bg-white border border-slate-300 rounded text-xs font-bold text-center text-[#0b2545] outline-none focus:border-[#0e3468]">
              <button type="button" onclick="setJumlahOrangDSS(1)" class="px-1.5 py-1 rounded bg-white hover:bg-slate-200 border border-slate-300 text-[10px] font-bold text-slate-700">1</button>
              <button type="button" onclick="setJumlahOrangDSS(4)" class="px-1.5 py-1 rounded bg-white hover:bg-slate-200 border border-slate-300 text-[10px] font-bold text-slate-700">4</button>
              <button type="button" onclick="setJumlahOrangDSS(10)" class="px-1.5 py-1 rounded bg-white hover:bg-slate-200 border border-slate-300 text-[10px] font-bold text-slate-700">10</button>
            </div>
          </div>
          <div id="notifEvakuasiWarga" class="hidden p-2.5 rounded-lg text-[11px] font-semibold"></div>
          <div id="hasilRekomendasi" class="space-y-2"></div>
        </div>
      </div>

      <!-- SIMULASI RUTE WARGA & LAPOR BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-blue-600"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Simulasi Rute &amp; Laporan Warga</h2>
          </div>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div id="gridSimulasiWarga" class="grid grid-cols-2 gap-2">
            <button id="btnSimulasiRute" onclick="setAksi('simulasi')" class="flex items-center justify-center gap-1.5 py-2 px-2.5 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white font-semibold text-xs shadow-sm transition">
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
              <span>Cari Rute Peta</span>
            </button>
            <button id="btnLaporBanjir" onclick="setAksi('lapor_banjir')" class="flex items-center justify-center gap-1.5 py-2 px-2.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs shadow-sm transition">
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
              <span>Lapor Banjir</span>
            </button>
          </div>
          <p class="text-[10.5px] text-slate-500 leading-snug">Warga dapat melaporkan genangan langsung di peta (tanpa login). Setelah <b>diverifikasi Admin</b>, wilayah kecamatan terdampak otomatis berubah <b>merah siaga</b> di peta.</p>
          <div id="hasilSimulasi" class="hidden p-2.5 bg-blue-50/70 rounded-lg border border-blue-200 text-xs text-slate-700"></div>
        </div>
      </div>

      <!-- ANALISIS RUNTUN WAKTU CURAH HUJAN (CHIRPS) & KEJADIAN BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-sky-600"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Tren CHIRPS &amp; Kejadian Banjir</h2>
          </div>
          <span id="badgeJumlahPeriodeCH" class="text-[10px] bg-sky-50 text-sky-700 border border-sky-200 px-2 py-0.5 rounded-full font-bold">10 Periode</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div class="flex gap-1.5">
            <select id="selectKecamatanTren" onchange="muatTrenCurahHujan(true)" class="flex-1 min-w-0 px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="ALL">Semua Wilayah (Rata-rata Kota)</option>
            </select>
            <button type="button" onclick="muatTrenCurahHujan(true)" class="px-3 py-1.5 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white text-xs font-bold shrink-0 shadow-xs transition">
              Terapkan
            </button>
            <button type="button" onclick="resetFilterKecamatanCH()" title="Reset ke seluruh kota" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-[11px] font-semibold shrink-0 transition">
              Semua
            </button>
          </div>
          <div class="relative h-44 bg-slate-50/60 border border-slate-200 rounded-lg p-2">
            <canvas id="chartTrenCurahHujan"></canvas>
          </div>
          <div id="wrapCrudCurahHujan" class="hidden flex gap-2">
            <button onclick="bukaModalCurahHujan()" class="flex-1 flex items-center justify-center gap-1.5 py-2 px-3 rounded-lg bg-[#f26522] hover:bg-[#d95316] text-white font-semibold text-xs shadow-sm transition">
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/></svg>
              Tambah Periode (Demo)
            </button>
            <button id="btnHapusSimulasiCH" onclick="hapusPeriodeSimulasiAktif()" class="hidden py-2 px-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-semibold text-[11px] transition" title="Hapus periode simulasi aktif">
              Reset
            </button>
          </div>
          <div id="infoReadOnlyCH" class="text-[10px] text-slate-500 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5 text-center">
            Mode Masyarakat (Hanya Baca) • Login Admin untuk mengelola periode
          </div>
        </div>
      </div>

      <!-- FILTER DATA HISTORIS BANJIR -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Filter Historis Banjir</h2>
          </div>
          <span class="text-[10px] bg-rose-50 text-rose-700 border border-rose-200 px-2 py-0.5 rounded-full font-bold">5+ Periode</span>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div class="grid grid-cols-2 gap-2">
            <select id="filterTahun" onchange="muatBanjir(true)" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="all">Semua (2022–2026)</option>
              <option value="2026">Tahun 2026</option>
              <option value="2025">Tahun 2025</option>
              <option value="2024">Tahun 2024</option>
              <option value="2023">Tahun 2023</option>
              <option value="2022">Tahun 2022</option>
            </select>
            <select id="filterModeTahun" onchange="muatBanjir(true)" class="px-2.5 py-1.5 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 outline-none focus:border-[#0e3468]">
              <option value="kumulatif">Kumulatif s.d. Tahun</option>
              <option value="exact">Hanya Tahun Terpilih</option>
            </select>
          </div>
          <div class="flex gap-1.5">
            <button type="button" onclick="muatBanjir(true)" class="flex-1 py-1.5 px-3 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition">
              Terapkan Filter Banjir
            </button>
            <button type="button" onclick="resetFilterBanjir()" class="px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-300 text-xs font-semibold transition">
              Reset
            </button>
          </div>
          <div id="ringkasanWilayahHistoris" class="bg-slate-50 p-2.5 rounded-lg border border-slate-200 text-[11px] text-slate-700 max-h-28 overflow-y-auto scroll-slim">
            Memuat sebaran wilayah terdampak...
          </div>
        </div>
      </div>

      <!-- INFORMASI DETAIL WILAYAH (KECAMATAN) -->
      <div id="panelWilayah" class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-[#f26522]"></span>
          <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Informasi Detail Wilayah</h2>
        </div>
        <div class="p-3.5">
          <p id="infoWilayahKosong" class="text-[11px] text-slate-500 leading-relaxed">Klik poligon kecamatan mana saja di peta untuk melihat luas wilayah, jumlah kejadian banjir, dan tingkat risikonya.</p>
          <div id="infoWilayahIsi" class="hidden text-xs space-y-2"></div>
        </div>
      </div>

      <!-- KONTROL LAYER PETA SPASIAL -->
      <details open class="bg-white border border-slate-200 rounded-xl shadow-sm overflow-hidden group">
        <summary class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between cursor-pointer select-none">
          <div class="flex items-center gap-2">
            <svg class="w-3.5 h-3.5 text-[#0e3468]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            <h3 class="text-xs font-bold uppercase text-[#0b2545] tracking-wide">Layer Peta Spasial</h3>
          </div>
          <svg class="w-4 h-4 text-slate-500 transition-transform group-open:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
        </summary>
        <div class="p-3.5 space-y-2 text-xs">
          <div class="pb-1.5 border-b border-slate-100 space-y-1.5">
            <label class="flex items-center justify-between cursor-pointer">
              <span class="flex items-center font-semibold text-[#0b2545]"><input type="checkbox" id="chkLayerCurahHujan" checked onchange="toggleCurahHujanLayer(this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Curah Hujan CHIRPS v3.0 (P5)</span>
              <span class="flex gap-0.5"><i class="w-2 h-2 rounded-sm bg-[#dbeafe] border border-slate-300"></i><i class="w-2 h-2 rounded-sm bg-[#93c5fd]"></i><i class="w-2 h-2 rounded-sm bg-[#3b82f6]"></i><i class="w-2 h-2 rounded-sm bg-[#1d4ed8]"></i><i class="w-2 h-2 rounded-sm bg-[#1e3a8a]"></i></span>
            </label>
            <div class="flex items-center gap-2 pl-6">
              <span class="text-[10px] text-slate-400">Opasitas</span>
              <input type="range" id="sliderOpasitasCH" min="20" max="95" value="72" oninput="if(layers.curahHujan) layers.curahHujan.setStyle({fillOpacity: this.value/100})" class="w-full h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#0e3468]">
            </div>
          </div>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkLayerRute" type="checkbox" checked onchange="toggleLayer('rute', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Jalur Evakuasi Utama (P6)</span>
            <span class="flex items-center gap-0.5" title="Sequential Ungu: Cepat (<=8 mnt), Sedang (8-12 mnt), Jauh (>12 mnt)"><i class="w-2.5 h-1 rounded-full bg-[#c084fc]"></i><i class="w-2.5 h-1 rounded-full bg-[#9333ea]"></i><i class="w-2.5 h-1.5 rounded-full bg-[#4c1d95]"></i></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkLayerTes" type="checkbox" checked onchange="toggleLayer('tes', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Posko TES Dinamis (P2)</span>
            <span class="px-1.5 py-0.5 bg-blue-600 text-white text-[9px] font-bold rounded">TES</span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkLayerTitikAwal" type="checkbox" checked onchange="toggleLayer('titikAwal', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">13 Titik Awal Evakuasi (P2)</span>
            <span class="w-3 h-3 rounded-full bg-amber-500 border border-white shadow-sm"></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkLayerProporsional" type="checkbox" checked onchange="toggleLayer('proporsional', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Proporsional Banjir / Kec. (P3)</span>
            <span class="inline-flex items-end gap-0.5" title="Simbol proporsional tanpa kelas (1 warna, centroid kecamatan)">
              <i class="w-1.5 h-1.5 rounded-full bg-[#be123c]/70 border border-[#881337]"></i>
              <i class="w-2.5 h-2.5 rounded-full bg-[#be123c]/70 border border-[#881337]"></i>
              <i class="w-3.5 h-3.5 rounded-full bg-[#be123c]/70 border border-[#881337]"></i>
            </span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkLayerBanjir" type="checkbox" checked onchange="toggleLayer('banjir', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Titik Kejadian Banjir (P4)</span>
            <span class="w-3 h-3 rounded-full bg-rose-600 border border-white shadow-sm"></span>
          </label>
          <div class="pt-1 pb-1.5 border-y border-slate-100 space-y-1.5">
            <label class="flex items-center justify-between cursor-pointer">
              <span class="flex items-center"><input type="checkbox" id="chkLayerZona" checked onchange="toggleLayer('zona', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Zona Kerawanan Banjir (P4)</span>
              <span class="flex gap-0.5" title="Merah: Zona Bahaya, Kuning: Sedang, Hijau: Zona Aman"><i class="w-2.5 h-2.5 rounded-sm bg-[#ef4444]"></i><i class="w-2.5 h-2.5 rounded-sm bg-[#facc15]"></i><i class="w-2.5 h-2.5 rounded-sm bg-[#22c55e]"></i></span>
            </label>
            <div class="flex items-center gap-2 pl-6">
              <span class="text-[10px] text-slate-400">Opasitas</span>
              <input type="range" min="10" max="100" value="50" oninput="if(layers.zona) layers.zona.setStyle({fillOpacity: this.value/100})" class="w-full h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#0e3468]">
            </div>
          </div>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkJalan" type="checkbox" checked onchange="toggleLayer('jalan', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Jaringan Jalan Kota (P1)</span>
            <span class="w-5 h-0.5 bg-slate-500"></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkLayerSungai" type="checkbox" checked onchange="toggleLayer('sungai', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Jaringan Sungai (P2)</span>
            <span class="w-5 h-1 rounded-full bg-cyan-400 border border-cyan-700"></span>
          </label>
          <label class="flex items-center justify-between cursor-pointer py-0.5 hover:text-[#0e3468]">
            <span class="flex items-center"><input id="chkLayerKecamatan" type="checkbox" checked onchange="toggleLayer('kecamatan', this.checked)" class="mr-2.5 accent-[#0e3468] w-3.5 h-3.5">Batas 20 Kecamatan (P1)</span>
            <span class="w-4 h-3 border border-slate-600 rounded-sm"></span>
          </label>
        </div>
      </details>

    </aside>

    <!-- Kontainer Peta Utama -->
    <main class="map-column flex-1 min-w-0 min-h-0 h-full relative bg-slate-200">
      <div id="map"></div>

      <!-- Tombol Lipat / Buka Sidebar (Desktop) -->
      <button onclick="toggleSidebar()" title="Tampilkan / Sembunyikan Panel Kontrol" class="hidden md:flex items-center justify-center w-7 h-12 bg-white hover:bg-slate-50 text-[#0b2545] border border-l-0 border-slate-300 rounded-r-lg shadow-md absolute top-1/2 -translate-y-1/2 left-0 z-[450] transition">
        <svg id="iconToggleSidebar" class="w-4 h-4 transition-transform" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>
        </svg>
      </button>

      <!-- Floating Time Slider Curah Hujan Bulanan (CHIRPS) -->
      <div id="panelTimeSliderCH" class="absolute top-3 right-3 left-14 md:left-auto z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3.5 py-2.5 md:min-w-[430px] max-w-xl">
        <div class="flex items-center justify-between gap-2 mb-1.5">
          <div class="flex items-center gap-2 min-w-0">
            <span class="w-2 h-2 rounded-full bg-sky-600 shrink-0"></span>
            <span class="text-[11px] font-extrabold text-[#0b2545] uppercase tracking-wide truncate">Curah Hujan (CHIRPS v3.0)</span>
            <span id="labelPeriodeCH" class="px-2 py-0.5 rounded-md bg-[#0b2545] text-white text-[11px] font-bold tracking-wide">2026-10</span>
            <span id="badgeStatusCH" class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-extrabold uppercase">Data Asli</span>
          </div>
          <button id="btnInputPeriodeFloating" onclick="bukaModalCurahHujan()" class="hidden px-2 py-1 rounded-md bg-[#f26522] hover:bg-[#d95316] text-white text-[10px] font-bold shadow-xs shrink-0 transition">
            + Input Periode
          </button>
        </div>
        <div class="flex items-center gap-2.5">
          <button id="btnPlayCH" onclick="togglePlayCH()" title="Putar / Jeda Animasi Time-Series" class="w-7 h-7 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white flex items-center justify-center shrink-0 shadow-xs transition">
            <svg id="iconPlayCH" class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
            <svg id="iconPauseCH" class="w-3.5 h-3.5 hidden" fill="currentColor" viewBox="0 0 24 24"><path d="M6 19h4V5H6v14zm8-14v14h4V5h-4z"/></svg>
          </button>
          <input id="sliderPeriodeCH" type="range" min="0" max="9" value="9" oninput="onSliderCurahHujan(this.value)" class="flex-1 h-1.5 bg-slate-200 rounded-lg cursor-pointer accent-[#f26522]">
          <span id="statRataCH" class="text-[11px] font-bold text-slate-700 whitespace-nowrap">Rata-rata: - mm</span>
        </div>
        <div class="flex items-center justify-between text-[10px] text-slate-400 mt-1 px-0.5">
          <span id="labelAwalPeriodeCH">2026-01</span>
          <span id="labelInfoPeriodeCH" class="text-slate-500 font-medium">Geser atau tekan Play untuk animasi bulanan</span>
          <span id="labelAkhirPeriodeCH">2026-10</span>
        </div>
      </div>

      <!-- Legenda Ringkas Portal WebGIS (Selaras SI-01 P1–P6) -->
      <details open class="hidden sm:block absolute bottom-4 left-3 z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3 py-2 text-[10.5px] text-slate-700 max-w-[335px] group">
        <summary class="font-bold text-[#0b2545] text-[10px] uppercase tracking-wider cursor-pointer select-none flex items-center justify-between gap-2 list-none">
          <span>Legenda Peta WAY-SIGAP (P1–P6)</span>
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
              <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#dbeafe] border border-slate-300 inline-block"></span> &lt; 100 (Sangat Rendah)</div>
              <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#93c5fd] inline-block"></span> 100 – 175 (Rendah)</div>
              <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#3b82f6] inline-block"></span> 175 – 250 (Sedang)</div>
              <div class="flex items-center gap-1.5"><span class="w-3 h-2.5 rounded-xs bg-[#1d4ed8] inline-block"></span> 250 – 325 (Tinggi)</div>
              <div class="flex items-center gap-1.5 col-span-2"><span class="w-3 h-2.5 rounded-xs bg-[#1e3a8a] inline-block"></span> &gt; 325 (Sangat Tinggi)</div>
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
            <div><b class="text-[#0b2545]">Sumber:</b> BIG RBI 1:50.000 &bull; OSM &bull; BPBD (2022–2026) &bull; CHIRPS v3.0 &amp; BMKG</div>
            <div><b class="text-[#0b2545]">CRS &amp; Periode:</b> WGS 84 (EPSG:4326) &bull; P5 Dinamis <span id="legendaPeriodeAktif">2026-01 s.d. 2026-10</span></div>
          </div>
        </div>
      </details>
    </main>
  </div>

  <!-- Modal Login Administrator -->
  <div id="modalLoginAdmin" class="hidden fixed inset-0 bg-slate-900/65 backdrop-blur-xs z-[1150] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full overflow-hidden shadow-2xl border border-slate-200">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-[#f26522] flex items-center justify-between">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-[#f26522]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
          </svg>
          <h3 class="font-bold text-sm">Login Mode Admin (CRUD)</h3>
        </div>
        <button type="button" onclick="tutupModalLoginAdmin()" class="text-slate-300 hover:text-white text-lg leading-none">&times;</button>
      </div>
      <form id="formLoginAdmin" onsubmit="submitLoginAdmin(event)" class="p-5 space-y-3.5">
        <div id="loginAdminAlert" class="hidden p-2.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200"></div>
        <p class="text-[11px] text-slate-600 leading-relaxed">
          Masyarakat dapat mengakses peta &amp; simulasi rute tanpa login. Untuk melakukan <b>CRUD / ubah data</b>, silakan login dengan akun <b>Admin</b>.
        </p>
        <div>
          <label for="loginEmail" class="text-xs font-semibold text-slate-600">Email Admin</label>
          <input type="email" id="loginEmail" required autocomplete="username" placeholder="admin@waysigap.go.id" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] focus:ring-2 focus:ring-blue-100 outline-none">
        </div>
        <div>
          <label for="loginPassword" class="text-xs font-semibold text-slate-600">Password</label>
          <input type="password" id="loginPassword" required autocomplete="current-password" placeholder="••••••••" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] focus:ring-2 focus:ring-blue-100 outline-none">
        </div>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
          <button type="button" onclick="tutupModalLoginAdmin()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</button>
          <button type="submit" id="btnSubmitLoginAdmin" class="px-4 py-2 text-xs font-bold bg-[#0e3468] hover:bg-[#09203f] text-white rounded-lg shadow-sm transition">Masuk Admin</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Konfirmasi Logout Admin -->
  <div id="modalKonfirmasiLogout" class="hidden fixed inset-0 bg-slate-900/65 backdrop-blur-xs z-[1160] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-sm w-full overflow-hidden shadow-2xl border border-slate-200">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-rose-500 flex items-center justify-between">
        <div class="flex items-center gap-2">
          <svg class="w-4 h-4 text-rose-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
          </svg>
          <h3 class="font-bold text-sm">Konfirmasi Keluar Mode Admin</h3>
        </div>
        <button type="button" onclick="tutupModalKonfirmasiLogout()" class="text-slate-300 hover:text-white text-lg leading-none">&times;</button>
      </div>
      <div class="p-5 space-y-4">
        <p class="text-xs text-slate-600 leading-relaxed">
          Apakah Anda yakin ingin keluar dari sesi <b id="logoutAdminName" class="text-[#0b2545]">Admin</b>? Setelah keluar, portal akan kembali ke <b>Mode Masyarakat (Hanya Baca)</b>.
        </p>
        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
          <button type="button" onclick="tutupModalKonfirmasiLogout()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</button>
          <button type="button" id="btnConfirmLogoutAdmin" onclick="logoutAdmin()" class="px-4 py-2 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-lg shadow-sm transition">Ya, Keluar</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Toast Notifikasi Global -->
  <div id="toastNotif" class="hidden fixed bottom-5 right-5 z-[1200] max-w-sm px-4 py-3 rounded-xl shadow-2xl border text-xs font-semibold flex items-center gap-2.5 transition-all"></div>

  <!-- Modal Form Tambah / Edit Data PostgreSQL -->
  <div id="modalCRUD" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[1100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-[#f26522] flex items-center justify-between">
        <h3 id="modalTitle" class="font-bold text-sm">Tambah Data Baru</h3>
        <button onclick="tutupModal()" class="text-slate-300 hover:text-white text-lg leading-none">&times;</button>
      </div>
      <div class="p-5 space-y-3">
        <input type="hidden" id="mTipe">
        <input type="hidden" id="mId">
        <input type="hidden" id="mLat">
        <input type="hidden" id="mLng">

        <div>
          <label class="text-xs font-semibold text-slate-600">Nama Lokasi / Posko</label>
          <input type="text" id="mNama" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
        </div>
        <div id="wrapKapasitas" class="grid grid-cols-2 gap-2.5">
          <div>
            <label class="text-xs font-semibold text-slate-600">Kapasitas Maks (Jiwa)</label>
            <input type="number" id="mKapMaks" value="350" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
          </div>
          <div>
            <label class="text-xs font-semibold text-slate-600">Terisi Saat Ini (Jiwa)</label>
            <input type="number" id="mTerisi" value="0" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
          </div>
        </div>
        <div>
          <label class="text-xs font-semibold text-slate-600">Keterangan / Fasilitas / Tinggi Air</label>
          <input type="text" id="mKet" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
        </div>
        <div>
          <label class="text-xs font-semibold text-slate-600">Status Operasional</label>
          <select id="mStatus" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-[#0e3468] outline-none">
            <option value="Aktif">Aktif / Tersedia</option>
            <option value="Penuh">Penuh (Alihkan Evakuasi)</option>
            <option value="Terverifikasi">Terverifikasi</option>
          </select>
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="tutupModal()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</button>
          <button type="button" id="btnSimpanModalCRUD" onclick="simpanModal()" class="px-4 py-2 text-xs font-semibold bg-[#0e3468] hover:bg-[#09203f] text-white rounded-lg shadow-sm transition">Simpan ke PostgreSQL</button>
        </div>
      </div>
    </div>
  </div>

  <!-- Modal Publik: Lapor Banjir Warga (Tanpa Login -> Menunggu Verifikasi Admin) -->
  <div id="modalLaporWarga" class="hidden fixed inset-0 bg-slate-900/65 backdrop-blur-xs z-[1145] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-rose-500 flex items-center justify-between">
        <div>
          <h3 class="font-bold text-sm">Lapor Kejadian Banjir (Masyarakat)</h3>
          <p class="text-[11px] text-slate-300">Laporan masuk ke Admin BPBD untuk diverifikasi &rarr; wilayah berubah merah.</p>
        </div>
        <button type="button" onclick="tutupModalLaporWarga()" class="text-slate-300 hover:text-white text-lg leading-none">&times;</button>
      </div>
      <form id="formLaporWarga" onsubmit="submitLaporanWarga(event)" class="p-5 space-y-3">
        <input type="hidden" id="lwLat">
        <input type="hidden" id="lwLng">
        <input type="hidden" id="lwKecamatan">
        <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs flex items-center justify-between gap-2">
          <div>
            <div class="text-[10px] font-bold uppercase text-amber-800">Wilayah Terdeteksi Otomatis</div>
            <div id="lwKecLabel" class="font-extrabold text-[#0b2545] text-sm">Kec. Bandar Lampung</div>
          </div>
          <span id="lwKoordLabel" class="text-[10px] font-mono text-slate-500">-5.42, 105.26</span>
        </div>
        <div>
          <label for="lwNamaLokasi" class="text-xs font-semibold text-slate-600">Nama Lokasi / Jalan Genangan</label>
          <input type="text" id="lwNamaLokasi" required placeholder="Contoh: Jl. Teuku Cik Ditiro / Depan Pasar" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-rose-600 outline-none">
        </div>
        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label for="lwPelapor" class="text-xs font-semibold text-slate-600">Nama Pelapor</label>
            <input type="text" id="lwPelapor" placeholder="Contoh: Budi / RT 03" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-rose-600 outline-none">
          </div>
          <div>
            <label for="lwTinggiAir" class="text-xs font-semibold text-slate-600">Perkiraan Tinggi Air (cm)</label>
            <input type="number" id="lwTinggiAir" min="5" max="500" value="50" required class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm font-bold text-rose-700 focus:border-rose-600 outline-none">
          </div>
        </div>
        <div>
          <label for="lwKet" class="text-xs font-semibold text-slate-600">Keterangan Kondisi Lapangan</label>
          <input type="text" id="lwKet" placeholder="Contoh: Air meluap ke jalan, kendaraan roda dua sulit melintas" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm focus:border-rose-600 outline-none">
        </div>
        <div class="flex justify-end gap-2 pt-3 border-t border-slate-100">
          <button type="button" onclick="tutupModalLaporWarga()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</button>
          <button type="submit" id="btnSubmitLaporWarga" class="px-4 py-2 text-xs font-bold bg-rose-600 hover:bg-rose-700 text-white rounded-lg shadow-sm transition">Kirim Laporan Banjir</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Publik: Konfirmasi Pilih Rute Evakuasi & Input Jumlah Pengungsi -->
  <div id="modalEvakuasiWarga" class="hidden fixed inset-0 bg-slate-900/65 backdrop-blur-xs z-[1140] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-md w-full overflow-hidden shadow-2xl border border-slate-200">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-emerald-500 flex items-center justify-between">
        <div>
          <h3 class="font-bold text-sm">Konfirmasi Pilih Rute &amp; Jumlah Pengungsi</h3>
          <p class="text-[11px] text-slate-300">1 perwakilan cukup menginput jumlah anggota keluarga/rombongan.</p>
        </div>
        <button type="button" onclick="tutupModalEvakuasi()" class="text-slate-300 hover:text-white text-xl leading-none ml-3">&times;</button>
      </div>
      <form id="formEvakuasiWarga" onsubmit="kirimPilihRuteEvakuasi(event)" class="p-5 space-y-3.5">
        <input type="hidden" id="evakPoskoId">
        <input type="hidden" id="evakTujuanTes">
        <input type="hidden" id="evakTitikAwalId">
        <input type="hidden" id="evakNamaAsal">

        <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="text-[11px] text-slate-500 font-semibold">Posko TES Tujuan</span>
            <span id="evakStatusBadge" class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800">Aktif</span>
          </div>
          <div id="evakPoskoNamaLabel" class="font-extrabold text-sm text-[#0b2545]">-</div>
          <div id="evakAsalLabel" class="text-[11px] text-slate-600">Asal: -</div>
          <div class="pt-1">
            <div class="flex justify-between text-[11px] font-semibold text-slate-700 mb-1">
              <span id="evakTerisiText">Terisi: 0 / 350 jiwa</span>
              <span id="evakSisaText" class="text-emerald-700">Sisa: 350 jiwa</span>
            </div>
            <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
              <div id="evakProgressBar" class="h-full bg-emerald-500 transition-all" style="width: 0%"></div>
            </div>
          </div>
        </div>

        <div id="evakAlertBox" class="hidden p-3 rounded-xl text-xs space-y-2"></div>

        <div>
          <label for="evakJumlahOrang" class="text-xs font-semibold text-slate-700">Jumlah Orang yang Akan Evakuasi (Jiwa)</label>
          <div class="flex items-center gap-2 mt-1">
            <input type="number" id="evakJumlahOrang" min="1" max="500" value="1" required class="w-24 px-3 py-2 border border-slate-300 rounded-lg text-sm font-extrabold text-center text-[#0b2545] focus:border-[#0e3468] outline-none">
            <div class="flex flex-wrap gap-1">
              <button type="button" onclick="setJumlahEvak(1)" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700">1 Org</button>
              <button type="button" onclick="setJumlahEvak(4)" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700">4 (Keluarga)</button>
              <button type="button" onclick="setJumlahEvak(10)" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700">10 (RT)</button>
              <button type="button" onclick="setJumlahEvak(50)" class="px-2 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-bold text-slate-700">50</button>
            </div>
          </div>
        </div>

        <div>
          <label for="evakKoordinator" class="text-xs font-semibold text-slate-700">Nama Perwakilan / Koordinator <span class="text-slate-400 font-normal">(opsional)</span></label>
          <input type="text" id="evakKoordinator" placeholder="Contoh: Bpk. Budi / Keluarga RT 04" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-xs focus:border-[#0e3468] outline-none">
        </div>

        <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
          <button type="button" onclick="tutupModalEvakuasi()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-100 rounded-lg transition">Batal</button>
          <button type="submit" id="btnSubmitEvakuasi" class="px-4 py-2 text-xs font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg shadow-sm transition">Konfirmasi &amp; Isi Kapasitas TES</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Modal Demo: Tambah Periode Curah Hujan Baru (Form / Upload CSV) -->
  <div id="modalCurahHujan" class="hidden fixed inset-0 bg-slate-900/60 backdrop-blur-xs z-[1100] flex items-center justify-center p-4">
    <div class="bg-white rounded-2xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col">
      <div class="bg-[#0b2545] text-white px-5 py-3.5 border-b-2 border-[#f26522] flex items-center justify-between shrink-0">
        <div>
          <h3 class="font-bold text-sm">Tambah Periode Curah Hujan Baru (Demo Runtun Waktu)</h3>
          <p class="text-[11px] text-slate-300">Data baru langsung memperbarui peta koroplet, Time Slider, dan grafik tren secara real-time.</p>
        </div>
        <button onclick="tutupModalCurahHujan()" class="text-slate-300 hover:text-white text-xl leading-none ml-3">&times;</button>
      </div>

      <!-- Tab Switcher Form vs CSV -->
      <div class="px-5 pt-3 border-b border-slate-200 flex gap-2 bg-slate-50 shrink-0">
        <button id="tabChForm" onclick="setTabCH('form')" class="px-3.5 py-2 text-xs font-bold border-b-2 border-[#f26522] text-[#0b2545]">Input Form 20 Kecamatan</button>
        <button id="tabChCsv" onclick="setTabCH('csv')" class="px-3.5 py-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800">Upload / Import CSV</button>
      </div>

      <div class="p-5 overflow-y-auto scroll-slim space-y-3.5 flex-1">
        <div id="chModalAlert" class="hidden p-2.5 rounded-lg text-xs font-semibold"></div>

        <!-- Panel Tab 1: Form Input -->
        <div id="panelChForm" class="space-y-3">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div>
              <label class="text-xs font-semibold text-slate-600">Periode Baru (YYYY-MM)</label>
              <input type="text" id="chInputPeriode" value="2026-11" placeholder="2026-11" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm font-bold text-[#0b2545] focus:border-[#0e3468] outline-none">
            </div>
            <div>
              <label class="text-xs font-semibold text-slate-600">Status / Label Keterangan</label>
              <select id="chInputKeterangan" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-sm font-semibold text-slate-700 focus:border-[#0e3468] outline-none">
                <option value="SIMULASI">SIMULASI (Demo Presentasi)</option>
                <option value="Data Asli (CHIRPS v2.0)">Data Asli (CHIRPS v2.0)</option>
              </select>
            </div>
          </div>

          <!-- Pengisi Cepat 20 Kecamatan -->
          <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 flex flex-wrap items-center gap-2 justify-between">
            <div class="flex items-center gap-2">
              <span class="text-xs font-semibold text-slate-600">Isi Cepat (mm/bln):</span>
              <input type="number" id="chNilaiDasar" value="320" min="0" max="1500" class="w-24 px-2.5 py-1 border border-slate-300 rounded-lg text-xs font-bold text-slate-800">
            </div>
            <div class="flex gap-1.5">
              <button type="button" onclick="isiCepatKecamatanCH(true)" class="px-2.5 py-1.5 rounded-lg bg-[#0e3468] hover:bg-[#09203f] text-white text-[11px] font-semibold transition">Terapkan + Variasi</button>
              <button type="button" onclick="isiCepatKecamatanCH(false)" class="px-2.5 py-1.5 rounded-lg bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-[11px] font-semibold transition">Samakan Semua</button>
            </div>
          </div>

          <div>
            <div class="text-xs font-semibold text-slate-600 mb-1.5">Nilai Curah Hujan per Kecamatan (mm/bulan)</div>
            <div id="chGridKecamatan" class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-60 overflow-y-auto scroll-slim pr-1"></div>
          </div>
        </div>

        <!-- Panel Tab 2: Upload CSV -->
        <div id="panelChCsv" class="hidden space-y-3">
          <div class="bg-sky-50 border border-sky-200 rounded-xl p-3.5 text-xs text-slate-700 space-y-1.5">
            <div class="font-bold text-[#0b2545]">Format File CSV yang Didukung</div>
            <p>Header kolom: <code class="bg-white px-1.5 py-0.5 rounded border border-sky-200 font-mono text-[11px]">nama_kecamatan,periode,curah_hujan_mm,keterangan</code></p>
            <p class="text-[11px] text-slate-600">Contoh baris: <code class="font-mono">"KEMILING",2026-11,365.4,SIMULASI</code></p>
            <div class="pt-1">
              <a id="linkTemplateCsvCH" href="/api/curah-hujan/template-csv?periode=2026-11" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white hover:bg-sky-100 border border-sky-300 text-[#0e3468] font-bold text-[11px] transition">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/></svg>
                Unduh Template CSV (2026-11)
              </a>
            </div>
          </div>
          <div>
            <label class="text-xs font-semibold text-slate-600">Pilih File CSV (.csv)</label>
            <input type="file" id="chCsvFile" accept=".csv,text/csv" class="w-full mt-1.5 block text-xs text-slate-700 file:mr-3 file:py-2 file:px-3.5 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-[#0e3468] file:text-white hover:file:bg-[#09203f] border border-slate-300 rounded-lg cursor-pointer">
          </div>
        </div>
      </div>

      <div class="px-5 py-3.5 bg-slate-50 border-t border-slate-200 flex justify-end gap-2 shrink-0">
        <button type="button" onclick="tutupModalCurahHujan()" class="px-4 py-2 text-xs font-semibold text-slate-600 hover:bg-slate-200 rounded-lg transition">Batal</button>
        <button type="button" id="btnSimpanCH" onclick="simpanPeriodeCurahHujan()" class="px-4 py-2 text-xs font-bold bg-[#f26522] hover:bg-[#d95316] text-white rounded-lg shadow-sm transition">Simpan &amp; Perbarui Peta</button>
      </div>
    </div>
  </div>

  <script>
    const map = L.map('map').setView([-5.425, 105.265], 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
      attribution: '&copy; OpenStreetMap | WAY-SIGAP (SI-01) • BIG RBI • BPBD • CHIRPS v3.0'
    }).addTo(map);

    // Komponen Kartografi Wajib: Skala Grafis Metrik (km/m) & Arah Utara (N / U)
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

    // Pastikan ukuran peta selalu sinkron setiap kali ukuran container berubah (termasuk setelah Tailwind CDN & resize/maximize)
    const mapEl = document.getElementById('map');
    const syncMapSize = () => map.invalidateSize({ animate: false });
    if (typeof ResizeObserver !== 'undefined' && mapEl) {
      let resizeRaf = null;
      new ResizeObserver(() => {
        if (resizeRaf) cancelAnimationFrame(resizeRaf);
        resizeRaf = requestAnimationFrame(syncMapSize);
      }).observe(mapEl);
    }
    window.addEventListener('load', () => {
      syncMapSize();
      setTimeout(syncMapSize, 250);
    });
    window.addEventListener('resize', () => {
      syncMapSize();
      setTimeout(syncMapSize, 150);
    });

    // Buat pane khusus agar Jaringan Jalan & Batas Kota rapi di atas poligon kerawanan
    map.createPane('paneMaskKota');
    map.getPane('paneMaskKota').style.zIndex = 390;
    map.getPane('paneMaskKota').style.pointerEvents = 'none';
    map.createPane('paneJalanAtas');
    map.getPane('paneJalanAtas').style.zIndex = 460;
    map.getPane('paneJalanAtas').style.pointerEvents = 'none';
    const canvasJalanRenderer = L.canvas({ pane: 'paneJalanAtas', padding: 0.5 });

    function toggleSidebar() {
      const sb = document.getElementById('appSidebar');
      const ic = document.getElementById('iconToggleSidebar');
      sb.classList.toggle('hidden');
      ic.classList.toggle('rotate-180');
      requestAnimationFrame(syncMapSize);
      setTimeout(syncMapSize, 120);
    }

    const layers = {};
    let daftarTES = [];
    let mode = 'publik';
    let aksi = null;
    let dragMode = false;
    let highlightAltLayer = null;
    let simMarker = null, simRoute = null;
    let pendingAfterLogin = null;
    let csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    @php
      $initialAuthState = [
        'authenticated' => auth()->check(),
        'isAdmin' => auth()->check() && auth()->user()->isAdmin(),
        'user' => auth()->check() ? [
          'id' => auth()->user()->id,
          'name' => auth()->user()->name,
          'email' => auth()->user()->email,
          'role' => auth()->user()->role,
        ] : null,
      ];
    @endphp
    let authState = @json($initialAuthState);

    function updateCsrfToken(token) {
      if (!token) return;
      csrfToken = token;
      const meta = document.querySelector('meta[name="csrf-token"]');
      if (meta) meta.setAttribute('content', token);
    }

    async function apiFetch(url, options = {}) {
      const method = (options.method || 'GET').toUpperCase();
      const headers = new Headers(options.headers || {});
      headers.set('Accept', 'application/json');
      if (method !== 'GET' && method !== 'HEAD') {
        headers.set('X-CSRF-TOKEN', csrfToken);
      }
      const resp = await fetch(url, {
        ...options,
        method,
        headers,
        credentials: 'same-origin',
      });
      if (resp.status === 401 || resp.status === 403) {
        authState = { authenticated: false, isAdmin: false, user: null };
        terapkanTampilanAuth();
      }
      return resp;
    }

    function terapkanTampilanAuth() {
      const isAdm = !!authState?.isAdmin;
      const lockIcon = document.getElementById('iconAdminLock');
      if (lockIcon) lockIcon.classList.toggle('hidden', isAdm);

      const pill = document.getElementById('adminSessionPill');
      const nameEl = document.getElementById('adminUserName');
      if (pill) {
        pill.classList.toggle('hidden', !isAdm);
        pill.classList.toggle('lg:flex', isAdm);
      }
      if (nameEl) nameEl.innerText = authState?.user?.name || 'Admin';

      const btnLogout = document.getElementById('btnLogoutAdmin');
      if (btnLogout) {
        btnLogout.classList.toggle('hidden', !isAdm);
        btnLogout.classList.toggle('flex', isAdm);
      }

      // Tombol Simulasi Rute & Lapor Banjir selalu aktif bagi Masyarakat (tanpa login)
      const btnLapor = document.getElementById('btnLaporBanjir');
      const btnSim = document.getElementById('btnSimulasiRute');
      if (btnLapor) btnLapor.classList.remove('hidden');
      if (btnSim) btnSim.classList.remove('col-span-2');

      const wrapCH = document.getElementById('wrapCrudCurahHujan');
      const infoCH = document.getElementById('infoReadOnlyCH');
      const btnFloatCH = document.getElementById('btnInputPeriodeFloating');
      if (wrapCH) wrapCH.classList.toggle('hidden', !isAdm);
      if (infoCH) infoCH.classList.toggle('hidden', isAdm);
      if (btnFloatCH) btnFloatCH.classList.toggle('hidden', !isAdm);

      if (!isAdm && mode === 'admin') {
        mode = 'publik';
        dragMode = false;
        const chkDrag = document.getElementById('chkDrag');
        if (chkDrag) chkDrag.checked = false;
        document.getElementById('panelAdmin')?.classList.add('hidden');
        document.getElementById('btnModePublik').className = 'px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition';
        document.getElementById('btnModeAdmin').className = 'flex items-center gap-1.5 px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      }
    }

    function bukaModalLoginAdmin(afterLoginAction = null, errorMsg = '') {
      pendingAfterLogin = afterLoginAction;
      const alertEl = document.getElementById('loginAdminAlert');
      if (errorMsg) {
        alertEl.innerText = errorMsg;
        alertEl.classList.remove('hidden');
      } else {
        alertEl.classList.add('hidden');
      }
      document.getElementById('modalLoginAdmin').classList.remove('hidden');
      setTimeout(() => document.getElementById('loginEmail')?.focus(), 50);
    }

    function tutupModalLoginAdmin() {
      pendingAfterLogin = null;
      document.getElementById('modalLoginAdmin').classList.add('hidden');
      const pw = document.getElementById('loginPassword');
      if (pw) pw.value = '';
    }

    async function submitLoginAdmin(e) {
      e.preventDefault();
      const btn = document.getElementById('btnSubmitLoginAdmin');
      const alertEl = document.getElementById('loginAdminAlert');
      const email = document.getElementById('loginEmail').value.trim();
      const password = document.getElementById('loginPassword').value;

      btn.disabled = true;
      btn.innerText = 'Memeriksa...';
      alertEl.classList.add('hidden');

      try {
        const resp = await apiFetch('/api/auth/login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ email, password })
        });
        const json = await resp.json();
        if (json.csrf_token) updateCsrfToken(json.csrf_token);

        if (!resp.ok || !json.is_admin) {
          alertEl.innerText = json.message || 'Login gagal. Pastikan akun memiliki role Admin.';
          alertEl.classList.remove('hidden');
          return;
        }

        authState = {
          authenticated: true,
          isAdmin: true,
          user: json.user,
        };
        const nextAction = pendingAfterLogin;
        tutupModalLoginAdmin();
        terapkanTampilanAuth();
        tampilToast(`Berhasil login sebagai ${json.user?.name || 'Admin'}. Mode Admin aktif.`, 'success');

        if (nextAction === 'admin_mode') {
          setMode('admin');
        } else if (nextAction === 'curah_hujan') {
          bukaModalCurahHujan();
        } else {
          setMode('admin');
        }
      } catch (err) {
        alertEl.innerText = 'Terjadi kesalahan jaringan saat menghubungi server.';
        alertEl.classList.remove('hidden');
      } finally {
        btn.disabled = false;
        btn.innerText = 'Masuk Admin';
      }
    }

    let toastTimer = null;
    function tampilToast(pesan, tipe = 'info') {
      const el = document.getElementById('toastNotif');
      if (!el) return;
      const styles = {
        success: 'bg-emerald-700 text-white border-emerald-500',
        info: 'bg-[#0b2545] text-white border-[#f26522]',
        warning: 'bg-amber-600 text-white border-amber-400',
        error: 'bg-rose-700 text-white border-rose-500',
      };
      const icon = tipe === 'success' ? '✓' : (tipe === 'error' ? '✕' : 'ℹ');
      el.className = `fixed bottom-5 right-5 z-[1200] max-w-sm px-4 py-3 rounded-xl shadow-2xl border text-xs font-semibold flex items-center gap-2.5 transition-all ${styles[tipe] || styles.info}`;
      el.innerHTML = `<span class="w-5 h-5 rounded-full bg-white/20 flex items-center justify-center font-extrabold shrink-0">${icon}</span><span>${pesan}</span>`;
      el.classList.remove('hidden');
      if (toastTimer) clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.add('hidden'), 3800);
    }

    function bukaModalKonfirmasiLogout() {
      const namaEl = document.getElementById('logoutAdminName');
      if (namaEl) namaEl.innerText = authState.user?.name || 'Admin';
      document.getElementById('modalKonfirmasiLogout')?.classList.remove('hidden');
    }

    function tutupModalKonfirmasiLogout() {
      document.getElementById('modalKonfirmasiLogout')?.classList.add('hidden');
    }

    async function logoutAdmin() {
      const btn = document.getElementById('btnConfirmLogoutAdmin');
      if (btn) { btn.disabled = true; btn.innerText = 'Keluar...'; }
      try {
        const resp = await apiFetch('/api/auth/logout', { method: 'POST' });
        const json = await resp.json();
        if (json.csrf_token) updateCsrfToken(json.csrf_token);
      } catch (err) {} finally {
        if (btn) { btn.disabled = false; btn.innerText = 'Ya, Keluar'; }
      }
      tutupModalKonfirmasiLogout();
      authState = { authenticated: false, isAdmin: false, user: null };
      terapkanTampilanAuth();
      setMode('publik');
      tampilToast('Anda berhasil keluar dari sesi Admin. Kembali ke Mode Masyarakat (Hanya Baca).', 'info');
    }

    function setMode(m) {
      if (m === 'admin' && !authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      mode = m;
      setAksi(null);
      document.getElementById('panelAdmin').classList.toggle('hidden', m !== 'admin');
      document.getElementById('btnModePublik').className = m === 'publik'
        ? 'px-3 py-1.5 rounded-md bg-[#f26522] text-white font-semibold shadow-sm transition'
        : 'px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      document.getElementById('btnModeAdmin').className = m === 'admin'
        ? 'flex items-center gap-1.5 px-3 py-1.5 rounded-md bg-amber-500 text-slate-950 font-semibold shadow-sm transition'
        : 'flex items-center gap-1.5 px-3 py-1.5 rounded-md text-slate-300 hover:text-white font-semibold transition';
      if (m === 'publik') { dragMode = false; document.getElementById('chkDrag').checked = false; }
      muatTES();
      muatBanjir();
      if (m === 'admin' && authState.isAdmin) {
        muatLaporanWargaAdmin();
        muatRingkasanEvakuasiAdmin();
        muatMonitoringBanjirJalur();
      }
    }

    function setAksi(a) {
      if (a && ['tambah_tes', 'tambah_banjir'].includes(a) && !authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode', 'Silakan login sebagai Admin untuk menambah Posko TES atau Titik Banjir resmi.');
        return;
      }
      aksi = a;
      const picking = !!a;
      map.getContainer().classList.toggle('mode-pilih-titik', picking);
      const b = document.getElementById('bannerAksi');
      if (!a) { b.classList.add('hidden'); map.getContainer().style.cursor = ''; return; }
      map.closePopup();
      b.classList.remove('hidden');
      map.getContainer().style.cursor = 'crosshair';
      const msg = {
        simulasi: 'Klik lokasi Anda di peta untuk mencari rute tercepat...',
        tambah_tes: 'Klik posisi Posko TES baru di peta...',
        tambah_banjir: 'Klik posisi Titik Banjir baru di peta...',
        lapor_banjir: 'Klik lokasi genangan banjir yang ingin dilaporkan...'
      };
      document.getElementById('labelAksi').innerText = msg[a] || 'Klik pada peta...';
    }

    function toggleDrag(v) {
      if (v && !authState.isAdmin) {
        document.getElementById('chkDrag').checked = false;
        dragMode = false;
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      dragMode = v;
      muatTES();
      muatBanjir();
    }

    function infoZona(p) {
      const s = String(p?.kelas_rawan || JSON.stringify(p || {})).toLowerCase();
      if (s.includes('tinggi') || s.includes('bahaya') || s.includes('merah')) {
        return { fillColor: '#ef4444', color: '#b91c1c', label: 'Zona Bahaya (0–250 m)', order: 3 };
      }
      if (s.includes('sedang') || s.includes('kuning')) {
        return { fillColor: '#facc15', color: '#ca8a04', label: 'Zona Sedang (250–500 m)', order: 2 };
      }
      if (s.includes('rendah') || s.includes('aman') || s.includes('hijau')) {
        return { fillColor: '#22c55e', color: '#15803d', label: 'Zona Aman (500–1000 m)', order: 1 };
      }
      if (s.includes('0-250') || s.includes('0 - 250')) {
        return { fillColor: '#ef4444', color: '#b91c1c', label: 'Zona Bahaya (0–250 m)', order: 3 };
      }
      if (s.includes('250-500') || s.includes('250 - 500')) {
        return { fillColor: '#facc15', color: '#ca8a04', label: 'Zona Sedang (250–500 m)', order: 2 };
      }
      return { fillColor: '#22c55e', color: '#15803d', label: 'Zona Aman (500–1000 m)', order: 1 };
    }

    function warnaZona(p) {
      return infoZona(p).fillColor;
    }

    function styleRuteWaktu(waktuMenit) {
      const w = parseFloat(waktuMenit ?? 0);
      if (w <= 8) {
        return { color: '#c084fc', weight: 3.6, kelas: 'Cepat (≤ 8 mnt)', badge: 'bg-purple-100 text-purple-800' };
      }
      if (w <= 12) {
        return { color: '#9333ea', weight: 4.4, kelas: 'Sedang (8–12 mnt)', badge: 'bg-purple-200 text-purple-900' };
      }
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
      if (geom.type === 'Polygon') {
        return hitungCentroidRing(geom.coordinates?.[0]);
      }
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

    let rekapBanjirLive = {};
    let kecamatanFeaturesCache = [];
    let lastBanjirRawFeatures = null;
    let lastLabelPeriodeBanjir = 'Semua Tahun (2022–2026)';
    let tesById = {};
    let tesByName = {};
    let adminHighlightJalurLayer = null;
    let adminHighlightBanjirLayer = null;
    let lastMonitoringJalurData = [];

    function bangunLayerProporsional() {
      if (!kecamatanFeaturesCache.length || !lastBanjirRawFeatures) return;
      if (layers.proporsional) {
        map.removeLayer(layers.proporsional);
        layers.proporsional = null;
      }

      const normKey = (s) => String(s || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
      const counts = {};
      lastBanjirRawFeatures.forEach(f => {
        let k = f.properties?.kecamatan;
        if (!k || k === '-' || k === 'Bandar Lampung' || k === 'Wilayah Bandar Lampung') {
          const coords = f.geometry?.coordinates;
          if (coords && coords.length >= 2) {
            k = cariKecamatanDariKoordinat(coords[0], coords[1]) || k;
          }
        }
        const kn = normKey(k);
        if (kn) counts[kn] = (counts[kn] || 0) + 1;
      });

      const items = [];
      kecamatanFeaturesCache.forEach(f => {
        const nama = f.properties?.nama_kecamatan || '';
        const kn = normKey(nama);
        const jml = counts[kn] || 0;
        if (jml <= 0) return;
        const c = hitungCentroidPoligon(f.geometry);
        if (!c) return;
        items.push({
          nama,
          jml,
          luas: f.properties?.luas_km2 ?? '-',
          risiko: f.properties?.tingkat_risiko_wilayah ?? '-',
          lat: c.lat,
          lng: c.lng,
        });
      });

      // Urutkan terbesar -> terkecil agar lingkaran kecil tetap di atas & mudah diklik
      items.sort((a, b) => b.jml - a.jml);

      const markers = items.map(it => {
        // Simbol proporsional tanpa kelas (P3): luas lingkaran A = pi*r^2 sebanding dengan jml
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
        cm.bindTooltip(
          `<b>Kec. ${it.nama}</b><br><span class="text-rose-700 font-bold">${it.jml} kejadian banjir</span> <span class="text-[10px] text-slate-500">(Proporsional P3)</span>`,
          { sticky: true }
        );
        cm.bindPopup(`
          <div class="text-xs space-y-1 min-w-[195px]">
            <div class="font-extrabold text-sm text-[#0b2545]">Kec. ${it.nama}</div>
            <div>Jumlah Kejadian (${lastLabelPeriodeBanjir}): <b class="text-rose-700">${it.jml} kejadian</b></div>
            <div>Luas Wilayah: <b>${it.luas} km²</b> • Risiko: <b>${it.risiko}</b></div>
            <div class="text-[10px] text-slate-500 pt-1 border-t border-slate-100">Simbol proporsional tanpa kelas (P3): luas lingkaran sebanding langsung dengan jumlah kejadian banjir.</div>
          </div>
        `);
        return cm;
      });

      layers.proporsional = L.featureGroup(markers);
      if (document.getElementById('chkLayerProporsional')?.checked !== false) {
        layers.proporsional.addTo(map);
      }
    }

    function setJumlahOrangDSS(n) {
      const inp = document.getElementById('inputJumlahOrangDSS');
      if (inp) inp.value = n;
      const selVal = document.getElementById('selectTitikAwal')?.value;
      if (selVal) muatRekomendasi(selVal, false);
    }

    async function fetchJsonSafe(url) {
      const resp = await fetch(url);
      if (!resp.ok) throw new Error(`HTTP ${resp.status} pada ${url}`);
      return await resp.json();
    }

    async function initLayers() {
      if (!map.getPane('paneBatasKecamatan')) {
        map.createPane('paneBatasKecamatan');
        map.getPane('paneBatasKecamatan').style.zIndex = 402;
      }
      if (!map.getPane('paneAlertBanjir')) {
        map.createPane('paneAlertBanjir');
        map.getPane('paneAlertBanjir').style.zIndex = 408;
        map.getPane('paneAlertBanjir').style.pointerEvents = 'none';
      }
      if (!map.getPane('paneZona')) {
        map.createPane('paneZona');
        map.getPane('paneZona').style.zIndex = 410;
        map.getPane('paneZona').style.pointerEvents = 'none';
      }
      if (!map.getPane('paneSungai')) {
        map.createPane('paneSungai');
        map.getPane('paneSungai').style.zIndex = 465;
        map.getPane('paneSungai').style.pointerEvents = 'none';
      }
      if (!map.getPane('paneRute')) {
        map.createPane('paneRute');
        map.getPane('paneRute').style.zIndex = 470;
      }
      if (!map.getPane('paneProporsional')) {
        map.createPane('paneProporsional');
        map.getPane('paneProporsional').style.zIndex = 472;
      }

      // 1. Batas 20 Kecamatan + Detail Wilayah
      try {
        const kec = await fetchJsonSafe('/api/layers/kecamatan');
        kecamatanFeaturesCache = kec?.features || [];
        layers.kecamatan = L.geoJSON(kec, {
          pane: 'paneBatasKecamatan',
          style: f => ({
            color: '#334155', weight: 1.4,
            fillColor: f.properties.tingkat_risiko_wilayah === 'Tinggi' ? '#fecaca' : '#e2e8f0',
            fillOpacity: 0.18
          }),
          onEachFeature: (f, l) => {
            const p = f.properties;
            l.bindTooltip(`<b>Kec. ${p.nama_kecamatan}</b>`, { sticky: true });
            l.bindPopup(`<div class="text-xs space-y-1"><b class="text-sm text-[#0b2545]">Kec. ${p.nama_kecamatan}</b><div>Luas Wilayah: <b>${p.luas_km2} km²</b></div><div>Tingkat Risiko: <b>${p.tingkat_risiko_wilayah}</b></div></div>`);
            l.on('click', () => {
              if (aksi) return;
              const kNorm = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
              const jmlBanjir = rekapBanjirLive[kNorm] ?? p.jml_titik_banjir ?? 0;
              document.getElementById('infoWilayahKosong').classList.add('hidden');
              const box = document.getElementById('infoWilayahIsi');
              box.classList.remove('hidden');
              const badge = p.tingkat_risiko_wilayah === 'Tinggi' ? 'bg-rose-100 text-rose-700' : (p.tingkat_risiko_wilayah === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700');
              box.innerHTML = `
                <div class="flex items-center justify-between border-b border-slate-100 pb-2">
                  <span class="font-extrabold text-sm text-[#0b2545]">Kec. ${p.nama_kecamatan}</span>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge}">Risiko ${p.tingkat_risiko_wilayah}</span>
                </div>
                <div class="grid grid-cols-2 gap-2 pt-1">
                  <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">Luas Wilayah</span>
                    <b class="text-sm text-slate-800">${p.luas_km2} km²</b>
                  </div>
                  <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
                    <span class="text-[10px] text-slate-500 block">Kejadian Banjir</span>
                    <b class="text-sm text-rose-600">${jmlBanjir} Titik</b>
                  </div>
                </div>
              `;
            });
          }
        });
        if (document.getElementById('chkLayerKecamatan')?.checked !== false) {
          layers.kecamatan.addTo(map);
        }

        // Outline Tegas Batas Kecamatan (ikut toggle checkbox Batas 20 Kecamatan!) & Efek Masking Luar Kota
        if (kec && kec.features) {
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
          kec.features.forEach(f => {
            const g = f.geometry;
            if (!g) return;
            if (g.type === 'Polygon') holes.push(g.coordinates[0]);
            else if (g.type === 'MultiPolygon') g.coordinates.forEach(p => holes.push(p[0]));
          });
          if (holes.length > 0) {
            L.geoJSON({
              type: 'Feature',
              geometry: { type: 'Polygon', coordinates: [worldRing, ...holes] }
            }, {
              pane: 'paneMaskKota',
              interactive: false,
              style: { color: 'transparent', fillColor: '#0f172a', fillOpacity: 0.28 }
            }).addTo(map);
          }
        }
        bangunLayerProporsional();
        bangunLayerDaerahBanjirAktif();
      } catch (e) { console.warn('Gagal muat layer kecamatan:', e); }

      // 2. Titik Awal Evakuasi & Dropdown Rekomendasi Kebijakan (Prioritas utama agar filter tidak pernah kosong!)
      try {
        const awal = await fetchJsonSafe('/api/layers/titik-awal');
        const sel = document.getElementById('selectTitikAwal');
        sel.innerHTML = '<option value="">-- Pilih Titik Awal Evakuasi --</option>';
        layers.titikAwal = L.geoJSON(awal, {
          pointToLayer: (f, latlng) => {
            const icon = L.divIcon({
              html: '<div style="background:#f59e0b;width:15px;height:15px;border-radius:50%;border:2.5px solid #ffffff;box-shadow:0 0 0 1.5px #92400e,0 2px 6px rgba(0,0,0,0.45);cursor:pointer;"></div>',
              className: '',
              iconSize: [15, 15],
              iconAnchor: [7.5, 7.5]
            });
            return L.marker(latlng, { icon, zIndexOffset: 580 });
          },
          onEachFeature: (f, l) => {
            const p = f.properties;
            l.bindTooltip(`<b>Titik Awal #${p.id}:</b> ${p.nama_titik}`, { sticky: true });
            l.bindPopup(`<b>Titik Awal #${p.id}: ${p.nama_titik}</b><br><span class="text-[11px] text-slate-600">3 alternatif rekomendasi Posko TES telah dimuat di sidebar.</span>`);
            l.on('click', () => { sel.value = p.id; muatRekomendasi(p.id, true); });
            const opt = document.createElement('option');
            opt.value = p.id;
            opt.text = `${p.id}. ${p.nama_titik}`;
            sel.appendChild(opt);
          }
        });
        if (document.getElementById('chkLayerTitikAwal')?.checked !== false) {
          layers.titikAwal.addTo(map);
        }

        if (awal.features.length > 0) {
          sel.value = awal.features[0].properties.id;
          muatRekomendasi(sel.value, false);
        }
      } catch (e) { console.warn('Gagal muat titik awal evakuasi:', e); }

      // 3. Rute Utama (Peringkat 1) dengan Graduated Colors Sequential Ungu 3 Kelas Manual berdasarkan waktu tempuh (P6)
      try {
        const rute = await fetchJsonSafe('/api/layers/rute');
        const utama = { type: 'FeatureCollection', features: (rute.features || []).filter(x => x.properties.peringkat_alternatif == 1) };
        const ruteCasing = L.geoJSON(utama, {
          pane: 'paneRute',
          interactive: false,
          style: f => {
            const st = styleRuteWaktu(f.properties.waktu_menit);
            return { color: '#ffffff', weight: st.weight + 2.4, opacity: 0.85 };
          }
        });
        const ruteGaris = L.geoJSON(utama, {
          pane: 'paneRute',
          style: f => {
            const st = styleRuteWaktu(f.properties.waktu_menit);
            return { color: st.color, weight: st.weight, opacity: 0.96 };
          },
          onEachFeature: (f, l) => {
            const p = f.properties;
            const st = styleRuteWaktu(p.waktu_menit);
            const infoHtml = `
              <div class="text-xs space-y-1">
                <div class="font-extrabold text-[#0b2545] text-sm">${p.nama_asal} → ${p.tujuan_tes}</div>
                <div class="flex items-center gap-1.5 flex-wrap">
                  <span>Jarak: <b>${p.jarak_km} km</b></span>
                  <span>• Estimasi: <b>${p.waktu_menit} menit</b></span>
                  <span class="px-1.5 py-0.5 rounded text-[10px] font-bold ${st.badge}">${st.kelas}</span>
                </div>
                <div>Lintas Zona Rawan: <b class="${p.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${p.persen_lintas_zona_rawan}%</b></div>
                <div class="text-[10px] text-slate-500">${p.rekomendasi_kebijakan || 'Rute Evakuasi Utama (P6)'}</div>
              </div>`;
            l.bindTooltip(`<b>${p.nama_asal} → ${p.tujuan_tes}</b><br>${p.jarak_km} km • <b>${p.waktu_menit} mnt</b> (${st.kelas})`, { sticky: true });
            l.bindPopup(infoHtml);
          }
        });
        layers.rute = L.featureGroup([ruteCasing, ruteGaris]);
        if (document.getElementById('chkLayerRute')?.checked !== false) {
          layers.rute.addTo(map);
        }
      } catch (e) { console.warn('Gagal muat rute evakuasi:', e); }

      // 4. Zona Kerawanan Banjir (P4: 3 Kelas Manual Sequential Oranye-Merah, non-interaktif agar hover/klik tembus ke kecamatan)
      try {
        const zona = await fetchJsonSafe('/api/layers/zona');
        const sortedZona = {
          type: 'FeatureCollection',
          features: [...(zona.features || [])].sort((a, b) => infoZona(a.properties).order - infoZona(b.properties).order)
        };
        layers.zona = L.geoJSON(sortedZona, {
          pane: 'paneZona',
          interactive: false,
          style: f => {
            const iz = infoZona(f.properties);
            return { color: iz.color, weight: 0.65, fillColor: iz.fillColor, fillOpacity: 0.45 };
          }
        });
        if (document.getElementById('chkLayerZona')?.checked !== false) {
          layers.zona.addTo(map);
        }
      } catch (e) { console.warn('Gagal muat zona kerawanan:', e); }

      // 5. Jaringan Sungai (warna cyan kontras tinggi di atas koroplet CHIRPS agar jelas terlihat saat di-toggle)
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
      } catch (e) { console.warn('Gagal muat jaringan sungai:', e); }

      // 6. Jaringan Jalan Kota dimuat dari aset statis ringkas (3 MB, kompatibel Vercel CDN & lokal) dengan Canvas renderer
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
          const chkJalan = document.getElementById('chkJalan');
          if (!chkJalan || chkJalan.checked) {
            layers.jalan.addTo(map);
          }
        })
        .catch(e => console.warn('Gagal muat jaringan jalan:', e));
    }

    async function muatRekomendasi(id, fokusDanPopup = false) {
      if (!id) return;
      const jmlOrang = Math.max(1, parseInt(document.getElementById('inputJumlahOrangDSS')?.value || '1', 10) || 1);
      const res = await fetchJsonSafe(`/api/rekomendasi/${id}?jumlah_orang=${jmlOrang}`);
      const box = document.getElementById('hasilRekomendasi');
      box.innerHTML = '';
      if (highlightAltLayer) map.removeLayer(highlightAltLayer);

      // Banner pengalihan jika seluruh 3 alternatif utama penuh/tidak cukup untuk rombongan
      if (res.semua_penuh) {
        const warnBox = document.createElement('div');
        warnBox.className = 'p-2.5 rounded-lg bg-amber-50 border border-amber-300 text-[11px] text-amber-900 space-y-1.5';
        if (res.pengalihan_lain) {
          const pl = res.pengalihan_lain;
          warnBox.innerHTML = `
            <div class="font-bold text-rose-700">⚠ 3 Posko Utama Penuh / Tidak Cukup (${jmlOrang} orang)</div>
            <div>Rekomendasi pengalihan otomatis: <b>${pl.nama_tes}</b> (Sisa <b>${pl.sisa_kapasitas}/${pl.kapasitas_maks} jiwa</b>).</div>
            <button type="button" onclick="bukaModalEvakuasi({ posko_tes_id: ${pl.posko_tes_id}, tujuan_tes: '${pl.nama_tes.replace(/'/g, "\\'")}', titik_awal_id: ${id}, nama_asal: 'Pengalihan Otomatis', jumlah_orang: ${jmlOrang} })" class="w-full py-1.5 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition">
              Pilih Posko Pengalihan (${pl.nama_tes})
            </button>`;
        } else {
          warnBox.innerHTML = `<div class="font-bold text-rose-700">⚠ Semua Posko TES saat ini penuh atau sisa kapasitasnya &lt; ${jmlOrang} orang.</div><div>Coba kurangi jumlah rombongan per posko (pecah ke beberapa posko) atau hubungi petugas BPBD.</div>`;
        }
        box.appendChild(warnBox);
      }

      res.alternatif.forEach((alt, idx) => {
        const isUtama = alt.status_rekomendasi === 'DIREKOMENDASIKAN UTAMA';
        const isDialihkan = !alt.cukup_untuk_rombongan;
        const pct = Math.min(100, Math.round(alt.persen_terisi ?? 0));
        const barColor = pct >= 95 ? 'bg-rose-600' : (pct >= 70 ? 'bg-amber-500' : 'bg-emerald-500');
        const banjirBadge = (alt.jumlah_banjir_di_jalur > 0)
          ? `<span class="px-1.5 py-0.5 rounded bg-rose-100 text-rose-700 font-bold text-[9px]">⚠ ${alt.jumlah_banjir_di_jalur} banjir di jalur</span>`
          : `<span class="px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-700 font-bold text-[9px]">Jalur Bebas Banjir</span>`;

        const card = document.createElement('div');
        card.className = `p-2.5 rounded-lg border text-xs cursor-pointer transition space-y-1.5 ${isUtama ? 'bg-emerald-50/60 border-emerald-500 ring-1 ring-emerald-500' : (isDialihkan ? 'bg-rose-50/80 border-rose-200' : 'bg-white border-slate-200 hover:border-blue-400')}`;
        card.innerHTML = `
          <div class="flex items-center justify-between gap-2">
            <span class="font-bold truncate ${isUtama ? 'text-emerald-800' : (isDialihkan ? 'text-rose-700' : 'text-slate-700')}">Alternatif #${idx + 1}: ${alt.tujuan_tes}</span>
            <span class="text-[9px] px-1.5 py-0.5 rounded font-bold shrink-0 ${isUtama ? 'bg-emerald-600 text-white' : (isDialihkan ? 'bg-rose-600 text-white' : 'bg-slate-200 text-slate-700')}">${alt.status_rekomendasi}</span>
          </div>
          <div class="grid grid-cols-3 gap-1 text-[11px] text-slate-600">
            <div>Jarak: <b>${alt.jarak_km} km</b></div>
            <div>Rawan: <b class="${alt.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${alt.persen_lintas_zona_rawan}%</b></div>
            <div>Sisa: <b class="${alt.sisa_kapasitas <= 0 ? 'text-rose-600' : 'text-emerald-700'}">${alt.sisa_kapasitas}/${alt.kapasitas_maks}</b></div>
          </div>
          <div>
            <div class="flex items-center justify-between text-[10px] text-slate-500 mb-0.5">
              <span>Terisi: <b>${alt.terisi_saat_ini} jiwa</b> (${pct}%)</span>
              ${banjirBadge}
            </div>
            <div class="w-full h-1.5 bg-slate-200 rounded-full overflow-hidden">
              <div class="h-full ${barColor}" style="width: ${pct}%"></div>
            </div>
          </div>
          <div class="pt-0.5">
            ${isDialihkan
              ? `<button type="button" class="btn-pilih-rute w-full py-1.5 px-2 rounded-lg bg-rose-100 hover:bg-rose-200 text-rose-800 text-[11px] font-bold transition">Posko Penuh / Kurang — Lihat Alternatif</button>`
              : `<button type="button" class="btn-pilih-rute w-full py-1.5 px-2 rounded-lg ${isUtama ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-[#0e3468] hover:bg-[#09203f] text-white'} text-[11px] font-bold shadow-xs transition">✓ Pilih Rute Ini &amp; Daftar (${jmlOrang} Org)</button>`
            }
          </div>
        `;

        const tampilkanRuteAlt = (bukaPopupSekarang) => {
          syncMapSize();
          if (highlightAltLayer) map.removeLayer(highlightAltLayer);
          const popupHtml = `
            <div class="text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <b class="text-sm text-[#0b2545]">Alternatif #${idx + 1}: ${alt.tujuan_tes}</b>
              </div>
              <div>Asal: <b>${alt.nama_asal}</b></div>
              <div>Jarak: <b>${alt.jarak_km} km</b> • Estimasi: <b>${alt.waktu_menit} menit</b></div>
              <div>Lintas Zona Rawan: <b class="${alt.persen_lintas_zona_rawan > 40 ? 'text-rose-600' : 'text-emerald-700'}">${alt.persen_lintas_zona_rawan}%</b> • Banjir di Jalur: <b>${alt.jumlah_banjir_di_jalur} titik</b></div>
              <div>Kapasitas: <b>${alt.terisi_saat_ini}/${alt.kapasitas_maks} jiwa</b> (Sisa: <b>${alt.sisa_kapasitas}</b>)</div>
              <div class="text-[10px] font-bold ${isUtama ? 'text-emerald-700' : (isDialihkan ? 'text-rose-700' : 'text-amber-700')}">${alt.status_rekomendasi}</div>
            </div>`;
          highlightAltLayer = L.geoJSON(alt.geometry, {
            pane: 'paneRute',
            style: { color: isUtama ? '#059669' : (isDialihkan ? '#e11d48' : '#d97706'), weight: 6, opacity: 0.95, dashArray: isDialihkan ? '6,6' : null },
            onEachFeature: (_f, layer) => {
              layer.bindTooltip(`<b>${alt.nama_asal} → ${alt.tujuan_tes}</b><br>${alt.jarak_km} km • Sisa ${alt.sisa_kapasitas} jiwa`, { sticky: true });
              layer.bindPopup(popupHtml);
            }
          }).addTo(map);
          map.fitBounds(highlightAltLayer.getBounds(), { padding: [70, 70] });
          if (bukaPopupSekarang) {
            highlightAltLayer.eachLayer(l => l.openPopup());
          }
        };

        card.onclick = () => tampilkanRuteAlt(true);
        const btnPilih = card.querySelector('.btn-pilih-rute');
        if (btnPilih) {
          btnPilih.onclick = (ev) => {
            ev.stopPropagation();
            tampilkanRuteAlt(false);
            bukaModalEvakuasi({
              posko_tes_id: alt.posko_tes_id,
              tujuan_tes: alt.tujuan_tes,
              titik_awal_id: parseInt(id, 10),
              nama_asal: alt.nama_asal,
              jumlah_orang: jmlOrang,
            });
          };
        }
        box.appendChild(card);
        if (isUtama) tampilkanRuteAlt(fokusDanPopup);
      });
    }

    async function muatTES() {
      if (layers.tes) map.removeLayer(layers.tes);
      const data = await fetchJsonSafe('/api/layers/tes');
      daftarTES = [];
      tesById = {};
      tesByName = {};
      document.getElementById('cntTES').innerText = data.features.length;

      layers.tes = L.geoJSON(data, {
        pointToLayer: (f, latlng) => {
          const p = f.properties;
          const item = {
            id: p.id,
            nama: p.nama_tes,
            latlng,
            kapasitas_maks: p.kapasitas_maks,
            terisi_saat_ini: p.terisi_saat_ini,
            sisa_kapasitas: p.sisa_kapasitas,
            status_operasional: p.status_operasional,
            fasilitas: p.fasilitas,
          };
          tesById[p.id] = item;
          tesByName[p.nama_tes] = item;
          daftarTES.push(item);

          const penuh = (p.status_operasional !== 'Aktif' || p.sisa_kapasitas <= 0);
          const hampirPenuh = !penuh && (p.terisi_saat_ini / Math.max(1, p.kapasitas_maks)) >= 0.8;
          const warna = penuh ? '#dc2626' : (hampirPenuh ? '#d97706' : '#2563eb');
          const labelBadge = penuh ? 'TES PENUH' : `TES ${p.terisi_saat_ini}/${p.kapasitas_maks}`;
          const icon = L.divIcon({
            html: `<div style="background:${warna};color:white;border:2px solid white;border-radius:6px;padding:2px 6px;font-weight:800;font-size:9.5px;white-space:nowrap;box-shadow:0 2px 6px rgba(0,0,0,0.42);">${labelBadge}</div>`,
            className: '', iconSize: [74, 22], iconAnchor: [37, 11]
          });
          const m = L.marker(latlng, { icon, draggable: dragMode && authState.isAdmin, zIndexOffset: 600 });
          m.on('dragend', async e => {
            if (!authState.isAdmin) { muatTES(); return; }
            const pos = e.target.getLatLng();
            const resp = await apiFetch(`/api/tes/${p.id}`, {
              method: 'PUT', headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ lat: pos.lat, lng: pos.lng })
            });
            if (!resp.ok) {
              bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menggeser Posko TES.');
            }
            muatTES();
          });
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const pct = Math.min(100, Math.round((p.terisi_saat_ini / Math.max(1, p.kapasitas_maks)) * 100));
          const penuh = (p.status_operasional !== 'Aktif' || p.sisa_kapasitas <= 0);
          const barCol = penuh ? '#dc2626' : (pct >= 75 ? '#d97706' : '#059669');
          const citizenBtn = `
            <button onclick="bukaModalEvakuasi({ posko_tes_id: ${p.id}, tujuan_tes: '${String(p.nama_tes).replace(/'/g, "\\'")}', nama_asal: 'Pilihan Langsung di Peta' })" class="mt-2 w-full py-1.5 px-2 ${penuh ? 'bg-rose-600' : 'bg-emerald-600'} text-white rounded text-[11px] font-bold">
              ${penuh ? 'Posko Penuh — Cek Alternatif' : 'Daftar Evakuasi ke Posko Ini'}
            </button>`;
          const adminBtn = (mode === 'admin' && authState.isAdmin) ? `
            <div class="flex gap-1 mt-1.5">
              <button onclick="toggleStatusTES(${p.id}, '${p.status_operasional === 'Aktif' ? 'Penuh' : 'Aktif'}')" class="flex-1 py-1 bg-amber-500 text-white rounded text-[10px] font-bold">Set ${p.status_operasional === 'Aktif' ? 'Penuh' : 'Aktif'}</button>
              <button onclick="resetKapasitasTES(${p.id})" class="px-2 py-1 bg-slate-600 text-white rounded text-[10px] font-bold">Reset 0</button>
              <button onclick="hapusItem('tes', ${p.id})" class="px-2 py-1 bg-rose-600 text-white rounded text-[10px] font-bold">Hapus</button>
            </div>` : '';
          l.bindPopup(`
            <div class="text-xs min-w-[210px]">
              <b class="text-blue-700 text-sm">${p.nama_tes}</b><br>
              Status: <b style="color:${penuh ? '#dc2626' : '#059669'}">${p.status_operasional}</b> • Sisa: <b>${p.sisa_kapasitas} jiwa</b>
              <div style="margin:5px 0;background:#e2e8f0;height:6px;border-radius:99px;overflow:hidden;"><div style="width:${pct}%;height:100%;background:${barCol};"></div></div>
              <div class="text-[11px] text-slate-600">Terisi: <b>${p.terisi_saat_ini}/${p.kapasitas_maks} jiwa</b> (${pct}%)</div>
              <div class="text-[11px] text-slate-500 mt-0.5">Fasilitas: ${p.fasilitas}</div>
              ${citizenBtn}${adminBtn}
            </div>`);
        }
      });
      if (document.getElementById('chkLayerTes')?.checked !== false) {
        layers.tes.addTo(map);
      }
      if (mode === 'admin' && authState.isAdmin) {
        muatRingkasanEvakuasiAdmin();
      }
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
      if (!layers.kecamatan) return null;
      let ketemu = null;
      layers.kecamatan.eachLayer(l => {
        if (ketemu) return;
        const g = l.feature?.geometry;
        const nama = l.feature?.properties?.nama_kecamatan;
        if (!g || !nama) return;
        if (g.type === 'Polygon') {
          if (titikDalamRing(lng, lat, g.coordinates[0])) ketemu = nama;
        } else if (g.type === 'MultiPolygon') {
          for (const poly of g.coordinates) {
            if (titikDalamRing(lng, lat, poly[0])) { ketemu = nama; break; }
          }
        }
      });
      return ketemu;
    }

    function highlightPoligonKecamatan(daftarNamaKec, highlightFilterAktif = false) {
      if (!layers.kecamatan) return;
      const choroplethAktif = document.getElementById('chkLayerCurahHujan')?.checked && layers.curahHujan && map.hasLayer(layers.curahHujan);
      if (map.getPane('paneBatasKecamatan')) {
        map.getPane('paneBatasKecamatan').style.pointerEvents = choroplethAktif ? 'none' : 'auto';
      }
      const setTerdampak = new Set(daftarNamaKec.map(n => n.toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim()));
      layers.kecamatan.eachLayer(l => {
        const rawNama = l.feature?.properties?.nama_kecamatan || '';
        const nama = rawNama.toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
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
            weight: 3,
            dashArray: null,
            fillColor: '#f43f5e',
            fillOpacity: 0.48
          });
          if (l.bringToFront) l.bringToFront();
        } else {
          l.setStyle({
            color: '#64748b',
            weight: 1.2,
            dashArray: null,
            fillColor: '#cbd5e1',
            fillOpacity: 0.06
          });
        }
      });
      if (layers.rute && layers.rute.bringToFront) layers.rute.bringToFront();
      if (highlightAltLayer && highlightAltLayer.bringToFront) highlightAltLayer.bringToFront();
      if (layers.banjir && layers.banjir.bringToFront) layers.banjir.bringToFront();
    }

    function resetFilterBanjir() {
      const ft = document.getElementById('filterTahun');
      const fm = document.getElementById('filterModeTahun');
      if (ft) ft.value = 'all';
      if (fm) fm.value = 'kumulatif';
      muatBanjir(true);
    }

    function resetFilterKecamatanCH() {
      const sel = document.getElementById('selectKecamatanTren');
      if (sel) sel.value = 'ALL';
      muatTrenCurahHujan(true);
    }

    let activeAlertKecamatanSet = new Set();

    function bangunLayerDaerahBanjirAktif() {
      if (layers.daerahBanjirAktif) {
        map.removeLayer(layers.daerahBanjirAktif);
        layers.daerahBanjirAktif = null;
      }
      if (!kecamatanFeaturesCache.length || activeAlertKecamatanSet.size === 0) return;

      const normKey = (s) => String(s || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
      const matched = kecamatanFeaturesCache.filter(f => activeAlertKecamatanSet.has(normKey(f.properties?.nama_kecamatan)));
      if (!matched.length) return;

      layers.daerahBanjirAktif = L.geoJSON({
        type: 'FeatureCollection',
        features: matched
      }, {
        pane: 'paneAlertBanjir',
        interactive: false,
        style: {
          color: '#991b1b',
          weight: 3.2,
          opacity: 0.98,
          fillColor: '#ef4444',
          fillOpacity: 0.56
        }
      }).addTo(map);
    }

    async function muatBanjir(fokusPeta = false) {
      if (layers.banjir) map.removeLayer(layers.banjir);
      const thn = document.getElementById('filterTahun')?.value || 'all';
      const mod = document.getElementById('filterModeTahun')?.value || 'kumulatif';
      const data = await (await fetch(`/api/layers/banjir?tahun=${thn}&mode_tahun=${mod}`)).json();

      const allFeatures = data.features || [];
      const verifiedFeatures = allFeatures.filter(f => (f.properties?.status_verifikasi || 'Terverifikasi') === 'Terverifikasi');
      const pendingFeatures = allFeatures.filter(f => f.properties?.status_verifikasi === 'Menunggu Verifikasi');
      document.getElementById('cntBanjir').innerText = verifiedFeatures.length;

      const normKey = (s) => String(s || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
      const rekapKec = {};
      const rekapNorm = {};
      const alertSet = new Set();

      allFeatures.forEach(f => {
        let k = f.properties.kecamatan;
        if (!k || k === '-' || k === 'Bandar Lampung') {
          const [lng, lat] = f.geometry.coordinates;
          k = cariKecamatanDariKoordinat(lng, lat) || 'Wilayah Bandar Lampung';
          f.properties.kecamatan = k;
        }
        const isPending = f.properties.status_verifikasi === 'Menunggu Verifikasi';
        if (!isPending) {
          rekapKec[k] = (rekapKec[k] || 0) + 1;
          const kn = normKey(k);
          rekapNorm[kn] = (rekapNorm[kn] || 0) + 1;
          if (f.properties.is_laporan_warga || String(f.properties.keterangan || '').includes('[LAPORAN WARGA]')) {
            alertSet.add(kn);
          }
        }
      });

      activeAlertKecamatanSet = alertSet;
      bangunLayerDaerahBanjirAktif();

      if (thn === 'all') {
        rekapBanjirLive = rekapNorm;
      }
      highlightPoligonKecamatan(Object.keys(rekapKec), thn !== 'all' || fokusPeta);
      const boxRekap = document.getElementById('ringkasanWilayahHistoris');
      const labelPeriode = thn === 'all' ? 'Semua Tahun (2022–2026)' : (mod === 'kumulatif' ? `Tahun 2022 s.d. ${thn}` : `Khusus Tahun ${thn}`);
      lastBanjirRawFeatures = verifiedFeatures;
      lastLabelPeriodeBanjir = labelPeriode;
      bangunLayerProporsional();
      if (boxRekap) {
        const entries = Object.entries(rekapKec).sort((a,b) => b[1] - a[1]);
        const pendingInfo = pendingFeatures.length ? ` <span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px]">+${pendingFeatures.length} Pending</span>` : '';
        boxRekap.innerHTML = `<div class="font-bold text-rose-800 mb-1.5">${labelPeriode}: ${verifiedFeatures.length} Titik di ${entries.length} Wilayah${pendingInfo}</div>` +
          (entries.length ? entries.map(([k, jml]) => `<span class="inline-block bg-rose-50 border border-rose-200 text-rose-900 px-1.5 py-0.5 rounded mr-1 mb-1 font-medium">${k} (${jml})</span>`).join('') : '<span class="text-slate-400">Tidak ada kejadian tercatat pada periode ini.</span>');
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
          const icon = L.divIcon({
            html: htmlIcon,
            className: '', iconSize: [sz, sz], iconAnchor: [sz / 2, sz / 2]
          });
          const m = L.marker(latlng, { icon, draggable: dragMode && authState.isAdmin, zIndexOffset: isPending || isWargaVerif ? 650 : 500 });
          m.on('dragend', async e => {
            if (!authState.isAdmin) { muatBanjir(); return; }
            const pos = e.target.getLatLng();
            const resp = await apiFetch(`/api/banjir/${p.id}`, {
              method: 'PUT', headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ lat: pos.lat, lng: pos.lng })
            });
            if (!resp.ok) {
              bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menggeser titik banjir.');
            }
            await muatBanjir();
            if (mode === 'admin' && authState.isAdmin) muatMonitoringBanjirJalur();
          });
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const isPending = p.status_verifikasi === 'Menunggu Verifikasi';
          const isWargaVerif = !isPending && (p.is_laporan_warga || String(p.keterangan || '').includes('[LAPORAN WARGA]'));
          const ketClean = String(p.keterangan || '').replace('[LAPORAN WARGA] ', '');
          const statusBadge = isPending
            ? '<span class="px-1.5 py-0.5 bg-amber-100 text-amber-800 rounded text-[10px] font-bold">Menunggu Verifikasi Admin</span>'
            : (isWargaVerif
              ? '<span class="px-1.5 py-0.5 bg-red-600 text-white rounded text-[10px] font-bold">Terverifikasi • Daerah Merah</span>'
              : `<span class="px-1.5 py-0.5 bg-rose-100 text-rose-800 rounded text-[10px] font-bold">Tahun ${p.tahun_kejadian}</span>`);

          let adminActions = '';
          if (mode === 'admin' && authState.isAdmin) {
            if (isPending) {
              adminActions = `
                <div class="flex gap-1.5 mt-2">
                  <button onclick="verifikasiLaporanAdmin(${p.id}, 'verifikasi')" class="flex-1 py-1 bg-emerald-600 hover:bg-emerald-700 text-white rounded text-[11px] font-bold">✓ Verifikasi (Merah)</button>
                  <button onclick="verifikasiLaporanAdmin(${p.id}, 'tolak')" class="px-2.5 py-1 bg-slate-600 hover:bg-slate-700 text-white rounded text-[11px] font-bold">Tolak</button>
                </div>`;
            } else if (isWargaVerif) {
              adminActions = `
                <div class="flex gap-1.5 mt-2">
                  <button onclick="verifikasiLaporanAdmin(${p.id}, 'surut')" class="flex-1 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded text-[11px] font-bold">Nonaktifkan Merah (Surut)</button>
                  <button onclick="hapusItem('banjir', ${p.id})" class="px-2 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded text-[11px] font-bold">Hapus</button>
                </div>`;
            } else {
              adminActions = `
                <div class="flex gap-1.5 mt-2">
                  <button onclick="verifikasiLaporanAdmin(${p.id}, 'surut')" class="flex-1 py-1 bg-emerald-700 hover:bg-emerald-800 text-white rounded text-[11px] font-bold">Nonaktifkan (Surut)</button>
                  <button onclick="hapusItem('banjir', ${p.id})" class="px-2 py-1 bg-rose-600 hover:bg-rose-700 text-white rounded text-[11px] font-bold">Hapus Titik</button>
                </div>`;
            }
          }
          l.bindPopup(`<div class="text-xs min-w-[200px] space-y-0.5"><div class="flex items-center justify-between gap-1.5 flex-wrap"><b class="${isPending ? 'text-amber-700' : 'text-rose-600'} text-sm">${p.nama_lokasi}</b> ${statusBadge}</div><div>Kecamatan: <b>${p.kecamatan}</b></div><div>Tinggi Air: <b>${p.tinggi_air_cm ?? 40} cm</b></div><div class="text-slate-600">${ketClean}</div>${adminActions}</div>`);
        }
      });
      if (document.getElementById('chkLayerBanjir')?.checked !== false) {
        layers.banjir.addTo(map);
      }

      if (fokusPeta && verifiedFeatures.length > 0 && layers.banjir.getBounds().isValid()) {
        map.fitBounds(layers.banjir.getBounds(), { padding: [70, 70], maxZoom: 13 });
      }
      if (mode === 'admin' && authState.isAdmin) {
        muatMonitoringBanjirJalur();
        muatLaporanWargaAdmin();
      }
    }

    async function toggleStatusTES(id, statusBaru) {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      const resp = await apiFetch(`/api/tes/${id}`, {
        method: 'PUT', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ status_operasional: statusBaru })
      });
      if (!resp.ok) {
        bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk mengubah status Posko TES.');
        return;
      }
      await muatTES();
      muatRekomendasi(document.getElementById('selectTitikAwal').value);
    }

    let adminAksiSedangJalan = false;

    async function hapusItem(tipe, id) {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      if (adminAksiSedangJalan) return;
      adminAksiSedangJalan = true;
      map.closePopup();
      tampilToast(tipe === 'tes' ? 'Menghapus Posko TES...' : 'Menghapus titik banjir...', 'info');
      try {
        const resp = await apiFetch(`/api/${tipe}/${id}`, { method: 'DELETE' });
        if (!resp.ok) {
          bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menghapus data.');
          return;
        }
        tampilToast(tipe === 'tes' ? 'Posko TES berhasil dihapus.' : 'Titik banjir berhasil dihapus.', 'success');
        if (tipe === 'tes') {
          await muatTES();
          muatRekomendasi(document.getElementById('selectTitikAwal').value);
        } else {
          await muatBanjir();
          muatTrenCurahHujan();
        }
      } catch (err) {
        tampilToast('Gagal menghapus data (koneksi lambat/terputus).', 'error');
      } finally {
        adminAksiSedangJalan = false;
      }
    }

    map.on('click', async e => {
      if (!aksi) return;
      const { lat, lng } = e.latlng;

      if (aksi === 'simulasi') {
        if (!daftarTES.length) return;
        if (simMarker) map.removeLayer(simMarker);
        simMarker = L.marker([lat, lng]).addTo(map).bindPopup('Titik Lokasi Anda').openPopup();

        const jmlOrg = Math.max(1, parseInt(document.getElementById('inputJumlahOrangDSS')?.value || '1', 10) || 1);
        const sortedAll = [...daftarTES].map(t => ({ ...t, _dist: e.latlng.distanceTo(t.latlng) })).sort((a, b) => a._dist - b._dist);
        const tersedia = sortedAll.filter(t => t.status_operasional === 'Aktif' && t.sisa_kapasitas >= jmlOrg);
        const box = document.getElementById('hasilSimulasi');
        box.classList.remove('hidden');

        if (!tersedia.length) {
          box.innerHTML = `<div class="text-rose-700 font-bold">⚠ Semua Posko TES saat ini penuh atau sisa kapasitasnya &lt; ${jmlOrg} jiwa.</div><div class="text-[11px] mt-1">Kurangi jumlah orang per posko atau segera hubungi petugas BPBD.</div>`;
          setAksi(null);
          return;
        }

        const terdekat = tersedia[0];
        const infoAlih = (sortedAll[0].id !== terdekat.id)
          ? `<div class="text-[10px] text-amber-800 bg-amber-50 border border-amber-200 rounded px-2 py-1 mb-1.5">ℹ Posko terdekat (<b>${sortedAll[0].nama}</b>) penuh/tidak cukup — otomatis dialihkan ke <b>${terdekat.nama}</b>.</div>`
          : '';

        box.innerHTML = infoAlih + 'Menghitung rute ke <b>' + terdekat.nama + '</b>...';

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
            box.innerHTML = `${infoAlih}
              <div>Posko Direkomendasikan: <b class="text-blue-700">${terdekat.nama}</b></div>
              <div>Jarak: <b>${km} km</b> • Estimasi: <b>${mnt} menit</b></div>
              <div class="text-[11px] text-slate-600 mt-0.5">Kapasitas: <b>${terdekat.terisi_saat_ini}/${terdekat.kapasitas_maks} jiwa</b> (Sisa: <b class="text-emerald-700">${terdekat.sisa_kapasitas}</b>)</div>
              <button type="button" onclick="bukaModalEvakuasi({ posko_tes_id: ${terdekat.id}, tujuan_tes: '${String(terdekat.nama).replace(/'/g, "\\'")}', nama_asal: 'Simulasi Titik Peta (${lat.toFixed(4)}, ${lng.toFixed(4)})', jumlah_orang: ${jmlOrg} })" class="mt-2 w-full py-1.5 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition">
                ✓ Pilih Rute Ini &amp; Daftar Pengungsi
              </button>`;
          }
        } catch (err) {
          box.innerHTML = `${infoAlih}<div>Posko Direkomendasikan: <b class="text-blue-700">${terdekat.nama}</b> (Sisa ${terdekat.sisa_kapasitas} jiwa)</div>
            <button type="button" onclick="bukaModalEvakuasi({ posko_tes_id: ${terdekat.id}, tujuan_tes: '${String(terdekat.nama).replace(/'/g, "\\'")}', nama_asal: 'Simulasi Titik Peta', jumlah_orang: ${jmlOrg} })" class="mt-2 w-full py-1.5 px-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px]">✓ Daftar ke Posko Ini</button>`;
        }
        setAksi(null);
      } else if (aksi === 'lapor_banjir') {
        const kecDeteksi = cariKecamatanDariKoordinat(lng, lat) || 'Bandar Lampung';
        document.getElementById('lwLat').value = lat;
        document.getElementById('lwLng').value = lng;
        document.getElementById('lwKecamatan').value = kecDeteksi;
        document.getElementById('lwKecLabel').innerText = 'Kec. ' + kecDeteksi;
        document.getElementById('lwKoordLabel').innerText = `${lat.toFixed(4)}, ${lng.toFixed(4)}`;
        document.getElementById('lwNamaLokasi').value = '';
        document.getElementById('lwPelapor').value = '';
        document.getElementById('lwTinggiAir').value = '50';
        document.getElementById('lwKet').value = '';
        document.getElementById('modalLaporWarga').classList.remove('hidden');
        setAksi(null);
        setTimeout(() => document.getElementById('lwNamaLokasi')?.focus(), 50);
      } else {
        const isTes = aksi === 'tambah_tes';
        document.getElementById('mTipe').value = isTes ? 'tes' : 'banjir';
        document.getElementById('mLat').value = lat;
        document.getElementById('mLng').value = lng;
        document.getElementById('mNama').value = '';
        document.getElementById('mKet').value = '';
        document.getElementById('wrapKapasitas').classList.toggle('hidden', !isTes);
        document.getElementById('modalTitle').innerText = isTes ? 'Tambah Posko TES Baru' : 'Tambah Titik Kejadian Banjir';
        document.getElementById('modalCRUD').classList.remove('hidden');
        setAksi(null);
      }
    });

    function tutupModalLaporWarga() {
      document.getElementById('modalLaporWarga')?.classList.add('hidden');
    }

    async function submitLaporanWarga(e) {
      e.preventDefault();
      const btn = document.getElementById('btnSubmitLaporWarga');
      if (btn) { btn.disabled = true; btn.innerText = 'Mengirim...'; }
      try {
        const payload = {
          lat: parseFloat(document.getElementById('lwLat').value),
          lng: parseFloat(document.getElementById('lwLng').value),
          kecamatan: document.getElementById('lwKecamatan').value || 'Bandar Lampung',
          nama_lokasi: document.getElementById('lwNamaLokasi').value.trim(),
          nama_pelapor: document.getElementById('lwPelapor').value.trim() || 'Warga Setempat',
          tinggi_air_cm: parseInt(document.getElementById('lwTinggiAir').value || '50', 10),
          keterangan: document.getElementById('lwKet').value.trim() || 'Laporan genangan banjir dari masyarakat',
          periode: periodesCH[indexPeriodeCH] || '2026-10',
        };
        const resp = await apiFetch('/api/laporan-banjir', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        const json = await resp.json();
        if (!resp.ok) {
          tampilToast(json.message || 'Gagal mengirim laporan banjir.', 'error');
          return;
        }
        tutupModalLaporWarga();
        tampilToast(json.message || 'Laporan banjir terkirim! Menunggu verifikasi Admin BPBD.', 'warning');
        await muatBanjir();
      } catch (err) {
        tampilToast('Terjadi kesalahan jaringan saat mengirim laporan banjir.', 'error');
      } finally {
        if (btn) { btn.disabled = false; btn.innerText = 'Kirim Laporan Banjir'; }
      }
    }

    function fokusKeKoordinat(lat, lng) {
      syncMapSize();
      map.setView([lat, lng], 14);
    }

    async function muatLaporanWargaAdmin() {
      if (!authState.isAdmin) return;
      const box = document.getElementById('adminListLaporanWarga');
      const badge = document.getElementById('adminBadgeLaporanPending');
      if (!box) return;
      try {
        const resp = await apiFetch('/api/admin/laporan-banjir');
        if (!resp.ok) return;
        const json = await resp.json();
        const pending = json.pending_count || 0;
        const verified = json.verified_count || 0;
        const surut = json.surut_count || 0;
        if (badge) {
          badge.innerText = pending > 0
            ? `${pending} Pending`
            : (verified > 0 ? `${verified} Merah Aktif` : (surut > 0 ? `${surut} Surut` : '0 Pending'));
          badge.className = pending > 0
            ? 'px-1.5 py-0.5 rounded bg-rose-600 text-white text-[10px] font-bold animate-pulse'
            : (verified > 0
              ? 'px-1.5 py-0.5 rounded bg-red-100 text-red-800 border border-red-300 text-[10px] font-bold'
              : 'px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[10px] font-bold');
        }
        const items = json.items || [];
        if (!items.length) {
          box.innerHTML = '<div class="text-[11px] text-slate-400 bg-slate-50 border border-slate-200 rounded-lg p-2">Belum ada laporan banjir baru dari masyarakat.</div>';
          return;
        }
        box.innerHTML = items.map(it => {
          const isPending = it.status_verifikasi === 'Menunggu Verifikasi';
          const isSurut = it.status_verifikasi === 'Surut';
          const cardCls = isPending
            ? 'bg-amber-50/80 border-amber-300'
            : (isSurut ? 'bg-emerald-50/70 border-emerald-300' : 'bg-red-50/85 border-red-300');
          const titleCls = isPending ? 'text-amber-900' : (isSurut ? 'text-emerald-900' : 'text-red-900');
          const pillCls = isPending ? 'bg-amber-500 text-white' : (isSurut ? 'bg-emerald-600 text-white' : 'bg-red-600 text-white');
          const pillTxt = isPending ? 'PENDING' : (isSurut ? 'SURUT (NONAKTIF)' : 'MERAH AKTIF');
          const actionBtns = isPending
            ? `<button type="button" onclick="verifikasiLaporanAdmin(${it.id}, 'verifikasi')" class="flex-1 py-1 rounded bg-emerald-600 hover:bg-emerald-700 text-white text-[10px] font-bold transition">✓ Verifikasi (Ubah Merah)</button>
               <button type="button" onclick="verifikasiLaporanAdmin(${it.id}, 'tolak')" class="px-2 py-1 rounded bg-slate-600 hover:bg-slate-700 text-white text-[10px] font-bold">Tolak</button>`
            : (isSurut
              ? `<button type="button" onclick="verifikasiLaporanAdmin(${it.id}, 'verifikasi')" class="flex-1 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white text-[10px] font-bold transition">Aktifkan Merah Lagi</button>
                 <button type="button" onclick="verifikasiLaporanAdmin(${it.id}, 'hapus')" class="px-2 py-1 rounded bg-slate-600 hover:bg-slate-700 text-white text-[10px] font-bold">Hapus</button>`
              : `<button type="button" onclick="verifikasiLaporanAdmin(${it.id}, 'surut')" class="flex-1 py-1 rounded bg-emerald-700 hover:bg-emerald-800 text-white text-[10px] font-bold transition">Nonaktifkan Area Merah (Surut)</button>
                 <button type="button" onclick="verifikasiLaporanAdmin(${it.id}, 'hapus')" class="px-2 py-1 rounded bg-slate-600 hover:bg-slate-700 text-white text-[10px] font-bold">Hapus</button>`);
          return `
            <div class="p-2 rounded-lg border ${cardCls} space-y-1">
              <div class="flex items-start justify-between gap-1.5">
                <div class="min-w-0">
                  <div class="font-bold text-[11px] ${titleCls} truncate">${it.nama_lokasi}</div>
                  <div class="text-[10px] text-slate-600">Kec. <b>${it.kecamatan}</b> &bull; Air <b>${it.tinggi_air_cm} cm</b></div>
                </div>
                <span class="px-1.5 py-0.5 rounded text-[9px] font-bold shrink-0 ${pillCls}">${pillTxt}</span>
              </div>
              <div class="text-[10px] text-slate-600 leading-snug">${it.keterangan}</div>
              <div class="flex items-center gap-1 pt-0.5">
                <button type="button" onclick="fokusKeKoordinat(${it.lat}, ${it.lng})" class="px-2 py-1 rounded bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 text-[10px] font-bold">Lihat</button>
                ${actionBtns}
              </div>
            </div>`;
        }).join('');
      } catch (err) {
        box.innerHTML = '<div class="text-[11px] text-rose-600">Gagal memuat daftar laporan warga.</div>';
      }
    }

    async function verifikasiLaporanAdmin(id, aksiVerif = 'verifikasi') {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      if (adminAksiSedangJalan) return;
      adminAksiSedangJalan = true;
      map.closePopup();
      tampilToast(aksiVerif === 'verifikasi' ? 'Memverifikasi laporan banjir...' : (aksiVerif === 'surut' ? 'Menonaktifkan area merah (surut)...' : 'Menghapus laporan...'), 'info');
      try {
        const resp = await apiFetch(`/api/admin/laporan-banjir/${id}/verifikasi`, {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ aksi: aksiVerif }),
        });
        const json = await resp.json();
        if (!resp.ok) {
          tampilToast(json.message || 'Gagal memproses verifikasi laporan.', 'error');
          return;
        }
        tampilToast(json.message || 'Status laporan banjir diperbarui.', aksiVerif === 'verifikasi' ? 'success' : 'info');
        await muatBanjir();
        muatTrenCurahHujan();
        const selVal = document.getElementById('selectTitikAwal')?.value;
        if (selVal) muatRekomendasi(selVal, false);
      } catch (err) {
        tampilToast('Terjadi kesalahan jaringan saat memverifikasi laporan.', 'error');
      } finally {
        adminAksiSedangJalan = false;
      }
    }

    function tutupModal() { document.getElementById('modalCRUD').classList.add('hidden'); }

    async function simpanModal() {
      if (!authState.isAdmin) {
        tutupModal();
        bukaModalLoginAdmin('admin_mode', 'Login Admin diperlukan untuk menyimpan perubahan data.');
        return;
      }
      const btn = document.getElementById('btnSimpanModalCRUD');
      if (btn) {
        if (btn.disabled) return;
        btn.disabled = true;
        btn.innerText = 'Menyimpan...';
      }
      const tipe = document.getElementById('mTipe').value;
      const lat = parseFloat(document.getElementById('mLat').value);
      const lng = parseFloat(document.getElementById('mLng').value);
      let resp;
      try {
        if (tipe === 'tes') {
          resp = await apiFetch('/api/tes', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              nama_tes: document.getElementById('mNama').value || 'Posko TES Baru',
              kapasitas_maks: document.getElementById('mKapMaks').value,
              terisi_saat_ini: document.getElementById('mTerisi').value,
              fasilitas: document.getElementById('mKet').value || 'Tenda, Pos Kesehatan, Dapur Umum',
              status_operasional: document.getElementById('mStatus').value,
              lat, lng
            })
          });
          if (resp.ok) {
            await muatTES();
            muatRekomendasi(document.getElementById('selectTitikAwal').value);
            tampilToast('Posko TES baru berhasil ditambahkan.', 'success');
          }
        } else {
          const kecDeteksi = cariKecamatanDariKoordinat(lng, lat) || 'Bandar Lampung';
          const ketInput = (document.getElementById('mKet').value || 'Input Admin WebGIS').trim();
          resp = await apiFetch('/api/banjir', {
            method: 'POST', headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              nama_lokasi: document.getElementById('mNama').value || 'Titik Banjir Baru',
              kecamatan: kecDeteksi,
              keterangan: `[LAPORAN WARGA] ${ketInput}`,
              periode: periodesCH[indexPeriodeCH] || '2026-10',
              lat, lng
            })
          });
          if (resp.ok) {
            await muatBanjir();
            muatTrenCurahHujan();
            tampilToast(`Titik banjir di Kec. ${kecDeteksi} ditambahkan & area ditandai merah. Klik Nonaktifkan (Surut) jika banjir turun.`, 'success');
          }
        }
        if (!resp.ok) {
          tutupModal();
          bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menyimpan data ke database.');
          return;
        }
        tutupModal();
      } finally {
        if (btn) {
          btn.disabled = false;
          btn.innerText = 'Simpan ke PostgreSQL';
        }
      }
    }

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
    function resetView() {
      syncMapSize();
      if (adminHighlightJalurLayer) { map.removeLayer(adminHighlightJalurLayer); adminHighlightJalurLayer = null; }
      if (adminHighlightBanjirLayer) { map.removeLayer(adminHighlightBanjirLayer); adminHighlightBanjirLayer = null; }
      map.setView([-5.425, 105.265], 12);
    }

    // =========================================================
    // FITUR PUBLIK: PILIH RUTE EVAKUASI & INPUT JUMLAH PENGUNGSI
    // =========================================================
    function setJumlahEvak(n) {
      const inp = document.getElementById('evakJumlahOrang');
      if (inp) inp.value = n;
    }

    function bukaModalEvakuasi(opts = {}) {
      const posko = (opts.posko_tes_id && tesById[opts.posko_tes_id]) || (opts.tujuan_tes && tesByName[opts.tujuan_tes]) || null;
      const poskoId = posko ? posko.id : (opts.posko_tes_id || '');
      const namaTes = posko ? posko.nama : (opts.tujuan_tes || 'Posko TES');
      const kapMaks = posko ? posko.kapasitas_maks : 350;
      const terisi = posko ? posko.terisi_saat_ini : 0;
      const sisa = posko ? posko.sisa_kapasitas : 350;
      const status = posko ? posko.status_operasional : 'Aktif';
      const pct = Math.min(100, Math.round((terisi / Math.max(1, kapMaks)) * 100));
      const penuh = (status !== 'Aktif' || sisa <= 0);

      document.getElementById('evakPoskoId').value = poskoId;
      document.getElementById('evakTujuanTes').value = namaTes;
      document.getElementById('evakTitikAwalId').value = opts.titik_awal_id || document.getElementById('selectTitikAwal')?.value || '';
      document.getElementById('evakNamaAsal').value = opts.nama_asal || 'Lokasi Warga';
      document.getElementById('evakPoskoNamaLabel').innerText = namaTes;
      document.getElementById('evakAsalLabel').innerText = 'Asal: ' + (opts.nama_asal || 'Lokasi Warga');
      document.getElementById('evakTerisiText').innerText = `Terisi: ${terisi} / ${kapMaks} jiwa (${pct}%)`;
      document.getElementById('evakSisaText').innerText = `Sisa: ${sisa} jiwa`;
      document.getElementById('evakSisaText').className = penuh ? 'text-rose-600 font-bold' : 'text-emerald-700 font-bold';

      const bar = document.getElementById('evakProgressBar');
      bar.style.width = `${pct}%`;
      bar.className = `h-full transition-all ${penuh ? 'bg-rose-600' : (pct >= 75 ? 'bg-amber-500' : 'bg-emerald-500')}`;

      const badge = document.getElementById('evakStatusBadge');
      badge.innerText = penuh ? 'PENUH / DIALIHKAN' : 'Aktif & Tersedia';
      badge.className = penuh
        ? 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800'
        : 'px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800';

      const defaultJml = opts.jumlah_orang || parseInt(document.getElementById('inputJumlahOrangDSS')?.value || '1', 10) || 1;
      document.getElementById('evakJumlahOrang').value = Math.max(1, defaultJml);

      const alertBox = document.getElementById('evakAlertBox');
      if (penuh) {
        const alts = daftarTES.filter(t => t.id !== poskoId && t.status_operasional === 'Aktif' && t.sisa_kapasitas > 0)
          .sort((a, b) => b.sisa_kapasitas - a.sisa_kapasitas);
        tampilPeringatanPengalihanEvakuasi(
          `Posko ${namaTes} sudah PENUH (${terisi}/${kapMaks} jiwa). Silakan pilih posko alternatif yang masih tersedia di bawah ini:`,
          alts.map(a => ({ posko_tes_id: a.id, nama_tes: a.nama, sisa_kapasitas: a.sisa_kapasitas, kapasitas_maks: a.kapasitas_maks }))
        );
      } else {
        alertBox.classList.add('hidden');
        alertBox.innerHTML = '';
      }

      document.getElementById('modalEvakuasiWarga').classList.remove('hidden');
    }

    function tutupModalEvakuasi() {
      document.getElementById('modalEvakuasiWarga').classList.add('hidden');
    }

    function tampilPeringatanPengalihanEvakuasi(pesan, alternatifList = []) {
      const alertBox = document.getElementById('evakAlertBox');
      alertBox.classList.remove('hidden');
      alertBox.className = 'p-3 rounded-xl text-xs space-y-2 bg-amber-50 border border-amber-300 text-amber-900';
      const btns = (alternatifList || []).slice(0, 3).map(a => `
        <button type="button" onclick="alihkanPoskoEvakuasi(${a.posko_tes_id}, '${String(a.nama_tes).replace(/'/g, "\\'")}')" class="w-full flex items-center justify-between px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-[11px] transition">
          <span>→ Alihkan ke ${a.nama_tes}</span>
          <span class="bg-white/20 px-1.5 py-0.5 rounded text-[10px]">Sisa ${a.sisa_kapasitas} jiwa</span>
        </button>
      `).join('');
      alertBox.innerHTML = `<div class="font-bold text-rose-700">⚠ ${pesan}</div>${btns ? `<div class="space-y-1.5 pt-1">${btns}</div>` : ''}`;
    }

    function alihkanPoskoEvakuasi(poskoId, namaTes) {
      bukaModalEvakuasi({
        posko_tes_id: poskoId,
        tujuan_tes: namaTes,
        titik_awal_id: document.getElementById('evakTitikAwalId').value,
        nama_asal: document.getElementById('evakNamaAsal').value,
        jumlah_orang: parseInt(document.getElementById('evakJumlahOrang').value || '1', 10) || 1,
      });
    }

    async function kirimPilihRuteEvakuasi(e) {
      e.preventDefault();
      const btn = document.getElementById('btnSubmitEvakuasi');
      btn.disabled = true;
      btn.innerText = 'Menyimpan...';

      try {
        const jml = parseInt(document.getElementById('evakJumlahOrang').value || '1', 10);
        const titikAwalId = document.getElementById('evakTitikAwalId').value;
        const payload = {
          posko_tes_id: document.getElementById('evakPoskoId').value || null,
          tujuan_tes: document.getElementById('evakTujuanTes').value,
          titik_awal_id: titikAwalId ? parseInt(titikAwalId, 10) : null,
          nama_asal: document.getElementById('evakNamaAsal').value,
          nama_koordinator: document.getElementById('evakKoordinator').value.trim() || 'Perwakilan Warga',
          jumlah_orang: jml,
        };

        const resp = await apiFetch('/api/evakuasi/pilih-rute', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify(payload),
        });
        const json = await resp.json();

        if (!resp.ok) {
          tampilPeringatanPengalihanEvakuasi(json.message || 'Kapasitas Posko TES tidak mencukupi.', json.alternatif_rekomendasi || []);
          await muatTES();
          if (titikAwalId) await muatRekomendasi(titikAwalId, false);
          return;
        }

        tutupModalEvakuasi();
        const notif = document.getElementById('notifEvakuasiWarga');
        if (notif) {
          notif.classList.remove('hidden');
          notif.className = json.auto_penuh
            ? 'p-2.5 rounded-lg text-[11px] font-semibold bg-amber-50 border border-amber-300 text-amber-900'
            : 'p-2.5 rounded-lg text-[11px] font-semibold bg-emerald-50 border border-emerald-300 text-emerald-800';
          notif.innerHTML = `✓ ${json.message}`;
        }

        await muatTES();
        const selVal = document.getElementById('selectTitikAwal')?.value;
        if (selVal) await muatRekomendasi(selVal, false);
        if (mode === 'admin' && authState.isAdmin) {
          muatRingkasanEvakuasiAdmin();
        }
      } catch (err) {
        tampilPeringatanPengalihanEvakuasi('Gagal terhubung ke server saat mendaftarkan evakuasi.', []);
      } finally {
        btn.disabled = false;
        btn.innerText = 'Konfirmasi & Isi Kapasitas TES';
      }
    }

    // =========================================================
    // FITUR ADMIN: MONITORING BANJIR DI JALUR EVAKUASI & RESET KAPASITAS
    // =========================================================
    async function muatRingkasanEvakuasiAdmin() {
      const box = document.getElementById('adminRingkasanEvakuasi');
      if (!box) return;
      try {
        const data = await fetchJsonSafe('/api/evakuasi/ringkasan');
        const rows = (data.poskos || []).map(p => {
          const penuh = (p.status_operasional !== 'Aktif' || p.sisa_kapasitas <= 0);
          return `<div class="flex items-center justify-between text-[10px] py-0.5 border-b border-slate-100 last:border-0">
            <span class="font-semibold truncate text-slate-700">${p.nama_tes}</span>
            <span class="font-bold shrink-0 ${penuh ? 'text-rose-600' : 'text-emerald-700'}">${p.terisi_saat_ini}/${p.kapasitas_maks} ${penuh ? '(PENUH)' : ''}</span>
          </div>`;
        }).join('');
        box.innerHTML = `
          <div class="flex items-center justify-between font-bold text-[#0b2545] pb-1 mb-1 border-b border-slate-200">
            <span>Total Terisi: ${data.total_terisi} / ${data.total_kapasitas_maks} jiwa</span>
            <span class="text-[10px] text-slate-500">${data.total_registrasi} lapor</span>
          </div>
          ${rows}`;
      } catch (e) {
        box.innerHTML = '<span class="text-slate-400">Gagal memuat ringkasan kapasitas.</span>';
      }
    }

    async function resetKapasitasTES(id = 0) {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      const resp = await apiFetch(`/api/admin/tes/${id}/reset-kapasitas`, { method: 'POST' });
      if (!resp.ok) {
        bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk mereset kapasitas Posko TES.');
        return;
      }
      await muatTES();
      const selVal = document.getElementById('selectTitikAwal')?.value;
      if (selVal) await muatRekomendasi(selVal, false);
      muatRingkasanEvakuasiAdmin();
    }

    async function muatMonitoringBanjirJalur() {
      if (!authState.isAdmin) return;
      const listEl = document.getElementById('adminListBanjirJalur');
      const sumEl = document.getElementById('adminSummaryBanjirJalur');
      const badgeEl = document.getElementById('adminBadgeBanjirJalur');
      if (!listEl) return;

      const radius = document.getElementById('adminRadiusJalur')?.value || '300';
      const hanyaUtama = document.getElementById('adminFilterRuteUtama')?.checked ? '1' : '0';

      try {
        const resp = await apiFetch(`/api/admin/monitoring-banjir-jalur?radius_m=${radius}&hanya_utama=${hanyaUtama}`);
        if (!resp.ok) return;
        const data = await resp.json();
        const r = data.ringkasan;
        lastMonitoringJalurData = data.jalur || [];

        if (badgeEl) {
          badgeEl.innerText = `${r.total_kejadian_banjir_di_jalur} Titik di Jalur`;
        }
        if (sumEl) {
          sumEl.innerHTML = `
            <div class="bg-rose-50 border border-rose-200 rounded-lg py-1.5 px-1">
              <div class="text-sm font-extrabold text-rose-700">${r.jalur_terdampak}</div>
              <div class="text-[9px] font-semibold text-rose-800">Jalur Terdampak</div>
            </div>
            <div class="bg-amber-50 border border-amber-200 rounded-lg py-1.5 px-1">
              <div class="text-sm font-extrabold text-amber-700">${r.total_kejadian_banjir_di_jalur}</div>
              <div class="text-[9px] font-semibold text-amber-800">Kejadian Banjir</div>
            </div>
            <div class="bg-emerald-50 border border-emerald-200 rounded-lg py-1.5 px-1">
              <div class="text-sm font-extrabold text-emerald-700">${r.jalur_aman}</div>
              <div class="text-[9px] font-semibold text-emerald-800">Jalur Aman</div>
            </div>`;
        }

        if (!lastMonitoringJalurData.length) {
          listEl.innerHTML = '<div class="text-[11px] text-slate-400">Tidak ada jalur evakuasi ditemukan.</div>';
          return;
        }

        listEl.innerHTML = lastMonitoringJalurData.map((j, idx) => {
          const isBerat = j.jumlah_titik_banjir >= 3;
          const isWaspada = j.jumlah_titik_banjir > 0 && j.jumlah_titik_banjir < 3;
          const badgeCls = isBerat
            ? 'bg-rose-600 text-white'
            : (isWaspada ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white');
          const detailBanjir = j.titik_banjir.slice(0, 3).map(b =>
            `<div class="text-[10px] text-slate-600 truncate">• ${b.nama_lokasi} (${b.tahun_kejadian}, ${b.tinggi_air_cm} cm, ~${b.jarak_meter}m)</div>`
          ).join('') + (j.titik_banjir.length > 3 ? `<div class="text-[9px] text-rose-600 font-semibold">+ ${j.titik_banjir.length - 3} titik banjir lainnya...</div>` : '');

          return `
            <div onclick="fokusJalurBanjir(${idx})" class="p-2 rounded-lg border cursor-pointer transition ${isBerat ? 'bg-rose-50/70 border-rose-200 hover:border-rose-400' : (isWaspada ? 'bg-amber-50/50 border-amber-200 hover:border-amber-400' : 'bg-slate-50 border-slate-200 hover:border-slate-400')}">
              <div class="flex items-center justify-between gap-1.5">
                <span class="text-[11px] font-bold text-[#0b2545] truncate">${j.nama_asal} → ${j.tujuan_tes}</span>
                <span class="px-1.5 py-0.5 rounded text-[9px] font-extrabold shrink-0 ${badgeCls}">${j.jumlah_titik_banjir} Banjir</span>
              </div>
              <div class="text-[10px] text-slate-500 mt-0.5">
                ${j.peringkat_alternatif === 1 ? 'Rute Utama' : 'Alt #' + j.peringkat_alternatif} • ${j.jarak_km} km • <b>${j.status_jalur}</b>
              </div>
              ${detailBanjir ? `<div class="mt-1 pt-1 border-t border-slate-200/70 space-y-0.5">${detailBanjir}</div>` : ''}
            </div>`;
        }).join('');
      } catch (e) {
        listEl.innerHTML = '<div class="text-[11px] text-rose-600">Gagal memuat pantauan banjir di jalur evakuasi.</div>';
      }
    }

    function fokusJalurBanjir(idx) {
      const j = lastMonitoringJalurData[idx];
      if (!j || !j.geometry) return;
      syncMapSize();
      if (adminHighlightJalurLayer) map.removeLayer(adminHighlightJalurLayer);
      if (adminHighlightBanjirLayer) map.removeLayer(adminHighlightBanjirLayer);

      const warna = j.jumlah_titik_banjir >= 3 ? '#dc2626' : (j.jumlah_titik_banjir > 0 ? '#d97706' : '#059669');
      adminHighlightJalurLayer = L.geoJSON(j.geometry, {
        pane: 'paneRute',
        style: { color: warna, weight: 7, opacity: 0.95 }
      }).addTo(map);

      if (j.titik_banjir && j.titik_banjir.length > 0) {
        const markers = j.titik_banjir.map(b =>
          L.circleMarker([b.lat, b.lng], {
            pane: 'paneRute',
            radius: 10,
            color: '#991b1b',
            weight: 3,
            fillColor: '#f43f5e',
            fillOpacity: 0.55
          }).bindPopup(`<div class="text-xs"><b class="text-rose-700">${b.nama_lokasi}</b><br>Kec: ${b.kecamatan} (${b.tahun_kejadian})<br>Tinggi Air: <b>${b.tinggi_air_cm} cm</b> • Jarak ke jalur: <b>${b.jarak_meter} m</b></div>`)
        );
        adminHighlightBanjirLayer = L.layerGroup(markers).addTo(map);
      }

      map.fitBounds(adminHighlightJalurLayer.getBounds(), { padding: [70, 70] });
      adminHighlightJalurLayer.bindPopup(`<div class="text-xs"><b class="text-[#0b2545]">${j.nama_asal} → ${j.tujuan_tes}</b><br>Status: <b>${j.status_jalur}</b> (${j.jumlah_titik_banjir} titik banjir dalam radius)</div>`).openPopup();
    }

    // =========================================================
    // DINAMIS TIME-SERIES CURAH HUJAN CHIRPS (KOROPLET + SLIDER + CHART.JS + DEMO)
    // =========================================================
    let periodesCH = [];
    let indexPeriodeCH = 0;
    let timerPlayCH = null;
    let chartTrenCH = null;
    let daftarKecamatanCH = [];
    let tabChAktif = 'form';
    let lastTrenData = null;
    let lastCurahHujanData = null;
    let batasKelasCH = [100, 175, 250, 325];
    const PALET_CH = ['#dbeafe', '#93c5fd', '#3b82f6', '#1d4ed8', '#1e3a8a'];

    function hitungBatasCH(data) {
      const modeSkala = document.getElementById('modeSkalaCH')?.value || 'kuantil';
      if (modeSkala === 'tetap') {
        return [100, 175, 250, 325];
      }
      const vals = (data?.features || [])
        .map(f => Number(f.properties?.curah_hujan_mm || 0))
        .sort((a, b) => a - b);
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

    function tampilkanDetailWilayahCH(p) {
      const kNorm = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
      const jmlBanjir = rekapBanjirLive[kNorm] ?? p.jml_titik_banjir ?? 0;
      document.getElementById('infoWilayahKosong').classList.add('hidden');
      const box = document.getElementById('infoWilayahIsi');
      box.classList.remove('hidden');
      const badge = p.tingkat_risiko_wilayah === 'Tinggi' ? 'bg-rose-100 text-rose-700' : (p.tingkat_risiko_wilayah === 'Sedang' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-700');
      box.innerHTML = `
        <div class="flex items-center justify-between border-b border-slate-100 pb-2">
          <span class="font-extrabold text-sm text-[#0b2545]">Kec. ${p.nama_kecamatan}</span>
          <span class="px-2 py-0.5 rounded-full text-[10px] font-bold ${badge}">Risiko ${p.tingkat_risiko_wilayah}</span>
        </div>
        <div class="grid grid-cols-2 gap-2 pt-1">
          <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
            <span class="text-[10px] text-slate-500 block">Curah Hujan (${p.periode})</span>
            <b class="text-sm text-blue-700">${p.curah_hujan_mm} mm/bln</b>
          </div>
          <div class="bg-slate-50 p-2 rounded-lg border border-slate-200">
            <span class="text-[10px] text-slate-500 block">Kejadian Banjir</span>
            <b class="text-sm text-rose-600">${jmlBanjir} Titik</b>
          </div>
        </div>
        <div class="text-[10px] text-slate-500 pt-1">Kelas: <b>${p.kelas_hujan}</b> • ${p.keterangan}</div>
      `;
    }

    function fokusKecamatanDiPeta(namaKec, zoomKeLokasi = false) {
      const targetKey = (namaKec || 'ALL').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
      const isAll = !targetKey || targetKey === 'ALL';
      const opasitas = (parseInt(document.getElementById('sliderOpasitasCH')?.value || '72', 10)) / 100;
      let targetLayer = null;

      if (layers.curahHujan) {
        layers.curahHujan.eachLayer(l => {
          const p = l.feature?.properties || {};
          const k = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
          if (isAll) {
            l.setStyle({
              color: '#0f172a',
              weight: 1.2,
              fillColor: warnaCurahHujan(Number(p.curah_hujan_mm || 0), batasKelasCH),
              fillOpacity: opasitas
            });
          } else if (k === targetKey) {
            targetLayer = l;
            l.setStyle({
              color: '#f26522',
              weight: 3.5,
              fillColor: warnaCurahHujan(Number(p.curah_hujan_mm || 0), batasKelasCH),
              fillOpacity: Math.min(0.92, opasitas + 0.14)
            });
            if (l.bringToFront) l.bringToFront();
            tampilkanDetailWilayahCH(p);
          } else {
            l.setStyle({
              color: '#64748b',
              weight: 0.9,
              fillColor: warnaCurahHujan(Number(p.curah_hujan_mm || 0), batasKelasCH),
              fillOpacity: 0.22
            });
          }
        });
      }

      if (!targetLayer && !isAll && layers.kecamatan) {
        layers.kecamatan.eachLayer(l => {
          const p = l.feature?.properties || {};
          const k = String(p.nama_kecamatan || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '');
          if (k === targetKey) targetLayer = l;
        });
      }

      if (zoomKeLokasi) {
        if (isAll) {
          map.closePopup();
          resetView();
        } else if (targetLayer) {
          map.fitBounds(targetLayer.getBounds(), { padding: [90, 90], maxZoom: 14 });
          if (layers.curahHujan && map.hasLayer(layers.curahHujan) && targetLayer.openPopup) {
            targetLayer.openPopup();
          }
        }
      }
    }

    function renderUlangSkalaCH() {
      if (!lastCurahHujanData) return;
      batasKelasCH = hitungBatasCH(lastCurahHujanData);
      perbaruiLegendaCH(batasKelasCH, lastCurahHujanData);
      const kecAktif = document.getElementById('selectKecamatanTren')?.value || 'ALL';
      fokusKecamatanDiPeta(kecAktif, false);
    }

    async function muatCurahHujan(periodeDipilih = null) {
      if (!map.getPane('paneChoropleth')) {
        map.createPane('paneChoropleth');
        map.getPane('paneChoropleth').style.zIndex = 406;
      }

      const url = periodeDipilih ? `/api/curah-hujan?periode=${encodeURIComponent(periodeDipilih)}` : '/api/curah-hujan';
      const data = await (await fetch(url)).json();
      lastCurahHujanData = data;
      batasKelasCH = hitungBatasCH(data);
      perbaruiLegendaCH(batasKelasCH, data);

      periodesCH = data.periodes || [];
      const periodeAktif = data.periode || (periodesCH.length ? periodesCH[periodesCH.length - 1] : '2026-10');
      indexPeriodeCH = Math.max(0, periodesCH.indexOf(periodeAktif));

      // Sinkronkan Time Slider
      const slider = document.getElementById('sliderPeriodeCH');
      if (slider && periodesCH.length > 0) {
        slider.min = 0;
        slider.max = periodesCH.length - 1;
        slider.value = indexPeriodeCH;
        document.getElementById('labelAwalPeriodeCH').innerText = periodesCH[0];
        document.getElementById('labelAkhirPeriodeCH').innerText = periodesCH[periodesCH.length - 1];
      }

      document.getElementById('labelPeriodeCH').innerText = periodeAktif;
      document.getElementById('badgeJumlahPeriodeCH').innerText = `${periodesCH.length} Periode`;
      const elLegPer = document.getElementById('legendaPeriodeAktif');
      if (elLegPer && periodesCH.length > 0) {
        elLegPer.innerText = `${periodesCH[0]} s.d. ${periodesCH[periodesCH.length - 1]} (Aktif: ${periodeAktif})`;
      }
      const minMm = data.summary?.min_mm ?? '-';
      const maxMm = data.summary?.max_mm ?? '-';
      const avgMm = data.summary?.avg_mm ?? '-';
      document.getElementById('statRataCH').innerText = `Rata: ${avgMm} (${minMm}–${maxMm} mm)`;

      const ket = data.summary?.keterangan || 'Data Asli (CHIRPS v2.0)';
      const isSimulasi = ket.toUpperCase().includes('SIMULASI');
      const badgeStatus = document.getElementById('badgeStatusCH');
      badgeStatus.innerText = isSimulasi ? 'SIMULASI' : 'Data Asli';
      badgeStatus.className = isSimulasi
        ? 'px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 border border-amber-300 text-[9px] font-extrabold uppercase'
        : 'px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-extrabold uppercase';

      const btnReset = document.getElementById('btnHapusSimulasiCH');
      const bolehHapusPeriode = isSimulasi || String(periodeAktif || '') > '2026-10';
      if (btnReset) btnReset.classList.toggle('hidden', !bolehHapusPeriode);

      if (layers.curahHujan) map.removeLayer(layers.curahHujan);
      const opasitas = (parseInt(document.getElementById('sliderOpasitasCH')?.value || '72', 10)) / 100;

      const showBatasKec = document.getElementById('chkLayerKecamatan')?.checked !== false;
      layers.curahHujan = L.geoJSON(data, {
        pane: 'paneChoropleth',
        style: f => ({
          color: showBatasKec ? '#0f172a' : 'transparent',
          weight: showBatasKec ? 1.2 : 0,
          fillColor: warnaCurahHujan(Number(f.properties.curah_hujan_mm || 0)),
          fillOpacity: opasitas
        }),
        onEachFeature: (f, l) => {
          const p = f.properties;
          const simBadge = String(p.keterangan || '').toUpperCase().includes('SIMULASI')
            ? '<span class="px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[9px] font-bold">SIMULASI</span>'
            : '<span class="px-1.5 py-0.5 rounded bg-sky-100 text-sky-800 text-[9px] font-bold">Data Asli</span>';

          l.bindTooltip(`<b>Kec. ${p.nama_kecamatan}</b><br>${p.curah_hujan_mm} mm/bln (${p.periode})`, { sticky: true });
          l.bindPopup(`
            <div class="text-xs space-y-1">
              <div class="flex items-center justify-between gap-2">
                <b class="text-sm text-[#0b2545]">Kec. ${p.nama_kecamatan}</b>
                ${simBadge}
              </div>
              <div>Periode: <b>${p.periode}</b></div>
              <div>Curah Hujan: <b class="text-blue-700">${p.curah_hujan_mm} mm/bulan</b></div>
              <div>Kelas: <b>${p.kelas_hujan}</b></div>
              <div>Risiko Historis: <b>${p.tingkat_risiko_wilayah}</b> (${p.jml_titik_banjir} titik)</div>
            </div>
          `);

          l.on('click', () => {
            if (aksi) return;
            tampilkanDetailWilayahCH(p);
            const selTren = document.getElementById('selectKecamatanTren');
            if (selTren && Array.from(selTren.options).some(o => o.value === p.nama_kecamatan)) {
              selTren.value = p.nama_kecamatan;
              muatTrenCurahHujan(false);
            }
            fokusKecamatanDiPeta(p.nama_kecamatan, false);
          });
        }
      });

      if (document.getElementById('chkLayerCurahHujan')?.checked) {
        layers.curahHujan.addTo(map);
      }
      muatBanjirStyleRefresh();
      fokusKecamatanDiPeta(document.getElementById('selectKecamatanTren')?.value || 'ALL', false);
      if (lastTrenData) renderChartTrenCH(lastTrenData);
    }

    function muatBanjirStyleRefresh() {
      const boxRekap = document.getElementById('ringkasanWilayahHistoris');
      if (layers.kecamatan && boxRekap) {
        const spans = boxRekap.querySelectorAll('span.inline-block');
        const namaList = Array.from(spans).map(s => s.innerText.replace(/\s*\(\d+\)$/, '').trim());
        const thnAktif = document.getElementById('filterTahun')?.value || 'all';
        highlightPoligonKecamatan(namaList, thnAktif !== 'all');
      }
    }

    function toggleCurahHujanLayer(aktif) {
      if (layers.curahHujan) {
        aktif ? layers.curahHujan.addTo(map) : map.removeLayer(layers.curahHujan);
      }
      const panelSlider = document.getElementById('panelTimeSliderCH');
      if (panelSlider) panelSlider.classList.toggle('opacity-60', !aktif);
      muatBanjirStyleRefresh();
    }

    function onSliderCurahHujan(val) {
      const idx = parseInt(val, 10);
      if (periodesCH[idx]) {
        muatCurahHujan(periodesCH[idx]);
      }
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

    async function muatTrenCurahHujan(fokusPeta = false) {
      const kec = document.getElementById('selectKecamatanTren')?.value || 'ALL';
      const res = await (await fetch(`/api/curah-hujan/tren?kecamatan=${encodeURIComponent(kec)}`)).json();
      lastTrenData = res;

      if (res.daftar_kecamatan && res.daftar_kecamatan.length) {
        daftarKecamatanCH = res.daftar_kecamatan;
        const sel = document.getElementById('selectKecamatanTren');
        if (sel && sel.options.length <= 1) {
          res.daftar_kecamatan.forEach(nama => {
            const opt = document.createElement('option');
            opt.value = nama;
            opt.text = `Kec. ${nama}`;
            sel.appendChild(opt);
          });
        }
      }

      renderChartTrenCH(res);
      if (fokusPeta) {
        fokusKecamatanDiPeta(kec, true);
      }
    }

    function renderChartTrenCH(data) {
      const canvas = document.getElementById('chartTrenCurahHujan');
      if (!canvas || typeof Chart === 'undefined') return;

      const periodeAktif = periodesCH[indexPeriodeCH] || '';
      const barColors = (data.labels || []).map((lbl, i) => {
        if (lbl === periodeAktif) return '#f26522';
        const isSim = String((data.keterangan_per_periode || [])[i] || '').toUpperCase().includes('SIMULASI');
        return isSim ? '#f59e0b' : '#1d4ed8';
      });

      if (chartTrenCH) {
        chartTrenCH.destroy();
      }

      chartTrenCH = new Chart(canvas.getContext('2d'), {
        data: {
          labels: data.labels || [],
          datasets: [
            {
              type: 'bar',
              label: 'Curah Hujan (mm/bln)',
              data: data.curah_hujan_avg || [],
              backgroundColor: barColors,
              borderRadius: 4,
              yAxisID: 'y',
              order: 2
            },
            {
              type: 'line',
              label: 'Kejadian Banjir (titik)',
              data: data.kejadian_banjir || [],
              borderColor: '#e11d48',
              backgroundColor: '#e11d48',
              borderWidth: 2,
              pointRadius: 3,
              tension: 0.25,
              yAxisID: 'y1',
              order: 1
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          interaction: { mode: 'index', intersect: false },
          plugins: {
            legend: {
              display: true,
              labels: { boxWidth: 10, font: { size: 10 } }
            },
            tooltip: {
              callbacks: {
                afterBody: (items) => {
                  const idx = items[0]?.dataIndex ?? 0;
                  const ket = (data.keterangan_per_periode || [])[idx] || '';
                  return ket ? `Sumber: ${ket}` : '';
                }
              }
            }
          },
          scales: {
            x: { ticks: { font: { size: 9 }, maxRotation: 45 } },
            y: {
              type: 'linear',
              position: 'left',
              beginAtZero: true,
              ticks: { font: { size: 9 } },
              title: { display: true, text: 'mm', font: { size: 9 } }
            },
            y1: {
              type: 'linear',
              position: 'right',
              beginAtZero: true,
              grid: { drawOnChartArea: false },
              ticks: { stepSize: 1, font: { size: 9 } },
              title: { display: true, text: 'Titik', font: { size: 9 } }
            }
          }
        }
      });
    }

    function hitungPeriodeBerikutnya() {
      if (!periodesCH.length) return '2026-11';
      const last = periodesCH[periodesCH.length - 1];
      const [yStr, mStr] = last.split('-');
      let y = parseInt(yStr, 10), m = parseInt(mStr, 10) + 1;
      if (m > 12) { m = 1; y++; }
      return `${y}-${String(m).padStart(2, '0')}`;
    }

    function setTabCH(tab) {
      tabChAktif = tab;
      document.getElementById('panelChForm').classList.toggle('hidden', tab !== 'form');
      document.getElementById('panelChCsv').classList.toggle('hidden', tab !== 'csv');
      document.getElementById('tabChForm').className = tab === 'form'
        ? 'px-3.5 py-2 text-xs font-bold border-b-2 border-[#f26522] text-[#0b2545]'
        : 'px-3.5 py-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800';
      document.getElementById('tabChCsv').className = tab === 'csv'
        ? 'px-3.5 py-2 text-xs font-bold border-b-2 border-[#f26522] text-[#0b2545]'
        : 'px-3.5 py-2 text-xs font-bold border-b-2 border-transparent text-slate-500 hover:text-slate-800';
    }

    function renderGridKecamatanCH(nilaiDasar = 320, pakaiVariasi = true) {
      const grid = document.getElementById('chGridKecamatan');
      if (!grid) return;
      const list = daftarKecamatanCH.length ? daftarKecamatanCH : [
        'BUMIWARAS','ENGGAL','KEDAMAIAN','KEDATON','KEMILING','LABUHANRATU','LANGKAPURA',
        'PANJANG','RAJABASA','SUKABUMI','SUKARAME','TANJUNGKARANG BARAT','TANJUNGKARANG PUSAT',
        'TANJUNGKARANG TIMUR','TANJUNGSENANG','TELUKBETUNG BARAT','TELUKBETUNG SELATAN',
        'TELUKBETUNG TIMUR','TELUKBETUNG UTARA','WAYHALIM'
      ];
      grid.innerHTML = list.map((nama, idx) => {
        const val = pakaiVariasi
          ? (nilaiDasar * (0.88 + ((idx % 7) * 0.045))).toFixed(1)
          : Number(nilaiDasar).toFixed(1);
        return `
          <div class="flex items-center justify-between gap-2 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-1.5">
            <span class="text-[11px] font-semibold text-slate-700 truncate">${nama}</span>
            <input type="number" step="0.1" min="0" data-kec="${nama}" value="${val}" class="ch-kec-input w-20 px-2 py-1 border border-slate-300 rounded text-xs font-bold text-right text-[#0b2545]">
          </div>
        `;
      }).join('');
    }

    function isiCepatKecamatanCH(pakaiVariasi) {
      const dasar = parseFloat(document.getElementById('chNilaiDasar')?.value || '320');
      renderGridKecamatanCH(isNaN(dasar) ? 320 : dasar, pakaiVariasi);
    }

    function bukaModalCurahHujan() {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('curah_hujan', 'Login Admin diperlukan untuk menambah atau mengubah periode curah hujan.');
        return;
      }
      const nextP = hitungPeriodeBerikutnya();
      document.getElementById('chInputPeriode').value = nextP;
      document.getElementById('linkTemplateCsvCH').href = `/api/curah-hujan/template-csv?periode=${encodeURIComponent(nextP)}`;
      document.getElementById('chModalAlert').classList.add('hidden');
      setTabCH('form');
      renderGridKecamatanCH(parseFloat(document.getElementById('chNilaiDasar')?.value || '320'), true);
      document.getElementById('modalCurahHujan').classList.remove('hidden');
    }

    function tutupModalCurahHujan() {
      document.getElementById('modalCurahHujan').classList.add('hidden');
    }

    function tampilAlertModalCH(msg, isError = false) {
      const el = document.getElementById('chModalAlert');
      el.classList.remove('hidden');
      el.className = isError
        ? 'p-2.5 rounded-lg text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200'
        : 'p-2.5 rounded-lg text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200';
      el.innerText = msg;
    }

    async function simpanPeriodeCurahHujan() {
      if (!authState.isAdmin) {
        tutupModalCurahHujan();
        bukaModalLoginAdmin('curah_hujan');
        return;
      }
      const btn = document.getElementById('btnSimpanCH');
      btn.disabled = true;
      btn.innerText = 'Menyimpan...';

      try {
        let resp, json;
        if (tabChAktif === 'csv') {
          const fileInput = document.getElementById('chCsvFile');
          if (!fileInput.files || !fileInput.files[0]) {
            tampilAlertModalCH('Silakan pilih file CSV terlebih dahulu.', true);
            return;
          }
          const fd = new FormData();
          fd.append('csv_file', fileInput.files[0]);
          fd.append('periode', document.getElementById('chInputPeriode').value.trim());
          fd.append('keterangan', document.getElementById('chInputKeterangan').value);
          resp = await apiFetch('/api/curah-hujan', { method: 'POST', body: fd });
          json = await resp.json();
        } else {
          const periode = document.getElementById('chInputPeriode').value.trim();
          const keterangan = document.getElementById('chInputKeterangan').value;
          const items = Array.from(document.querySelectorAll('.ch-kec-input')).map(inp => ({
            nama_kecamatan: inp.dataset.kec,
            curah_hujan_mm: parseFloat(inp.value || '0')
          }));
          resp = await apiFetch('/api/curah-hujan', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ periode, keterangan, items })
          });
          json = await resp.json();
        }

        if (!resp.ok) {
          tampilAlertModalCH(json.message || 'Gagal menyimpan data curah hujan.', true);
          return;
        }

        const chkCH = document.getElementById('chkLayerCurahHujan');
        if (chkCH && !chkCH.checked) {
          chkCH.checked = true;
          toggleCurahHujanLayer(true);
        }

        await muatTrenCurahHujan();
        await muatCurahHujan(json.periode);
        tutupModalCurahHujan();
      } catch (err) {
        tampilAlertModalCH('Terjadi kesalahan jaringan saat menyimpan data.', true);
      } finally {
        btn.disabled = false;
        btn.innerText = 'Simpan & Perbarui Peta';
      }
    }

    async function hapusPeriodeSimulasiAktif() {
      if (!authState.isAdmin) {
        bukaModalLoginAdmin('admin_mode');
        return;
      }
      const periodeAktif = periodesCH[indexPeriodeCH];
      if (!periodeAktif) return;
      const resp = await apiFetch(`/api/curah-hujan/${encodeURIComponent(periodeAktif)}`, { method: 'DELETE' });
      if (!resp.ok) {
        bukaModalLoginAdmin('admin_mode', 'Sesi Admin dibutuhkan untuk menghapus periode curah hujan.');
        return;
      }
      await muatTrenCurahHujan();
      await muatCurahHujan();
    }

    terapkanTampilanAuth();
    initLayers();
    muatTES();
    muatBanjir();
    muatTrenCurahHujan().then(() => muatCurahHujan());
  </script>

</body>
</html>
