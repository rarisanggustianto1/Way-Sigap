@extends('layouts.app')
@section('title','Posko & Logistik')
@section('content')
<section class="bg-gradient-to-r from-[#07162b] via-[#0b2545] to-[#0f3460] text-white border-b-2 border-amber-400/40">
  <div class="max-w-[1500px] mx-auto px-5 py-8 flex flex-wrap items-center justify-between gap-4">
    <div>
      <span class="text-[10.5px] font-extrabold uppercase tracking-widest text-amber-300">Smart Living • Kota Bandar Lampung</span>
      <h1 class="mt-1 text-2xl md:text-3xl font-black">Posko TES &amp; Ketersediaan Logistik</h1>
      <p class="mt-1 text-xs text-slate-300">Pantau kapasitas pengungsi, status stok logistik darurat, dan fasilitas inklusif setiap Tempat Evakuasi Sementara.</p>
    </div>
    <button type="button" onclick="muatPosko()" class="rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 px-4 py-2 text-xs font-bold text-white transition">↻ Muat Ulang Data</button>
  </div>
</section>

<div class="max-w-[1500px] mx-auto px-5 py-8">
  <div id="kpiPosko" class="grid grid-cols-2 lg:grid-cols-4 gap-3.5"></div>
  <div id="gridPosko" class="mt-6 grid md:grid-cols-2 xl:grid-cols-3 gap-4"></div>
</div>
@endsection
@push('scripts')
<script>
  function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }
  async function muatPosko() {
    try {
      const d = await fetchJsonSafe('/api/layers/tes');
      const rows = d.features || [];
      const summary = rows.reduce((a, f) => {
        const p = f.properties;
        a.kapasitas += +p.kapasitas_maks;
        a.terisi += +p.terisi_saat_ini;
        a.sisa += +p.sisa_kapasitas;
        const log = p.status_logistik || {};
        if (p.kebutuhan_mendesak || Object.values(log).some(v => v === 'Habis' || v === 'Menipis')) a.butuh++;
        return a;
      }, { kapasitas: 0, terisi: 0, sisa: 0, butuh: 0 });

      document.getElementById('kpiPosko').innerHTML = [
        [summary.kapasitas + ' Jiwa', 'Total Kapasitas Posko', 'text-[#0b2545]'],
        [summary.terisi + ' Jiwa', 'Terisi Saat Ini', 'text-blue-700'],
        [summary.sisa + ' Jiwa', 'Sisa Kapasitas Tersedia', 'text-emerald-700'],
        [summary.butuh + ' Posko', 'Butuh Dukungan Logistik', 'text-rose-700'],
      ].map(([v, l, c]) => `
        <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
          <div class="text-2xl font-black ${c}">${v}</div>
          <div class="mt-1 text-xs font-bold text-slate-600">${l}</div>
        </div>
      `).join('');

      document.getElementById('gridPosko').innerHTML = rows.map(f => {
        const p = f.properties, log = p.status_logistik || {}, pct = Math.min(100, Math.round(p.persen_terisi || 0));
        const penuh = p.status_operasional !== 'Aktif' || p.sisa_kapasitas <= 0;
        const item = (nama, key) => {
          const v = log[key] || 'Tersedia';
          const c = v === 'Habis' ? 'bg-red-50 text-red-700 border-red-200' : (v === 'Menipis' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-emerald-50 text-emerald-800 border-emerald-200');
          return `<div class="rounded-xl border ${c} px-2.5 py-2 text-[10.5px] font-bold"><span class="text-[9.5px] opacity-80 block">${nama}</span>${escHtml(v)}</div>`;
        };
        return `
          <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs flex flex-col justify-between ${p.kebutuhan_mendesak ? 'ring-1 ring-rose-300' : ''}">
            <div>
              <div class="flex items-start justify-between gap-2">
                <h2 class="font-extrabold text-[#0b2545] text-base">${escHtml(p.nama_tes)}</h2>
                <span class="rounded-full px-2.5 py-1 text-[10px] font-extrabold shrink-0 ${penuh ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'}">${escHtml(p.status_operasional)}</span>
              </div>
              <div class="mt-2.5 flex items-center justify-between text-xs text-slate-600">
                <span>Terisi <b>${p.terisi_saat_ini}/${p.kapasitas_maks}</b> pengungsi (${pct}%)</span>
                <b class="${penuh ? 'text-rose-600' : 'text-emerald-700'}">Sisa ${p.sisa_kapasitas}</b>
              </div>
              <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full ${pct >= 95 ? 'bg-rose-600' : (pct >= 75 ? 'bg-amber-500' : 'bg-emerald-500')}" style="width:${pct}%"></div></div>
              <div class="mt-3 text-[11px] text-slate-500">Fasilitas: ${escHtml(p.fasilitas || '-')}</div>
              <div class="mt-2.5 flex flex-wrap gap-1.5">
                ${p.ramah_disabilitas ? '<span class="rounded-lg bg-blue-50 border border-blue-200 px-2 py-1 text-[10px] font-bold text-blue-800">Ramah Disabilitas</span>' : ''}
                ${p.ada_tenaga_medis ? '<span class="rounded-lg bg-cyan-50 border border-cyan-200 px-2 py-1 text-[10px] font-bold text-cyan-800">Tenaga Medis</span>' : ''}
              </div>
              <div class="mt-3 grid grid-cols-2 gap-2">
                ${item('Makanan Siap Saji', 'makanan')}
                ${item('Air Bersih', 'air_bersih')}
                ${item('Selimut / Matras', 'selimut')}
                ${item('Obat-obatan / P3K', 'obat_p3k')}
              </div>
              ${p.kebutuhan_mendesak ? `<div class="mt-3 rounded-xl bg-rose-50 border border-rose-200 p-2.5 text-[11px] font-bold text-rose-700">Kebutuhan mendesak: ${escHtml(p.kebutuhan_mendesak)}</div>` : ''}
            </div>
            <a href="/peta?posko_id=${p.id}" class="mt-4 block rounded-xl bg-[#0b2545] hover:bg-[#081a33] py-2.5 text-center text-xs font-extrabold text-amber-300 transition">Lihat Lokasi &amp; Rute di Peta</a>
          </article>
        `;
      }).join('');
    } catch (e) {
      tampilToast('Gagal memuat data Posko TES.', 'error');
    }
  }
  muatPosko();
</script>
@endpush
