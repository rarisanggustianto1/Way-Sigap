@extends('layouts.app')
@section('title','Lapor & Lacak')
@push('head')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<style>
  #laporMap {
    width: 100%;
    height: 100%;
    min-height: 440px;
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
  .leaflet-control-scale-line {
    background: rgba(255, 255, 255, 0.94) !important;
    border: 1.5px solid #0b2545 !important;
    border-top: none !important;
    color: #0b2545 !important;
    font-weight: 800 !important;
    font-size: 10px !important;
    padding: 1px 6px !important;
    border-radius: 0 0 6px 6px !important;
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
  .leaflet-paneMaskKota-pane,
  .leaflet-paneMaskKota-pane path,
  .leaflet-paneZonaLapor-pane,
  .leaflet-paneZonaLapor-pane path,
  .leaflet-paneAlertBanjir-pane,
  .leaflet-paneAlertBanjir-pane path,
  .leaflet-paneOutlineKec-pane,
  .leaflet-paneOutlineKec-pane path {
    pointer-events: none !important;
  }
  @keyframes pulsePending {
    0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.78); }
    50% { transform: scale(1.18); box-shadow: 0 0 0 9px rgba(245, 158, 11, 0); }
  }
  .marker-pending-banjir {
    animation: pulsePending 1.5s infinite ease-in-out;
  }
  #laporMap.mode-pilih-titik .leaflet-interactive,
  #laporMap.mode-pilih-titik .leaflet-marker-icon,
  #laporMap.mode-pilih-titik .leaflet-marker-shadow {
    pointer-events: none !important;
    cursor: crosshair !important;
  }
</style>
@endpush
@section('content')
<div class="h-[calc(100vh-64px)] min-h-[600px] flex flex-col md:flex-row overflow-hidden">
  <!-- Sidebar Kiri Publik: Form Lapor & Lacak Tiket (Verifikasi Khusus di Portal Admin) -->
  <aside class="w-full md:w-[430px] lg:w-[455px] shrink-0 h-[50vh] md:h-full bg-[#f4f7fb] border-b md:border-b-0 md:border-r border-slate-200 overflow-y-auto scroll-slim p-3.5 space-y-3 z-20">
    <!-- Header Ringkas + Statistik -->
    <div class="bg-white border border-slate-200 rounded-xl p-3 shadow-xs">
      <div class="flex items-center justify-between gap-2">
        <div>
          <span class="text-[10px] font-extrabold uppercase tracking-wider text-amber-600">Smart Governance • Smart-Way</span>
          <h1 class="text-sm font-black text-[#0b2545]">Lapor &amp; Lacak Banjir Warga</h1>
        </div>
        <button type="button" onclick="muatSemuaLaporan()" title="Muat ulang data peta & laporan" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-300 text-[11px] font-bold text-[#0b2545] transition">↻ Refresh</button>
      </div>
      <div class="grid grid-cols-3 gap-2 mt-2.5">
        <div class="rounded-lg border border-amber-200 bg-amber-50/70 p-2 text-center">
          <div id="statPending" class="text-base font-black text-amber-700">0</div>
          <div class="text-[9.5px] font-bold text-amber-800">Menunggu Admin</div>
        </div>
        <div class="rounded-lg border border-red-200 bg-red-50/70 p-2 text-center">
          <div id="statMerahAktif" class="text-base font-black text-red-700">0</div>
          <div class="text-[9.5px] font-bold text-red-800">Warga Terverifikasi</div>
        </div>
        <div class="rounded-lg border border-slate-200 bg-slate-50 p-2 text-center">
          <div id="statTotalTitik" class="text-base font-black text-[#0b2545]">0</div>
          <div class="text-[9.5px] font-bold text-slate-600">Total Titik Banjir</div>
        </div>
      </div>
    </div>

    <!-- Banner Mode Klik Peta -->
    <div id="bannerPilihPeta" class="hidden bg-[#081a33] text-white text-xs px-3.5 py-2.5 rounded-xl flex items-center justify-between shadow-md border-l-4 border-amber-400">
      <div class="flex items-center gap-2 min-w-0">
        <span class="w-2 h-2 rounded-full bg-amber-400 animate-ping shrink-0"></span>
        <span class="font-semibold truncate">Klik lokasi genangan di peta Bandar Lampung...</span>
      </div>
      <button type="button" onclick="setModePilihPeta(false)" class="px-2 py-0.5 rounded bg-white/15 hover:bg-white/25 text-amber-300 font-bold text-[11px] ml-2 shrink-0">Batal</button>
    </div>

    <!-- Tab Publik (2 Tab Bersih: Lapor Banjir & Lacak Tiket) -->
    <div class="flex rounded-xl bg-slate-200/80 p-1 gap-1">
      <button type="button" id="tabBtnLapor" onclick="setLaporTab('lapor')" class="flex-1 rounded-lg bg-white text-[#0b2545] px-2 py-2 text-xs font-bold shadow-xs transition">Lapor Banjir</button>
      <button type="button" id="tabBtnLacak" onclick="setLaporTab('lacak')" class="flex-1 rounded-lg text-slate-600 hover:text-slate-900 px-2 py-2 text-xs font-bold transition">Lacak Tiket &amp; Status</button>
    </div>

    <!-- TAB 1: FORM LAPOR BANJIR (KLIK PETA ATAU INPUT MANUAL) -->
    <section id="panelTabLapor" class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
      <div class="bg-[#081a33] text-white px-4 py-3 border-b-2 border-amber-400">
        <h2 class="font-bold text-xs uppercase tracking-wide">Kirim Laporan Kejadian Banjir</h2>
        <p class="text-[10.5px] text-slate-300 mt-0.5">Klik langsung titik lokasi di peta <b>atau</b> ketik alamat &amp; pilih kecamatan secara manual (tanpa login).</p>
      </div>

      <form id="formLaporWarga" onsubmit="submitLaporanWarga(event)" class="p-3.5 space-y-3">
        <!-- Pilihan Cepat Cara Tentukan Lokasi -->
        <div class="grid grid-cols-2 gap-2">
          <button type="button" id="btnModeKlikPeta" onclick="setModePilihPeta(!modePilihPeta)" class="flex items-center justify-center gap-1.5 py-2 px-2.5 rounded-lg bg-[#0b2545] hover:bg-[#081a33] text-white font-bold text-[11px] shadow-xs transition">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            <span>Klik Lokasi di Peta</span>
          </button>
          <button type="button" onclick="fokusInputManual()" class="flex items-center justify-center gap-1.5 py-2 px-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 border border-slate-300 text-[#0b2545] font-bold text-[11px] transition">
            <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
            <span>Ketik Alamat Manual</span>
          </button>
        </div>

        <!-- Status Wilayah Terdeteksi / Dipilih -->
        <div class="p-2.5 rounded-lg bg-amber-50 border border-amber-200 text-xs flex items-center justify-between gap-2">
          <div class="min-w-0">
            <div class="flex items-center gap-1.5">
              <span class="text-[9.5px] font-extrabold uppercase text-amber-800">Wilayah Lokasi Laporan</span>
              <span id="badgeSumberLokasi" class="hidden px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold">Klik Peta</span>
            </div>
            <div id="lwKecLabel" class="font-extrabold text-[#0b2545] text-xs truncate mt-0.5">Belum dipilih — klik peta atau pilih kecamatan</div>
          </div>
          <span id="lwKoordLabel" class="text-[10px] font-mono text-slate-500 shrink-0">-</span>
        </div>

        <!-- Nama Lokasi / Alamat + Tombol Cari di Peta -->
        <div>
          <label for="lwNamaLokasi" class="text-[11px] font-bold text-slate-700">Nama Lokasi / Alamat Genangan <span class="text-rose-600">*</span></label>
          <div class="mt-1 flex gap-1.5">
            <input type="text" id="lwNamaLokasi" required placeholder="Contoh: Jl. Teuku Cik Ditiro / Depan Pasar" class="flex-1 min-w-0 px-3 py-2 border border-slate-300 rounded-lg text-xs focus:border-[#0b2545] focus:ring-2 focus:ring-blue-100 outline-none">
            <button type="button" id="btnCariAlamat" onclick="cariAlamatDiPeta()" title="Cari alamat ini di peta Bandar Lampung" class="px-2.5 py-2 rounded-lg bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold shrink-0 transition">Cari Peta</button>
          </div>
          <p class="mt-1 text-[10px] text-slate-400">Ketik alamat lalu klik <b>Cari Peta</b>, atau pilih kecamatan di bawah, atau langsung klik peta di kanan.</p>
        </div>

        <!-- Pilih Kecamatan (Otomatis dari Peta / Pilih Manual) -->
        <div>
          <label for="lwKecamatanSelect" class="text-[11px] font-bold text-slate-700">Kecamatan (Otomatis dari Peta / Pilih Manual) <span class="text-rose-600">*</span></label>
          <select id="lwKecamatanSelect" onchange="onPilihKecamatanManual(this.value)" class="w-full mt-1 px-3 py-2 bg-slate-50 border border-slate-300 rounded-lg text-xs font-semibold text-slate-800 focus:border-[#0b2545] outline-none">
            <option value="">-- Klik Peta atau Pilih Kecamatan --</option>
          </select>
        </div>

        <!-- Pelapor & Tinggi Air -->
        <div class="grid grid-cols-2 gap-2.5">
          <div>
            <label for="lwPelapor" class="text-[11px] font-bold text-slate-700">Nama Pelapor</label>
            <input type="text" id="lwPelapor" placeholder="Contoh: Budi / RT 03" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-xs focus:border-[#0b2545] outline-none">
          </div>
          <div>
            <label for="lwTinggiAir" class="text-[11px] font-bold text-slate-700">Tinggi Air (cm) <span class="text-rose-600">*</span></label>
            <input type="number" id="lwTinggiAir" min="5" max="500" value="50" required class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-xs font-extrabold text-rose-700 focus:border-[#0b2545] outline-none">
            <div class="mt-1 flex gap-1">
              @foreach([30, 50, 80, 120] as $cm)
              <button type="button" onclick="document.getElementById('lwTinggiAir').value={{ $cm }}" class="flex-1 py-0.5 rounded bg-slate-100 hover:bg-rose-100 text-[9.5px] font-bold text-slate-600 hover:text-rose-700">{{ $cm }}</button>
              @endforeach
            </div>
          </div>
        </div>

        <!-- Keterangan Kondisi Lapangan -->
        <div>
          <label for="lwKet" class="text-[11px] font-bold text-slate-700">Keterangan Kondisi Lapangan</label>
          <textarea id="lwKet" rows="2" placeholder="Contoh: Air meluap ke jalan, kendaraan roda dua sulit melintas" class="w-full mt-1 px-3 py-2 border border-slate-300 rounded-lg text-xs focus:border-[#0b2545] outline-none"></textarea>
        </div>

        <!-- Opsi Koordinat Manual & Periode -->
        <details class="rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2 text-[11px]">
          <summary class="cursor-pointer font-bold text-slate-600 select-none">Atur Koordinat Manual (Lat/Lng) &amp; Periode</summary>
          <div class="mt-2.5 grid grid-cols-3 gap-2">
            <div>
              <label for="lwLat" class="text-[10px] font-bold text-slate-500">Latitude</label>
              <input type="number" step="any" id="lwLat" onchange="onInputKoordinatManual()" placeholder="-5.425" class="w-full mt-0.5 px-2 py-1.5 bg-white border border-slate-300 rounded text-[11px] font-mono">
            </div>
            <div>
              <label for="lwLng" class="text-[10px] font-bold text-slate-500">Longitude</label>
              <input type="number" step="any" id="lwLng" onchange="onInputKoordinatManual()" placeholder="105.265" class="w-full mt-0.5 px-2 py-1.5 bg-white border border-slate-300 rounded text-[11px] font-mono">
            </div>
            <div>
              <label for="lwPeriode" class="text-[10px] font-bold text-slate-500">Periode</label>
              <input type="text" id="lwPeriode" value="2026-10" pattern="\d{4}-(0[1-9]|1[0-2])" class="w-full mt-0.5 px-2 py-1.5 bg-white border border-slate-300 rounded text-[11px] font-mono">
            </div>
          </div>
        </details>

        <button type="submit" id="btnSubmitLapor" class="w-full py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-sm transition">
          Kirim Laporan Banjir
        </button>

        <p class="text-[10px] text-slate-500 leading-relaxed">
          Laporan warga otomatis masuk ke <b>Portal Admin BPBD</b> dan tampil di peta sebagai <b>simbol oranye berdenyut (!)</b>. Proses verifikasi dilakukan sepenuhnya oleh petugas Admin BPBD.
        </p>
      </form>
    </section>

    <!-- TAB 2: LACAK TIKET & STATUS LAPORAN (READ-ONLY UNTUK WARGA) -->
    <section id="panelTabLacak" class="hidden space-y-3">
      <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-blue-600"></span>
          <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Lacak Status Tiket Laporan</h2>
        </div>
        <div class="p-3.5 space-y-2.5">
          <div class="flex gap-1.5">
            <input id="kodeCari" type="text" placeholder="Contoh: SIGAP-2026-0062" onkeydown="if(event.key==='Enter'){event.preventDefault();lacakTiket();}" class="flex-1 min-w-0 px-3 py-2 border border-slate-300 rounded-lg text-xs font-semibold uppercase focus:border-[#0b2545] outline-none">
            <button type="button" onclick="lacakTiket()" class="px-4 py-2 rounded-lg bg-[#0b2545] hover:bg-[#081a33] text-amber-300 text-xs font-bold shrink-0 transition">Lacak</button>
          </div>
          <div id="hasilLacak" class="hidden rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs"></div>
        </div>
      </div>

      <!-- Daftar Laporan Warga Menunggu Verifikasi (Hanya Pantau / Read-Only) -->
      <div class="bg-white border border-slate-200 rounded-xl shadow-xs overflow-hidden">
        <div class="bg-slate-50 border-b border-slate-200 px-3.5 py-2.5 flex items-center justify-between">
          <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
            <h2 class="font-bold text-xs text-[#0b2545] uppercase tracking-wide">Antrean Verifikasi Admin BPBD</h2>
          </div>
          <span id="badgePendingPublik" class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-bold">0 Pending</span>
        </div>
        <div id="daftarLaporanPending" class="p-3 space-y-2 max-h-[420px] overflow-y-auto scroll-slim">
          <div class="text-xs text-slate-400 text-center py-4">Memuat laporan masyarakat...</div>
        </div>
      </div>
    </section>
  </aside>

  <!-- Kontainer Peta Kanan -->
  <div class="relative flex-1 min-w-0 min-h-0 h-full bg-slate-200">
    <div id="laporMap"></div>

    <!-- Floating Bar Aksi Cepat -->
    <div class="absolute top-3 right-3 left-14 md:left-auto z-[450] flex flex-wrap items-center justify-end gap-2">
      <button type="button" onclick="setModePilihPeta(!modePilihPeta)" class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold shadow-lg border border-rose-400/50 transition">
        <span class="w-2 h-2 rounded-full bg-white animate-pulse"></span>
        <span>+ Klik Peta untuk Lapor</span>
      </button>
      <label class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/95 backdrop-blur-sm border border-slate-200 shadow-lg text-[11px] font-bold text-[#0b2545] cursor-pointer select-none">
        <input type="checkbox" id="chkShowZona" checked onchange="toggleZonaLapor(this.checked)" class="accent-rose-600 w-3.5 h-3.5">
        <span>Zona Rawan</span>
      </label>
      <label class="flex items-center gap-1.5 px-3 py-2 rounded-xl bg-white/95 backdrop-blur-sm border border-slate-200 shadow-lg text-[11px] font-bold text-[#0b2545] cursor-pointer select-none">
        <input type="checkbox" id="chkShowHistoris" checked onchange="toggleHistoris(this.checked)" class="accent-rose-600 w-3.5 h-3.5">
        <span>Banjir Historis</span>
      </label>
      <button type="button" onclick="resetViewLapor()" class="px-3 py-2 rounded-xl bg-white/95 hover:bg-slate-50 backdrop-blur-sm border border-slate-200 shadow-lg text-[11px] font-bold text-[#0b2545] transition">
        Reset Peta
      </button>
    </div>

    <!-- Legenda Status Laporan -->
    <div class="hidden sm:block absolute bottom-4 left-3 z-[450] bg-white/95 backdrop-blur-sm border border-slate-200 rounded-xl shadow-lg px-3 py-2.5 text-[10px] text-slate-700 max-w-[285px]">
      <div class="font-extrabold text-[#0b2545] uppercase tracking-wider text-[9.5px] pb-1.5 mb-1.5 border-b border-slate-100">Legenda Simbol Laporan Smart-Way</div>
      <div class="space-y-1.5">
        <div class="flex items-center gap-2">
          <span class="w-4 h-4 rounded-full bg-amber-500 border-2 border-amber-900 text-white font-black text-[9px] inline-flex items-center justify-center shrink-0">!</span>
          <span><b>Menunggu Verifikasi Admin</b> (Laporan Baru)</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-4 h-4 rounded-full bg-red-600 border-2 border-white ring-2 ring-red-400 text-white font-black text-[9px] inline-flex items-center justify-center shrink-0">!</span>
          <span><b>Terverifikasi BPBD</b> (Daerah Merah Siaga)</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-3.5 h-2.5 rounded-xs bg-red-600/60 border border-red-800 inline-block shrink-0"></span>
          <span>Kecamatan Siaga Banjir (Terverifikasi)</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="inline-flex gap-0.5 shrink-0"><i class="w-2 h-2 rounded-xs bg-[#ef4444]"></i><i class="w-2 h-2 rounded-xs bg-[#facc15]"></i><i class="w-2 h-2 rounded-xs bg-[#22c55e]"></i></span>
          <span>Zona Kerawanan (Bahaya / Sedang / Aman)</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-3 h-3 rounded-full bg-rose-600 border-2 border-white shadow-xs inline-block shrink-0 ml-0.5"></span>
          <span>Titik Banjir Historis (2022–2026)</span>
        </div>
        <div class="flex items-center gap-2">
          <span class="w-3.5 h-3.5 rounded-full bg-blue-600 border-2 border-white shadow-xs inline-block shrink-0"></span>
          <span>Pin Pilihan Lokasi Laporan (Bisa Digeser)</span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal Bukti Kode Tiket Laporan Warga -->
<div id="modalKodeTiket" class="hidden fixed inset-0 z-[1350] bg-slate-950/70 backdrop-blur-xs items-center justify-center p-4">
  <div class="bg-white rounded-2xl max-w-sm w-full p-5 text-center shadow-2xl border border-slate-200">
    <div class="w-12 h-12 mx-auto rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center text-xl font-black">✓</div>
    <h3 class="mt-3 font-extrabold text-base text-[#0b2545]">Laporan Berhasil Dikirim!</h3>
    <p class="mt-1 text-xs text-slate-600">Simbol <b class="text-amber-700">oranye berdenyut (!)</b> telah tampil di peta dan masuk ke <b>Portal Admin BPBD</b> untuk diverifikasi. Simpan kode tiket Anda:</p>
    <div id="modalNilaiTiket" class="my-3 py-3 rounded-xl bg-[#081a33] text-amber-300 text-lg font-black tracking-widest select-all border border-amber-400/30"></div>
    <div class="flex gap-2">
      <button type="button" onclick="salinKodeTiketModal()" class="flex-1 py-2.5 rounded-xl bg-[#0b2545] hover:bg-[#081a33] text-white text-xs font-bold transition">Salin Kode</button>
      <button type="button" onclick="bukaLacakDariModal()" class="flex-1 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold transition">Lacak Tiket</button>
    </div>
    <button type="button" onclick="tutupModalTiket()" class="mt-2 w-full py-2 text-xs font-semibold text-slate-500 hover:bg-slate-100 rounded-lg transition">Lihat di Peta</button>
  </div>
</div>
@endsection
@push('scripts')
<script>
  const laporMap = L.map('laporMap', { zoomControl: true }).setView([-5.425, 105.265], 12);
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    attribution: '&copy; OpenStreetMap | Smart-Way Kota Bandar Lampung'
  }).addTo(laporMap);

  L.control.scale({ position: 'bottomright', metric: true, imperial: false, maxWidth: 150 }).addTo(laporMap);
  const NorthArrow = L.Control.extend({
    options: { position: 'topleft' },
    onAdd: function () {
      const div = L.DomUtil.create('div', 'bg-white/95 backdrop-blur-sm border border-slate-300 rounded-xl shadow-md px-2 py-1.5 flex flex-col items-center justify-center select-none pointer-events-none');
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
  new NorthArrow().addTo(laporMap);

  function createMapPane(name, zIndex, nonInteractive = false) {
    if (!laporMap.getPane(name)) laporMap.createPane(name);
    const p = laporMap.getPane(name);
    p.style.zIndex = zIndex;
    if (nonInteractive) p.style.pointerEvents = 'none';
    return p;
  }
  createMapPane('paneMaskKota', 390, true);
  createMapPane('paneBatasKecamatan', 402, false);
  createMapPane('paneZonaLapor', 405, true);
  createMapPane('paneAlertBanjir', 410, true);
  createMapPane('paneOutlineKec', 415, true);

  const mapBox = document.getElementById('laporMap');
  const syncLaporMap = () => laporMap.invalidateSize({ animate: false });
  if (typeof ResizeObserver !== 'undefined' && mapBox) {
    let raf = null;
    new ResizeObserver(() => {
      if (raf) cancelAnimationFrame(raf);
      raf = requestAnimationFrame(syncLaporMap);
    }).observe(mapBox);
  }
  window.addEventListener('resize', () => { syncLaporMap(); setTimeout(syncLaporMap, 120); });
  setTimeout(syncLaporMap, 150);

  let modePilihPeta = false;
  let kecamatanFeatures = [];
  let centroidByKecNorm = {};
  let layerZonaLapor = null;
  let layerAlertMerah = null;
  let layerLaporanWarga = null;
  let layerBanjirHistoris = null;
  let pinLokasiBaru = null;
  let markerById = {};
  let lastKodeTiket = '';

  function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }
  function normKey(s) {
    return String(s || '').toUpperCase().replace(/^KEC\.?\s*/i, '').replace(/\s+/g, '').trim();
  }

  function setLaporTab(tab) {
    document.getElementById('panelTabLapor').classList.toggle('hidden', tab !== 'lapor');
    document.getElementById('panelTabLacak').classList.toggle('hidden', tab !== 'lacak');
    document.getElementById('tabBtnLapor').className = 'flex-1 rounded-lg px-2 py-2 text-xs font-bold transition ' + (tab === 'lapor' ? 'bg-white text-[#0b2545] shadow-xs' : 'text-slate-600 hover:text-slate-900');
    document.getElementById('tabBtnLacak').className = 'flex-1 rounded-lg px-2 py-2 text-xs font-bold transition ' + (tab === 'lacak' ? 'bg-white text-[#0b2545] shadow-xs' : 'text-slate-600 hover:text-slate-900');
  }

  function setModePilihPeta(aktif) {
    modePilihPeta = !!aktif;
    laporMap.getContainer().classList.toggle('mode-pilih-titik', modePilihPeta);
    laporMap.getContainer().style.cursor = modePilihPeta ? 'crosshair' : '';
    document.getElementById('bannerPilihPeta').classList.toggle('hidden', !modePilihPeta);
    const btn = document.getElementById('btnModeKlikPeta');
    if (btn) {
      btn.className = modePilihPeta
        ? 'flex items-center justify-center gap-1.5 py-2 px-2.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-slate-950 font-bold text-[11px] shadow-xs transition'
        : 'flex items-center justify-center gap-1.5 py-2 px-2.5 rounded-lg bg-[#0b2545] hover:bg-[#081a33] text-white font-bold text-[11px] shadow-xs transition';
    }
    if (modePilihPeta) {
      setLaporTab('lapor');
      laporMap.closePopup();
    }
  }

  function fokusInputManual() {
    setModePilihPeta(false);
    setLaporTab('lapor');
    document.getElementById('lwNamaLokasi')?.focus();
    tampilToast('Ketik alamat lalu klik "Cari Peta" atau pilih Kecamatan secara manual.', 'info');
  }

  function resetViewLapor() {
    syncLaporMap();
    laporMap.setView([-5.425, 105.265], 12);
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
    for (const f of kecamatanFeatures) {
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
    if (Math.abs(area2) > 1e-12) return { lat: cy / (3 * area2), lng: cx / (3 * area2), area: Math.abs(area2) / 2 };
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

  function tetapkanLokasiLaporan(lat, lng, sumber = 'Klik Peta', kecOverride = null) {
    const kecDeteksi = kecOverride || cariKecamatanDariKoordinat(lng, lat) || document.getElementById('lwKecamatanSelect')?.value || 'Bandar Lampung';

    document.getElementById('lwLat').value = Number(lat).toFixed(6);
    document.getElementById('lwLng').value = Number(lng).toFixed(6);
    document.getElementById('lwKecLabel').textContent = 'Kec. ' + kecDeteksi;
    document.getElementById('lwKoordLabel').textContent = `${Number(lat).toFixed(4)}, ${Number(lng).toFixed(4)}`;

    const badge = document.getElementById('badgeSumberLokasi');
    if (badge) {
      badge.textContent = sumber;
      badge.className = sumber === 'Klik Peta'
        ? 'px-1.5 py-0.5 rounded bg-emerald-100 text-emerald-800 text-[9px] font-bold'
        : 'px-1.5 py-0.5 rounded bg-blue-100 text-blue-800 text-[9px] font-bold';
    }

    const sel = document.getElementById('lwKecamatanSelect');
    if (sel) {
      const targetNorm = normKey(kecDeteksi);
      for (const opt of sel.options) {
        if (normKey(opt.value) === targetNorm) {
          sel.value = opt.value;
          break;
        }
      }
    }

    if (pinLokasiBaru) laporMap.removeLayer(pinLokasiBaru);
    const pinIcon = L.divIcon({
      html: `<div style="display:flex;flex-direction:column;align-items:center;">
        <div style="background:#2563eb;color:#fff;border:2.5px solid #fff;border-radius:999px;padding:2px 8px;font-weight:800;font-size:10px;white-space:nowrap;box-shadow:0 3px 10px rgba(37,99,235,0.5);">📍 Titik Lapor</div>
        <div style="width:0;height:0;border-left:6px solid transparent;border-right:6px solid transparent;border-top:8px solid #2563eb;margin-top:-1px;"></div>
      </div>`,
      className: '',
      iconSize: [94, 30],
      iconAnchor: [47, 30]
    });
    pinLokasiBaru = L.marker([lat, lng], { icon: pinIcon, draggable: true, zIndexOffset: 900 })
      .addTo(laporMap)
      .bindPopup(`<div class="text-xs"><b class="text-blue-700">Lokasi Laporan Baru</b><br>Kec. <b>${escHtml(kecDeteksi)}</b><br><span class="text-[10px] text-slate-500">Geser pin ini bila ingin menyesuaikan titik.</span></div>`);

    pinLokasiBaru.on('dragend', e => {
      const p = e.target.getLatLng();
      tetapkanLokasiLaporan(p.lat, p.lng, 'Geser Pin');
    });
  }

  function onPilihKecamatanManual(namaKec) {
    if (!namaKec) return;
    const c = centroidByKecNorm[normKey(namaKec)];
    if (c) {
      tetapkanLokasiLaporan(c.lat, c.lng, 'Pilih Kecamatan', namaKec);
      laporMap.setView([c.lat, c.lng], 13);
    } else {
      document.getElementById('lwKecLabel').textContent = 'Kec. ' + namaKec;
    }
  }

  function onInputKoordinatManual() {
    const lat = parseFloat(document.getElementById('lwLat').value);
    const lng = parseFloat(document.getElementById('lwLng').value);
    if (!isNaN(lat) && !isNaN(lng) && lat >= -10 && lat <= 0 && lng >= 100 && lng <= 110) {
      tetapkanLokasiLaporan(lat, lng, 'Koordinat Manual');
      laporMap.setView([lat, lng], 14);
    }
  }

  async function cariAlamatDiPeta() {
    const alamat = (document.getElementById('lwNamaLokasi')?.value || '').trim();
    if (!alamat) {
      tampilToast('Ketik nama jalan atau lokasi terlebih dahulu.', 'error');
      document.getElementById('lwNamaLokasi')?.focus();
      return;
    }
    const btn = document.getElementById('btnCariAlamat');
    btn.disabled = true;
    btn.textContent = 'Mencari...';
    try {
      const query = `${alamat}, Bandar Lampung, Lampung, Indonesia`;
      const url = `https://nominatim.openstreetmap.org/search?format=json&limit=1&bounded=1&viewbox=105.14,-5.32,105.38,-5.52&q=${encodeURIComponent(query)}`;
      const res = await fetch(url, { headers: { 'Accept': 'application/json' } });
      const items = await res.json();
      if (Array.isArray(items) && items.length > 0) {
        const lat = parseFloat(items[0].lat);
        const lng = parseFloat(items[0].lon);
        if (lat >= -10 && lat <= 0 && lng >= 100 && lng <= 110) {
          tetapkanLokasiLaporan(lat, lng, 'Cari Alamat');
          laporMap.setView([lat, lng], 15);
          tampilToast('Lokasi ditemukan di peta! Anda dapat menggeser pin bila perlu.', 'success');
          return;
        }
      }
      const alamatNorm = normKey(alamat);
      for (const f of kecamatanFeatures) {
        const nm = f.properties?.nama_kecamatan || '';
        if (nm && alamatNorm.includes(normKey(nm))) {
          onPilihKecamatanManual(nm);
          tampilToast(`Alamat diarahkan ke wilayah Kec. ${nm}.`, 'info');
          return;
        }
      }
      tampilToast('Alamat spesifik tidak ditemukan. Silakan pilih Kecamatan atau klik langsung pada peta.', 'info');
    } catch (err) {
      tampilToast('Pencarian alamat tidak terjangkau. Pilih Kecamatan atau klik peta.', 'info');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Cari Peta';
    }
  }

  laporMap.on('click', e => {
    const { lat, lng } = e.latlng;
    tetapkanLokasiLaporan(lat, lng, 'Klik Peta');
    if (modePilihPeta) setModePilihPeta(false);
    setLaporTab('lapor');
    const inp = document.getElementById('lwNamaLokasi');
    if (inp && !inp.value.trim()) inp.focus();
  });

  async function muatKecamatanLapor() {
    try {
      const kec = await fetchJsonSafe('/api/layers/kecamatan');
      kecamatanFeatures = kec?.features || [];
      const sel = document.getElementById('lwKecamatanSelect');
      const namaList = [];

      kecamatanFeatures.forEach(f => {
        const nama = f.properties?.nama_kecamatan;
        if (!nama) return;
        const kn = normKey(nama);
        if (!centroidByKecNorm[kn]) {
          const c = hitungCentroidPoligon(f.geometry);
          if (c) centroidByKecNorm[kn] = c;
          namaList.push(nama);
        }
      });

      namaList.sort((a, b) => a.localeCompare(b));
      if (sel) {
        sel.innerHTML = '<option value="">-- Klik Peta atau Pilih Kecamatan --</option>' +
          namaList.map(n => `<option value="${escHtml(n)}">Kec. ${escHtml(n)}</option>`).join('');
      }

      L.geoJSON(kec, {
        pane: 'paneBatasKecamatan',
        style: { color: '#475569', weight: 1.2, fillColor: '#e2e8f0', fillOpacity: 0.14 },
        onEachFeature: (f, l) => l.bindTooltip(`Kec. ${escHtml(f.properties?.nama_kecamatan || '')}`, { sticky: true })
      }).addTo(laporMap);

      L.geoJSON(kec, {
        pane: 'paneOutlineKec',
        interactive: false,
        style: { color: '#0f172a', weight: 1.8, opacity: 0.85, fillOpacity: 0 }
      }).addTo(laporMap);

      const worldRing = [[-180, -90], [180, -90], [180, 90], [-180, 90], [-180, -90]];
      const holes = [];
      kecamatanFeatures.forEach(f => {
        const g = f.geometry;
        if (!g) return;
        if (g.type === 'Polygon') holes.push(g.coordinates[0]);
        else if (g.type === 'MultiPolygon') g.coordinates.forEach(p => holes.push(p[0]));
      });
      if (holes.length) {
        L.geoJSON({ type: 'Feature', geometry: { type: 'Polygon', coordinates: [worldRing, ...holes] } }, {
          pane: 'paneMaskKota',
          interactive: false,
          style: { color: 'transparent', fillColor: '#0f172a', fillOpacity: 0.25 }
        }).addTo(laporMap);
      }
    } catch (e) { console.warn('Gagal muat batas kecamatan:', e); }
  }

  function infoZonaLapor(p) {
    const s = String(p?.kelas_rawan || JSON.stringify(p || {})).toLowerCase();
    if (s.includes('tinggi') || s.includes('bahaya') || s.includes('merah') || s.includes('0-250') || s.includes('0 - 250')) {
      return { fillColor: '#ef4444', color: '#b91c1c', order: 3 };
    }
    if (s.includes('sedang') || s.includes('kuning') || s.includes('250-500') || s.includes('250 - 500')) {
      return { fillColor: '#facc15', color: '#ca8a04', order: 2 };
    }
    return { fillColor: '#22c55e', color: '#15803d', order: 1 };
  }

  async function muatZonaLapor() {
    try {
      const zona = await fetchJsonSafe('/api/layers/zona');
      const sorted = {
        type: 'FeatureCollection',
        features: [...(zona.features || [])].sort((a, b) => infoZonaLapor(a.properties).order - infoZonaLapor(b.properties).order)
      };
      if (layerZonaLapor) laporMap.removeLayer(layerZonaLapor);
      layerZonaLapor = L.geoJSON(sorted, {
        pane: 'paneZonaLapor',
        interactive: false,
        style: f => {
          const iz = infoZonaLapor(f.properties);
          return { color: iz.color, weight: 0.6, fillColor: iz.fillColor, fillOpacity: 0.34 };
        }
      });
      if (document.getElementById('chkShowZona')?.checked !== false) {
        layerZonaLapor.addTo(laporMap);
      }
    } catch (e) { console.warn('Gagal muat zona kerawanan:', e); }
  }

  function toggleZonaLapor(show) {
    if (!layerZonaLapor) return;
    show ? layerZonaLapor.addTo(laporMap) : laporMap.removeLayer(layerZonaLapor);
  }

  function bangunOverlayMerahSiaga(alertSet) {
    if (layerAlertMerah) { laporMap.removeLayer(layerAlertMerah); layerAlertMerah = null; }
    if (!kecamatanFeatures.length || !alertSet.size) return;
    const matched = kecamatanFeatures.filter(f => alertSet.has(normKey(f.properties?.nama_kecamatan)));
    if (!matched.length) return;
    layerAlertMerah = L.geoJSON({ type: 'FeatureCollection', features: matched }, {
      pane: 'paneAlertBanjir',
      interactive: false,
      style: { color: '#991b1b', weight: 3.2, opacity: 0.98, fillColor: '#ef4444', fillOpacity: 0.56 }
    }).addTo(laporMap);
  }

  function toggleHistoris(show) {
    if (!layerBanjirHistoris) return;
    show ? layerBanjirHistoris.addTo(laporMap) : laporMap.removeLayer(layerBanjirHistoris);
  }

  function buatPopupPublikBanjir(p) {
    const isPending = p.status_verifikasi === 'Menunggu Verifikasi';
    const isWargaVerif = !isPending && (p.is_laporan_warga || String(p.keterangan || '').includes('[LAPORAN WARGA]'));
    const ketClean = String(p.keterangan || '').replace('[LAPORAN WARGA] ', '');
    const statusBadge = isPending
      ? '<span class="px-1.5 py-0.5 bg-amber-100 text-amber-800 rounded text-[10px] font-bold">Menunggu Verifikasi Admin</span>'
      : (isWargaVerif
        ? '<span class="px-1.5 py-0.5 bg-red-600 text-white rounded text-[10px] font-bold">Terverifikasi • Daerah Merah</span>'
        : `<span class="px-1.5 py-0.5 bg-rose-100 text-rose-800 rounded text-[10px] font-bold">Historis ${escHtml(p.tahun_kejadian)}</span>`);

    const infoVerif = isPending
      ? '<div class="mt-1.5 px-2 py-1.5 rounded bg-amber-50 border border-amber-200 text-[10px] text-amber-900">Laporan telah masuk ke <b>Portal Admin BPBD</b> dan sedang menunggu verifikasi resmi.</div>'
      : '';

    return `
      <div class="text-xs min-w-[215px] space-y-0.5">
        <div class="flex items-center justify-between gap-1.5 flex-wrap">
          <b class="${isPending ? 'text-amber-700' : 'text-rose-600'} text-sm">${escHtml(p.nama_lokasi)}</b>
          ${statusBadge}
        </div>
        <div>Kecamatan: <b>${escHtml(p.kecamatan || '-')}</b></div>
        <div>Tinggi Air: <b>${escHtml(p.tinggi_air_cm ?? 40)} cm</b></div>
        <div>Kode Tiket: <b class="font-mono">${escHtml(p.kode_tiket || '-')}</b></div>
        <div class="text-slate-600">${escHtml(ketClean)}</div>
        ${p.catatan_tindak_lanjut ? `<div class="mt-1 p-1.5 rounded bg-slate-100 text-[10.5px]"><b>Tindak Lanjut BPBD:</b> ${escHtml(p.catatan_tindak_lanjut)}</div>` : ''}
        ${infoVerif}
      </div>`;
  }

  async function muatSemuaLaporan(fokusLaporanId = null) {
    try {
      if (layerLaporanWarga) { laporMap.removeLayer(layerLaporanWarga); layerLaporanWarga = null; }
      if (layerBanjirHistoris) { laporMap.removeLayer(layerBanjirHistoris); layerBanjirHistoris = null; }
      markerById = {};

      const data = await fetchJsonSafe('/api/layers/banjir');
      const all = data.features || [];

      const laporanFeatures = [];
      const historisFeatures = [];
      const alertSet = new Set();
      let pendingCount = 0;
      let merahAktifCount = 0;

      all.forEach(f => {
        const p = f.properties || {};
        const isPending = p.status_verifikasi === 'Menunggu Verifikasi';
        const isVerified = p.status_verifikasi === 'Terverifikasi';
        const isWarga = isPending || p.is_laporan_warga || String(p.keterangan || '').includes('[LAPORAN WARGA]');

        if (isVerified) {
          let kNama = p.kecamatan;
          if (!kNama || kNama === '-' || normKey(kNama) === 'BANDARLAMPUNG') {
            const c = f.geometry?.coordinates;
            if (c && c.length >= 2) kNama = cariKecamatanDariKoordinat(c[0], c[1]) || kNama;
          }
          if (kNama) alertSet.add(normKey(kNama));
        }

        if (isPending) {
          pendingCount++;
          laporanFeatures.push(f);
        } else if (isWarga) {
          merahAktifCount++;
          laporanFeatures.push(f);
        } else {
          historisFeatures.push(f);
        }
      });

      document.getElementById('statPending').textContent = pendingCount;
      document.getElementById('statMerahAktif').textContent = merahAktifCount;
      document.getElementById('statTotalTitik').textContent = all.length;
      document.getElementById('badgePendingPublik').textContent = `${pendingCount} Pending`;

      bangunOverlayMerahSiaga(alertSet);

      layerBanjirHistoris = L.geoJSON({ type: 'FeatureCollection', features: historisFeatures }, {
        pointToLayer: (f, latlng) => {
          const icon = L.divIcon({
            html: '<div style="background:#e11d48;width:11px;height:11px;border-radius:50%;border:2px solid white;box-shadow:0 1px 4px rgba(0,0,0,0.45);"></div>',
            className: '', iconSize: [11, 11], iconAnchor: [5.5, 5.5]
          });
          const m = L.marker(latlng, { icon, zIndexOffset: 400 });
          markerById[f.properties.id] = m;
          return m;
        },
        onEachFeature: (f, l) => l.bindPopup(buatPopupPublikBanjir(f.properties))
      });
      if (document.getElementById('chkShowHistoris')?.checked !== false) {
        layerBanjirHistoris.addTo(laporMap);
      }

      layerLaporanWarga = L.geoJSON({ type: 'FeatureCollection', features: laporanFeatures }, {
        pointToLayer: (f, latlng) => {
          const p = f.properties;
          const isPending = p.status_verifikasi === 'Menunggu Verifikasi';
          const html = isPending
            ? '<div class="marker-pending-banjir" style="background:#f59e0b;color:#fff;width:22px;height:22px;border-radius:50%;border:2.5px solid #78350f;font-weight:900;font-size:12px;display:flex;align-items:center;justify-content:center;box-shadow:0 2px 10px rgba(0,0,0,0.5);">!</div>'
            : '<div style="background:#dc2626;color:#fff;width:20px;height:20px;border-radius:50%;border:2.5px solid #ffffff;font-weight:900;font-size:11px;display:flex;align-items:center;justify-content:center;box-shadow:0 0 0 3px rgba(220,38,38,0.48);">!</div>';
          const sz = isPending ? 22 : 20;
          const icon = L.divIcon({ html, className: '', iconSize: [sz, sz], iconAnchor: [sz / 2, sz / 2] });
          const m = L.marker(latlng, { icon, zIndexOffset: isPending ? 750 : 700 });
          markerById[p.id] = m;
          return m;
        },
        onEachFeature: (f, l) => {
          const p = f.properties;
          const isPending = p.status_verifikasi === 'Menunggu Verifikasi';
          l.bindTooltip(`<b>${escHtml(p.nama_lokasi)}</b><br>${isPending ? '⚠ Menunggu Verifikasi Admin' : '🔴 Terverifikasi Siaga'} (${p.tinggi_air_cm ?? 40} cm)`, { sticky: true });
          l.bindPopup(buatPopupPublikBanjir(p));
        }
      }).addTo(laporMap);

      // Daftar Laporan Pending (Read-Only untuk Warga — Verifikasi hanya di Portal Admin)
      const pendingList = laporanFeatures.filter(f => f.properties.status_verifikasi === 'Menunggu Verifikasi');
      const boxPending = document.getElementById('daftarLaporanPending');
      if (boxPending) {
        boxPending.innerHTML = pendingList.length
          ? pendingList.map(f => {
              const p = f.properties;
              const [lng, lat] = f.geometry.coordinates;
              return `
                <div class="rounded-xl border border-amber-200 bg-amber-50/75 p-3 space-y-1.5">
                  <div class="flex items-start justify-between gap-2">
                    <div class="min-w-0">
                      <b class="text-xs text-amber-950 block truncate">${escHtml(p.nama_lokasi)}</b>
                      <div class="text-[10px] text-slate-600">Kec. <b>${escHtml(p.kecamatan || '-')}</b> • Air <b>${p.tinggi_air_cm || 40} cm</b></div>
                      <div class="text-[10px] font-mono text-slate-500">Tiket: <b>${escHtml(p.kode_tiket || '-')}</b></div>
                    </div>
                    <span class="px-1.5 py-0.5 rounded bg-amber-500 text-white text-[9px] font-extrabold shrink-0">Menunggu Admin</span>
                  </div>
                  <button type="button" onclick="fokusKeMarker(${p.id}, ${lat}, ${lng})" class="w-full py-1.5 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-[#0b2545] text-[10.5px] font-bold transition">Lihat Titik di Peta</button>
                </div>`;
            }).join('')
          : '<div class="rounded-xl border border-dashed border-slate-300 p-4 text-center text-xs text-slate-400">Belum ada laporan banjir yang menunggu verifikasi Admin.</div>';
      }

      if (fokusLaporanId && markerById[fokusLaporanId]) {
        const m = markerById[fokusLaporanId];
        laporMap.setView(m.getLatLng(), 15);
        m.openPopup();
      }
    } catch (e) { console.warn('Gagal memuat daftar laporan:', e); }
  }

  function fokusKeMarker(id, lat, lng) {
    syncLaporMap();
    laporMap.setView([lat, lng], 15);
    if (markerById[id]) markerById[id].openPopup();
  }

  async function submitLaporanWarga(e) {
    e.preventDefault();
    let lat = parseFloat(document.getElementById('lwLat').value);
    let lng = parseFloat(document.getElementById('lwLng').value);
    let kec = document.getElementById('lwKecamatanSelect').value;
    const namaLokasi = document.getElementById('lwNamaLokasi').value.trim();

    if (!namaLokasi) {
      tampilToast('Nama lokasi / alamat genangan wajib diisi.', 'error');
      return;
    }

    if (isNaN(lat) || isNaN(lng)) {
      if (!kec) {
        const alamatNorm = normKey(namaLokasi);
        for (const f of kecamatanFeatures) {
          const nm = f.properties?.nama_kecamatan || '';
          if (nm && alamatNorm.includes(normKey(nm))) {
            kec = nm;
            break;
          }
        }
      }
      if (kec && centroidByKecNorm[normKey(kec)]) {
        const c = centroidByKecNorm[normKey(kec)];
        lat = c.lat;
        lng = c.lng;
        tetapkanLokasiLaporan(lat, lng, 'Centroid Kecamatan', kec);
      } else {
        tampilToast('Silakan klik titik lokasi di peta ATAU pilih Kecamatan pada form terlebih dahulu.', 'error');
        return;
      }
    }

    if (!kec) kec = cariKecamatanDariKoordinat(lng, lat) || 'Bandar Lampung';

    const btn = document.getElementById('btnSubmitLapor');
    btn.disabled = true;
    btn.textContent = 'Mengirim Laporan...';

    try {
      const payload = {
        lat,
        lng,
        kecamatan: kec,
        nama_lokasi: namaLokasi,
        nama_pelapor: document.getElementById('lwPelapor').value.trim() || 'Warga Setempat',
        tinggi_air_cm: parseInt(document.getElementById('lwTinggiAir').value || '50', 10),
        periode: document.getElementById('lwPeriode').value.trim() || '2026-10',
        keterangan: document.getElementById('lwKet').value.trim() || 'Laporan genangan banjir dari masyarakat.'
      };
      const r = await apiFetch('/api/laporan-banjir', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(payload)
      });
      const d = await r.json();
      if (!r.ok) {
        tampilToast(d.message || 'Laporan gagal dikirim.', 'error');
        return;
      }

      if (pinLokasiBaru) { laporMap.removeLayer(pinLokasiBaru); pinLokasiBaru = null; }
      setModePilihPeta(false);

      lastKodeTiket = d.kode_tiket || '';
      document.getElementById('kodeCari').value = lastKodeTiket;
      document.getElementById('modalNilaiTiket').textContent = lastKodeTiket;
      const modal = document.getElementById('modalKodeTiket');
      modal.classList.remove('hidden');
      modal.classList.add('flex');

      document.getElementById('lwNamaLokasi').value = '';
      document.getElementById('lwKet').value = '';
      document.getElementById('lwLat').value = '';
      document.getElementById('lwLng').value = '';
      document.getElementById('lwKecamatanSelect').value = '';
      document.getElementById('lwKecLabel').textContent = 'Belum dipilih — klik peta atau pilih kecamatan';
      document.getElementById('lwKoordLabel').textContent = '-';
      document.getElementById('badgeSumberLokasi')?.classList.add('hidden');

      tampilToast(d.message || 'Laporan terkirim & masuk ke antrean verifikasi Admin BPBD.', 'success');
      await muatSemuaLaporan(d.id);
      muatTopbarAlert();
    } catch (err) {
      tampilToast('Terjadi kesalahan jaringan saat mengirim laporan.', 'error');
    } finally {
      btn.disabled = false;
      btn.textContent = 'Kirim Laporan Banjir';
    }
  }

  function tutupModalTiket() {
    const m = document.getElementById('modalKodeTiket');
    m.classList.add('hidden');
    m.classList.remove('flex');
  }
  function salinKodeTiketModal() {
    if (lastKodeTiket) navigator.clipboard?.writeText(lastKodeTiket);
    tampilToast(`Kode tiket ${lastKodeTiket} disalin.`, 'success');
  }
  function bukaLacakDariModal() {
    tutupModalTiket();
    setLaporTab('lacak');
    lacakTiket();
  }

  async function lacakTiket() {
    const kode = document.getElementById('kodeCari').value.trim().toUpperCase();
    const box = document.getElementById('hasilLacak');
    if (!kode) { tampilToast('Masukkan kode tiket terlebih dahulu.', 'error'); return; }
    try {
      const r = await fetch(`/api/laporan-banjir/lacak/${encodeURIComponent(kode)}`);
      const d = await r.json();
      box.classList.remove('hidden');
      if (!r.ok) {
        box.className = 'rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 font-semibold';
        box.textContent = d.message || 'Kode tiket tidak ditemukan.';
        return;
      }
      const step = d.status_verifikasi === 'Surut' ? 3 : (d.status_verifikasi === 'Terverifikasi' ? 2 : 1);
      const statusPill = d.status_verifikasi === 'Terverifikasi'
        ? 'bg-red-600 text-white'
        : (d.status_verifikasi === 'Surut' ? 'bg-emerald-600 text-white' : 'bg-amber-500 text-white');
      box.className = 'rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs space-y-2';
      box.innerHTML = `
        <div class="flex items-center justify-between gap-2">
          <b class="text-sm font-mono text-[#0b2545]">${escHtml(d.kode_tiket)}</b>
          <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold ${statusPill}">${escHtml(d.status_verifikasi)}</span>
        </div>
        ${d.nama_lokasi ? `<div class="font-bold text-slate-800">${escHtml(d.nama_lokasi)}</div>` : ''}
        <div class="space-y-1 py-1">
          ${['Menunggu Verifikasi Admin BPBD', 'Terverifikasi BPBD (Area Merah)', 'Genangan Surut'].map((lbl, idx) => `
            <div class="flex items-center gap-2 ${idx + 1 <= step ? 'text-emerald-700' : 'text-slate-400'}">
              <span class="w-5 h-5 rounded-full ${idx + 1 <= step ? 'bg-emerald-600 text-white' : 'bg-slate-200 text-slate-500'} inline-flex items-center justify-center text-[10px] font-bold">${idx + 1 <= step ? '✓' : idx + 1}</span>
              <span class="font-semibold text-[11px]">${lbl}</span>
            </div>
          `).join('')}
        </div>
        <div class="border-t border-slate-200 pt-2 text-[11px] text-slate-700 space-y-0.5">
          <div>Kecamatan: <b>${escHtml(d.kecamatan)}</b> • Tinggi Air: <b>${d.tinggi_air_cm} cm</b></div>
          ${d.keterangan ? `<div class="text-slate-500">${escHtml(d.keterangan)}</div>` : ''}
        </div>
        ${d.catatan_tindak_lanjut ? `<div class="rounded-lg bg-white border border-slate-200 p-2 text-[11px]"><b>Catatan Tindak Lanjut BPBD:</b> ${escHtml(d.catatan_tindak_lanjut)}</div>` : ''}
        ${(d.lat && d.lng) ? `<button type="button" onclick="fokusKeMarker(${d.id || 0}, ${d.lat}, ${d.lng})" class="w-full py-1.5 rounded-lg bg-[#0b2545] hover:bg-[#081a33] text-amber-300 text-[11px] font-bold transition">Fokus Lokasi Tiket di Peta</button>` : ''}
      `;
    } catch (e) {
      tampilToast('Gagal melacak tiket.', 'error');
    }
  }

  (async () => {
    await muatKecamatanLapor();
    await Promise.all([muatZonaLapor(), muatSemuaLaporan()]);
    setLaporTab('lapor');
  })();
</script>
@endpush
