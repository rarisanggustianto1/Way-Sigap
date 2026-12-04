@extends('layouts.admin')
@section('title', 'Dashboard & Monitoring')
@section('page_title', 'Dashboard Operasi & Monitoring Kota')
@section('topbar_actions')
<button type="button" onclick="window.print()" class="no-print px-3 py-1.5 rounded-lg bg-[#0b2545] hover:bg-[#081a33] text-amber-300 text-xs font-bold shadow-xs transition">
  Cetak SitRep (PDF)
</button>
@endsection
@section('content')
<div class="max-w-[1440px] mx-auto space-y-5">
  <!-- KPI Eksekutif -->
  <div id="execKpi" class="grid grid-cols-2 lg:grid-cols-4 gap-4">
    @foreach(['Kecamatan Terdampak','Laporan Pending Verifikasi','Okupansi Posko TES','Posko Butuh Logistik'] as $l)
    <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs">
      <div class="text-2xl font-black text-[#0b2545]">-</div>
      <div class="mt-1 text-xs font-bold text-slate-500">{{ $l }}</div>
    </div>
    @endforeach
  </div>

  <!-- Akses Cepat Menu Manajemen -->
  <div class="no-print grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <a href="{{ route('admin.laporan') }}" class="rounded-xl border border-amber-300 bg-amber-50 hover:bg-amber-100/80 p-3.5 flex items-center justify-between transition">
      <div>
        <div class="text-xs font-extrabold text-amber-950">Verifikasi Laporan Masuk</div>
        <div class="text-[10.5px] text-amber-800 mt-0.5">Validasi laporan warga &rarr; Merah Siaga</div>
      </div>
      <span class="text-amber-700 font-black">&rarr;</span>
    </a>
    <a href="{{ route('admin.posko') }}" class="rounded-xl border border-blue-200 bg-blue-50 hover:bg-blue-100/70 p-3.5 flex items-center justify-between transition">
      <div>
        <div class="text-xs font-extrabold text-blue-950">CRUD Posko &amp; Logistik</div>
        <div class="text-[10.5px] text-blue-800 mt-0.5">Kapasitas, stok 4 logistik, status posko</div>
      </div>
      <span class="text-blue-700 font-black">&rarr;</span>
    </a>
    <a href="{{ route('admin.spasial') }}" class="rounded-xl border border-emerald-200 bg-emerald-50 hover:bg-emerald-100/70 p-3.5 flex items-center justify-between transition">
      <div>
        <div class="text-xs font-extrabold text-emerald-950">Spasial &amp; Curah Hujan</div>
        <div class="text-[10.5px] text-emerald-800 mt-0.5">CRUD titik banjir &amp; periode CHIRPS</div>
      </div>
      <span class="text-emerald-700 font-black">&rarr;</span>
    </a>
    <a href="{{ route('admin.analitik') }}" class="rounded-xl border border-slate-200 bg-white hover:bg-slate-50 p-3.5 flex items-center justify-between transition">
      <div>
        <div class="text-xs font-extrabold text-[#0b2545]">Analitik &amp; Tren CHIRPS</div>
        <div class="text-[10.5px] text-slate-600 mt-0.5">Grafik tren &amp; ranking siaga wilayah</div>
      </div>
      <span class="text-slate-700 font-black">&rarr;</span>
    </a>
  </div>

  <!-- Monitoring Banjir di Jalur Evakuasi + Rekap Kecamatan & Posko -->
  <div class="grid xl:grid-cols-[1.15fr_.85fr] gap-5">
    <!-- Monitoring Jalur Evakuasi -->
    <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
      <div class="px-4 py-3.5 border-b border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-2">
        <div>
          <h2 class="font-extrabold text-sm text-[#0b2545]">Monitoring Banjir pada Jalur Evakuasi</h2>
          <p class="text-[11px] text-slate-500">Deteksi titik genangan di sekitar 39 jalur evakuasi menuju Posko TES.</p>
        </div>
        <div class="no-print flex items-center gap-2">
          <select id="radiusJalur" onchange="muatMonitoringJalur()" class="px-2.5 py-1.5 bg-white border border-slate-300 rounded-lg text-xs font-bold text-slate-700">
            <option value="150">Radius 150m</option>
            <option value="300" selected>Radius 300m</option>
            <option value="500">Radius 500m</option>
          </select>
          <label class="flex items-center gap-1.5 text-[11px] font-bold text-slate-600 cursor-pointer">
            <input type="checkbox" id="hanyaUtamaJalur" onchange="muatMonitoringJalur()" class="accent-rose-600">
            <span>Utama Saja</span>
          </label>
        </div>
      </div>
      <div class="p-4 space-y-3">
        <div id="summaryJalur" class="grid grid-cols-3 gap-2.5 text-center"></div>
        <div id="listJalur" class="max-h-[420px] overflow-y-auto scroll-slim space-y-2 pr-1">
          <div class="text-xs text-slate-400 py-6 text-center">Memuat monitoring jalur evakuasi...</div>
        </div>
      </div>
    </section>

    <!-- Kolom Kanan: Rekap Kecamatan & Logistik Mendesak -->
    <div class="space-y-5">
      <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
          <h2 class="font-extrabold text-sm text-[#0b2545]">Distribusi Peringatan 20 Kecamatan</h2>
          <span class="text-[10px] font-bold text-slate-500">Real-Time</span>
        </div>
        <div class="p-4">
          <div id="distPeringatan" class="grid grid-cols-4 gap-2 text-center"></div>
          <div id="rekapKecamatan" class="mt-3 max-h-[210px] overflow-y-auto scroll-slim divide-y divide-slate-100 text-xs"></div>
        </div>
      </section>

      <section class="rounded-2xl bg-white border border-slate-200 shadow-2xs overflow-hidden">
        <div class="px-4 py-3 border-b border-slate-200 bg-slate-50 flex items-center justify-between">
          <h2 class="font-extrabold text-sm text-[#0b2545]">Posko Membutuhkan Dukungan Logistik</h2>
          <a href="{{ route('admin.posko') }}" class="no-print text-[11px] font-bold text-blue-700 hover:underline">Kelola &rarr;</a>
        </div>
        <div id="rekapPoskoBantuan" class="p-4 text-xs"></div>
      </section>
    </div>
  </div>
</div>
@endsection
@push('scripts')
<script>
  async function muatDashboardAdmin() {
    try {
      const [exec, lap] = await Promise.all([
        fetchJsonSafe('/api/executive-summary'),
        apiFetch('/api/admin/laporan-banjir').then(r => r.json())
      ]);

      const pending = lap.pending_count || 0;
      const pct = exec.persentase_okupansi || 0;
      const butuh = (exec.posko_bantuan_logistik || []).length;

      document.getElementById('execKpi').innerHTML = [
        [exec.kecamatan_terdampak ?? 0, 'Kecamatan Terdampak Aktif', `${exec.total_laporan_terverifikasi || 0} laporan terverifikasi`, 'text-rose-700'],
        [pending, 'Laporan Pending Verifikasi', `${lap.verified_count || 0} merah aktif • ${lap.surut_count || 0} surut`, pending > 0 ? 'text-amber-600' : 'text-emerald-700'],
        [`${pct}%`, 'Okupansi Posko TES Kota', `${exec.total_pengungsi_terisi || 0} / ${exec.total_kapasitas_posko || 0} jiwa`, 'text-[#0b2545]'],
        [butuh, 'Posko Butuh Logistik', 'Stok menipis / habis / mendesak', butuh > 0 ? 'text-rose-700' : 'text-emerald-700'],
      ].map(([v, l, s, c]) => `
        <div class="rounded-2xl bg-white border border-slate-200 p-4 shadow-2xs">
          <div class="text-2xl font-black ${c}">${v}</div>
          <div class="mt-1 text-xs font-extrabold text-slate-800">${l}</div>
          <div class="mt-0.5 text-[10.5px] text-slate-400">${s}</div>
        </div>
      `).join('');

      const dist = exec.distribusi_peringatan || { NORMAL: 20, WASPADA: 0, SIAGA: 0, AWAS: 0 };
      const styles = {
        NORMAL: 'bg-emerald-50 border-emerald-200 text-emerald-800',
        WASPADA: 'bg-yellow-50 border-yellow-200 text-yellow-800',
        SIAGA: 'bg-amber-50 border-amber-300 text-amber-800',
        AWAS: 'bg-red-50 border-red-300 text-red-700',
      };
      document.getElementById('distPeringatan').innerHTML = ['AWAS', 'SIAGA', 'WASPADA', 'NORMAL'].map(k => `
        <div class="rounded-xl border p-2 ${styles[k]}">
          <div class="text-lg font-black">${dist[k] ?? 0}</div>
          <div class="text-[9.5px] font-extrabold">${k}</div>
        </div>
      `).join('');

      document.getElementById('rekapKecamatan').innerHTML = (exec.ringkasan_kecamatan || []).map(r => {
        const badge = r.level === 'AWAS' ? 'bg-red-600 text-white' : (r.level === 'SIAGA' ? 'bg-amber-500 text-white' : (r.level === 'WASPADA' ? 'bg-yellow-100 text-yellow-800' : 'bg-emerald-100 text-emerald-800'));
        return `
          <div class="flex items-center justify-between py-2 gap-2">
            <span class="font-semibold text-slate-700 truncate">${escHtml(r.nama_kecamatan)}</span>
            <div class="flex items-center gap-2 shrink-0">
              <span class="text-[11px] text-slate-500">${r.banjir_aktif} banjir</span>
              <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold ${badge}">${escHtml(r.level)}</span>
            </div>
          </div>`;
      }).join('') || '<div class="text-slate-400 py-3">Belum ada ringkasan.</div>';

      const poskos = exec.posko_bantuan_logistik || [];
      document.getElementById('rekapPoskoBantuan').innerHTML = poskos.length
        ? `<div class="space-y-2">${poskos.map(p => `
            <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-3">
              <b class="text-slate-800">${escHtml(p.nama_tes)}</b>
              <div class="text-[11px] text-rose-700 mt-0.5">${escHtml(p.kebutuhan_mendesak || 'Terdapat stok logistik menipis / habis')}</div>
            </div>`).join('')}</div>`
        : '<div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3 text-emerald-800 font-semibold">Semua Posko TES memiliki stok logistik memadai.</div>';
    } catch (e) {
      tampilToast('Gagal memuat ringkasan dashboard.', 'error');
    }
  }

  async function muatMonitoringJalur() {
    const radius = document.getElementById('radiusJalur')?.value || '300';
    const utama = document.getElementById('hanyaUtamaJalur')?.checked ? '1' : '0';
    try {
      const r = await apiFetch(`/api/admin/monitoring-banjir-jalur?radius_m=${radius}&hanya_utama=${utama}`);
      const data = await r.json();
      const s = data.ringkasan || {};
      document.getElementById('summaryJalur').innerHTML = `
        <div class="rounded-xl bg-rose-50 border border-rose-200 p-2.5">
          <div class="text-lg font-black text-rose-700">${s.jalur_terdampak ?? 0}</div>
          <div class="text-[10px] font-bold text-rose-800">Jalur Terdampak</div>
        </div>
        <div class="rounded-xl bg-amber-50 border border-amber-200 p-2.5">
          <div class="text-lg font-black text-amber-700">${s.total_kejadian_banjir_di_jalur ?? 0}</div>
          <div class="text-[10px] font-bold text-amber-800">Titik Banjir di Jalur</div>
        </div>
        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-2.5">
          <div class="text-lg font-black text-emerald-700">${s.jalur_aman ?? 0}</div>
          <div class="text-[10px] font-bold text-emerald-800">Jalur Aman</div>
        </div>
      `;

      const items = data.jalur || [];
      document.getElementById('listJalur').innerHTML = items.length ? items.map(j => {
        const berat = j.jumlah_titik_banjir >= 3;
        const waspada = j.jumlah_titik_banjir > 0 && j.jumlah_titik_banjir < 3;
        const cls = berat ? 'bg-rose-50/70 border-rose-200' : (waspada ? 'bg-amber-50/60 border-amber-200' : 'bg-slate-50 border-slate-200');
        const pill = berat ? 'bg-rose-600 text-white' : (waspada ? 'bg-amber-500 text-white' : 'bg-emerald-600 text-white');
        const detail = (j.titik_banjir || []).slice(0, 3).map(b =>
          `<div class="text-[10.5px] text-slate-600">• ${escHtml(b.nama_lokasi)} (${b.tahun_kejadian}, ${b.tinggi_air_cm} cm, ~${b.jarak_meter}m)</div>`
        ).join('');
        return `
          <div class="rounded-xl border p-3 ${cls}">
            <div class="flex items-center justify-between gap-2">
              <b class="text-xs text-[#0b2545]">${escHtml(j.nama_asal)} &rarr; ${escHtml(j.tujuan_tes)}</b>
              <span class="px-2 py-0.5 rounded-full text-[9.5px] font-extrabold shrink-0 ${pill}">${j.jumlah_titik_banjir} Banjir</span>
            </div>
            <div class="text-[10.5px] text-slate-500 mt-0.5">${j.peringkat_alternatif === 1 ? 'Rute Utama' : 'Alt #' + j.peringkat_alternatif} • ${j.jarak_km} km • <b>${escHtml(j.status_jalur)}</b></div>
            ${detail ? `<div class="mt-1.5 pt-1.5 border-t border-slate-200/70 space-y-0.5">${detail}</div>` : ''}
          </div>`;
      }).join('') : '<div class="text-xs text-slate-400 text-center py-6">Tidak ada data jalur evakuasi.</div>';
    } catch (e) {
      document.getElementById('listJalur').innerHTML = '<div class="text-xs text-rose-600">Gagal memuat monitoring jalur.</div>';
    }
  }

  muatDashboardAdmin();
  muatMonitoringJalur();
</script>
@endpush
