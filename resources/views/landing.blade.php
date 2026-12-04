@extends('layouts.app')
@section('title','Beranda')
@section('content')
<!-- HERO SECTION: Smart-Way Kota Bandar Lampung -->
<section class="relative overflow-hidden bg-gradient-to-br from-[#07162b] via-[#0b2545] to-[#0f3460] text-white">
  <div class="absolute inset-0 opacity-20 pointer-events-none" style="background-image:radial-gradient(circle at 18% 25%, #f59e0b 0, transparent 32%), radial-gradient(circle at 85% 75%, #10b981 0, transparent 34%);"></div>

  <div class="relative max-w-[1500px] mx-auto px-5 py-14 md:py-16 grid lg:grid-cols-[1.22fr_.78fr] gap-10 items-center">
    <div>
      <div class="flex flex-wrap items-center gap-2.5">
        <div class="inline-flex items-center gap-2 rounded-full border border-amber-400/35 bg-amber-400/10 px-3 py-1 text-[10.5px] font-bold tracking-wide text-amber-200 uppercase">
          <img src="{{ asset('images/logo-bandar-lampung.png') }}" alt="Logo Bandar Lampung" class="w-4 h-4 object-contain">
          <span>Pemerintah Kota Bandar Lampung • Ragom Gawi</span>
        </div>
        <div id="liveAlertBadge" class="inline-flex items-center gap-1.5 rounded-full border border-emerald-400/35 bg-emerald-500/10 px-3 py-1 text-[10.5px] font-bold text-emerald-300">
          <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
          <span>Memuat status kota...</span>
        </div>
      </div>

      <h1 class="mt-5 max-w-3xl text-3xl sm:text-4xl md:text-5xl font-black tracking-tight leading-[1.14]">
        Smart-<span class="text-amber-400">Way</span>: WebGIS Ketahanan Banjir &amp; Evakuasi Bandar Lampung
      </h1>
      <p class="mt-4 max-w-2xl text-sm md:text-base leading-7 text-slate-300">
        Portal resmi pemantauan wilayah rawan banjir pada <b>20 Kecamatan</b>, pelaporan genangan oleh masyarakat terverifikasi Admin BPBD, informasi kapasitas &amp; logistik Posko TES, serta rekomendasi rute evakuasi teraman berbasis DSS.
      </p>

      <div class="mt-7 flex flex-wrap items-center gap-3">
        <a href="{{ route('peta') }}" class="inline-flex items-center gap-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 px-5 py-3 text-sm font-extrabold text-slate-950 shadow-lg shadow-emerald-500/20 transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
          <span>Buka Peta &amp; Rute Evakuasi</span>
        </a>
        <a href="{{ route('lapor') }}" class="inline-flex items-center gap-2 rounded-xl bg-amber-400/15 hover:bg-amber-400/25 border border-amber-400/45 px-5 py-3 text-sm font-extrabold text-amber-200 transition">
          <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
          <span>Lapor &amp; Lacak Banjir</span>
        </a>
        <a href="{{ route('posko') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 px-4 py-3 text-sm font-bold text-white transition">
          <span>Cek Posko TES</span>
        </a>
      </div>
    </div>

    <!-- Kartu Status Real-Time Kota Bandar Lampung -->
    <div class="rounded-2xl border border-white/15 bg-[#081a33]/85 backdrop-blur-md p-5 shadow-2xl space-y-4">
      <div class="flex items-center justify-between gap-3 border-b border-white/10 pb-3.5">
        <div class="flex items-center gap-3">
          <img src="{{ asset('images/logo-bandar-lampung.png') }}" alt="Lambang Kota Bandar Lampung" class="w-11 h-11 object-contain shrink-0">
          <div>
            <div class="text-[10px] font-bold uppercase tracking-widest text-amber-300">Pemantauan Real-Time</div>
            <div class="text-sm font-extrabold text-white">Siaga Banjir Bandar Lampung</div>
          </div>
        </div>
        <span id="heroCardStatusPill" class="px-2.5 py-1 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 text-[10px] font-extrabold">NORMAL</span>
      </div>

      <div id="heroAlertPanel" class="rounded-xl border border-emerald-400/25 bg-emerald-500/10 p-3.5 text-xs">
        <div id="heroAlertTitle" class="font-extrabold text-emerald-300 uppercase tracking-wide text-[10px]">Kondisi Kota Terkini</div>
        <div id="heroAlertText" class="mt-1 text-slate-200 leading-relaxed">Memeriksa peringatan dini curah hujan CHIRPS v3.0 &amp; laporan genangan aktif di 20 kecamatan...</div>
      </div>

      <div class="grid grid-cols-3 gap-2.5 text-center">
        <div class="rounded-xl bg-white/5 border border-white/10 p-2.5">
          <div class="text-base font-black text-amber-300">20</div>
          <div class="text-[10px] text-slate-300">Kecamatan</div>
        </div>
        <div class="rounded-xl bg-white/5 border border-white/10 p-2.5">
          <div id="heroPoskoCount" class="text-base font-black text-emerald-300">5</div>
          <div class="text-[10px] text-slate-300">Posko TES</div>
        </div>
        <div class="rounded-xl bg-white/5 border border-white/10 p-2.5">
          <div class="text-base font-black text-sky-300">39</div>
          <div class="text-[10px] text-slate-300">Rute DSS</div>
        </div>
      </div>

      <div class="flex items-center gap-2 pt-1">
        <button type="button" onclick="salinInfoDarurat()" class="flex-1 py-2.5 px-3 rounded-xl bg-white hover:bg-amber-50 text-[#081a33] text-xs font-extrabold transition">
          Salin Info Darurat WhatsApp
        </button>
        <a href="{{ route('lapor') }}" class="py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-500 text-white text-xs font-extrabold transition">
          Lapor Cepat
        </a>
      </div>
    </div>
  </div>
</section>

<!-- LAYANAN UTAMA WARGA -->
<section class="max-w-[1500px] mx-auto px-5 pt-12">
  <div class="flex flex-wrap items-end justify-between gap-4">
    <div>
      <span class="text-[11px] font-extrabold uppercase tracking-widest text-amber-600">Layanan Publik Smart-Way</span>
      <h2 class="mt-1 text-2xl font-black text-[#0b2545]">Akses Cepat Informasi &amp; Evakuasi Banjir</h2>
    </div>
    <p class="text-xs text-slate-500 max-w-md">Seluruh layanan peta, pelaporan genangan, dan pengecekan kapasitas posko dapat diakses langsung oleh masyarakat tanpa perlu login.</p>
  </div>

  <div class="mt-6 grid md:grid-cols-3 gap-5">
    <a href="{{ route('peta') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs hover:shadow-lg hover:border-emerald-400 transition flex flex-col justify-between">
      <div>
        <div class="w-11 h-11 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
        </div>
        <h3 class="mt-4 text-base font-extrabold text-[#0b2545]">Peta Spasial &amp; DSS Evakuasi</h3>
        <p class="mt-2 text-xs leading-6 text-slate-500">Eksplorasi 10 layer spasial lengkap (CHIRPS v3.0, zona kerawanan, sungai, jalan, banjir historis) serta simulasi Top 3 rute evakuasi teraman.</p>
      </div>
      <div class="mt-4 pt-3 border-t border-slate-100 text-xs font-extrabold text-emerald-700 group-hover:translate-x-1 transition">Buka Peta Interaktif &rarr;</div>
    </a>

    <a href="{{ route('lapor') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs hover:shadow-lg hover:border-rose-400 transition flex flex-col justify-between">
      <div>
        <div class="w-11 h-11 rounded-xl bg-rose-100 text-rose-700 flex items-center justify-center group-hover:bg-rose-600 group-hover:text-white transition">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <h3 class="mt-4 text-base font-extrabold text-[#0b2545]">Lapor &amp; Lacak Genangan</h3>
        <p class="mt-2 text-xs leading-6 text-slate-500">Laporkan banjir dengan klik langsung di peta atau ketik alamat manual. Dapatkan kode tiket untuk memantau status verifikasi dari Admin BPBD.</p>
      </div>
      <div class="mt-4 pt-3 border-t border-slate-100 text-xs font-extrabold text-rose-700 group-hover:translate-x-1 transition">Kirim atau Lacak Laporan &rarr;</div>
    </a>

    <a href="{{ route('posko') }}" class="group rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs hover:shadow-lg hover:border-amber-400 transition flex flex-col justify-between">
      <div>
        <div class="w-11 h-11 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center group-hover:bg-amber-500 group-hover:text-white transition">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
        </div>
        <h3 class="mt-4 text-base font-extrabold text-[#0b2545]">Posko TES &amp; Stok Logistik</h3>
        <p class="mt-2 text-xs leading-6 text-slate-500">Pantau sisa kapasitas pengungsi, ketersediaan makanan, air bersih, selimut, obat P3K, serta fasilitas ramah disabilitas &amp; tenaga medis.</p>
      </div>
      <div class="mt-4 pt-3 border-t border-slate-100 text-xs font-extrabold text-amber-700 group-hover:translate-x-1 transition">Lihat Kondisi Posko &rarr;</div>
    </a>
  </div>
</section>

<!-- PREVIEW POSKO TES LIVE -->
<section class="max-w-[1500px] mx-auto px-5 pt-12">
  <div class="flex flex-wrap items-end justify-between gap-3">
    <div>
      <span class="text-[11px] font-extrabold uppercase tracking-widest text-emerald-700">Kesiapsiagaan Tempat Evakuasi Sementara</span>
      <h2 class="mt-1 text-xl font-black text-[#0b2545]">Status Posko TES Kota Bandar Lampung</h2>
    </div>
    <a href="{{ route('posko') }}" class="text-xs font-extrabold text-[#0b2545] hover:text-amber-600 transition">Lihat Detail Logistik Semua Posko &rarr;</a>
  </div>
  <div id="previewPoskoGrid" class="mt-5 grid sm:grid-cols-2 lg:grid-cols-3 gap-4"></div>
</section>

<!-- ALUR TANGGAP BANJIR + 3 PILAR SMART CITY -->
<section class="max-w-[1500px] mx-auto px-5 py-12 space-y-10">
  <div class="rounded-2xl bg-[#081a33] text-white p-6 md:p-8 border border-white/10 shadow-lg">
    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
      <div>
        <span class="text-[10.5px] font-extrabold uppercase tracking-widest text-amber-400">Alur Layanan Terpadu</span>
        <h2 class="mt-1 text-xl font-black">Cara Kerja Smart-Way Bandar Lampung</h2>
      </div>
      <span class="px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[10.5px] font-bold text-slate-200">Verifikasi Resmi BPBD</span>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
      @foreach([
        ['01', 'Pantau Wilayah', 'Buka Peta Interaktif untuk mengecek zona rawan, curah hujan bulanan, dan status siaga 20 kecamatan.'],
        ['02', 'Lapor Genangan', 'Klik titik banjir langsung di peta atau ketik alamat manual tanpa perlu login untuk memperoleh kode tiket.'],
        ['03', 'Verifikasi Admin BPBD', 'Laporan warga masuk ke Portal Admin BPBD untuk diverifikasi resmi agar wilayah terdampak ditandai merah siaga.'],
        ['04', 'Evakuasi Terarah', 'Ikuti rekomendasi Top 3 rute evakuasi DSS menuju Posko TES dengan kapasitas dan fasilitas yang sesuai.'],
      ] as [$n, $t, $d])
      <div class="rounded-xl bg-white/[0.06] border border-white/10 p-4">
        <div class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-amber-400 text-[#081a33] text-xs font-black">{{ $n }}</div>
        <b class="block mt-3 text-sm text-white">{{ $t }}</b>
        <p class="mt-1.5 text-xs leading-relaxed text-slate-300">{{ $d }}</p>
      </div>
      @endforeach
    </div>
  </div>

  <!-- 3 Pilar Smart City -->
  <div class="grid md:grid-cols-3 gap-4">
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs border-t-4 border-t-emerald-500">
      <div class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-700">Pilar 01</div>
      <h3 class="mt-1 font-extrabold text-base text-[#0b2545]">Smart Environment</h3>
      <p class="mt-2 text-xs leading-6 text-slate-500">Integrasi data curah hujan satelit CHIRPS v3.0, jaringan sungai BIG RBI, serta zona kerawanan banjir untuk peringatan dini berbasis wilayah.</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs border-t-4 border-t-amber-500">
      <div class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700">Pilar 02</div>
      <h3 class="mt-1 font-extrabold text-base text-[#0b2545]">Smart Living</h3>
      <p class="mt-2 text-xs leading-6 text-slate-500">Rekomendasi rute evakuasi inklusif ramah disabilitas &amp; medis, pemantauan kapasitas Posko TES, dan transparansi ketersediaan logistik darurat.</p>
    </article>
    <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-2xs border-t-4 border-t-[#0b2545]">
      <div class="text-[10px] font-extrabold uppercase tracking-wider text-[#0b2545]">Pilar 03</div>
      <h3 class="mt-1 font-extrabold text-base text-[#0b2545]">Smart Governance</h3>
      <p class="mt-2 text-xs leading-6 text-slate-500">Pelaporan masyarakat berbasis kode tiket yang terintegrasi langsung ke Portal Admin BPBD untuk verifikasi cepat dan laporan situasi kota.</p>
    </article>
  </div>
</section>
@endsection
@push('scripts')
<script>
  function escHtml(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
  }

  async function salinInfoDarurat() {
    try {
      const d = await fetchJsonSafe('/api/early-warning');
      const status = (d.peringatan || []).map(w => `${w.nama_kecamatan}: ${w.status}`).join(', ') || 'Kondisi NORMAL';
      const banjir = (d.wilayah || []).filter(w => w.banjir_aktif > 0).map(w => `${w.nama_kecamatan} (${w.banjir_aktif} titik)`).join(', ') || 'Belum ada titik aktif';
      const posko = (d.posko_tersedia || []).slice(0, 3).map(p => `${p.nama_tes} (sisa ${p.sisa_kapasitas})`).join(', ') || 'Tidak ada posko tersedia';
      await navigator.clipboard.writeText(`Smart-Way Pemkot Bandar Lampung — Peringatan Dini: ${status}. Lokasi banjir aktif: ${banjir}. Posko TES tersedia: ${posko}. Ikuti arahan resmi BPBD Kota Bandar Lampung.`);
      tampilToast('Informasi darurat WhatsApp berhasil disalin.', 'success');
    } catch (e) {
      tampilToast('Tidak dapat menyalin informasi darurat.', 'error');
    }
  }

  (async () => {
    try {
      const [warn, tes] = await Promise.all([
        fetchJsonSafe('/api/early-warning'),
        fetchJsonSafe('/api/layers/tes')
      ]);

      const a = warn.peringatan || [];
      const badge = document.getElementById('liveAlertBadge');
      const cardPill = document.getElementById('heroCardStatusPill');
      const panel = document.getElementById('heroAlertPanel');
      const title = document.getElementById('heroAlertTitle');
      const text = document.getElementById('heroAlertText');

      if (a.length) {
        const awas = a.some(x => x.status === 'AWAS');
        badge.className = 'inline-flex items-center gap-1.5 rounded-full border px-3 py-1 text-[10.5px] font-bold ' + (awas ? 'border-red-400/45 bg-red-500/20 text-red-200' : 'border-amber-400/45 bg-amber-500/20 text-amber-200');
        badge.innerHTML = `<span class="w-1.5 h-1.5 rounded-full ${awas ? 'bg-red-400 animate-ping' : 'bg-amber-400 animate-pulse'}"></span><span>${awas ? 'AWAS' : 'SIAGA'} • ${a.length} Wilayah Perlu Perhatian</span>`;
        cardPill.textContent = awas ? 'AWAS' : 'SIAGA';
        cardPill.className = 'px-2.5 py-1 rounded-full text-[10px] font-extrabold ' + (awas ? 'bg-red-600 text-white' : 'bg-amber-500 text-slate-950');
        panel.className = 'rounded-xl border p-3.5 text-xs ' + (awas ? 'border-red-400/40 bg-red-500/15' : 'border-amber-400/40 bg-amber-500/15');
        title.className = 'font-extrabold uppercase tracking-wide text-[10px] ' + (awas ? 'text-red-300' : 'text-amber-300');
        title.textContent = 'Peringatan Dini Aktif';
        text.textContent = a.map(x => `${x.nama_kecamatan} (${x.status} — hujan ${x.curah_hujan_mm} mm)`).join(' • ');
      } else {
        badge.innerHTML = '<span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span><span>STATUS KOTA: NORMAL</span>';
        text.textContent = 'Seluruh 20 kecamatan Kota Bandar Lampung dalam pantauan normal. Posko TES dan jalur evakuasi siaga 24 jam.';
      }

      const poskos = tes.features || [];
      document.getElementById('heroPoskoCount').textContent = poskos.length;

      const boxPosko = document.getElementById('previewPoskoGrid');
      boxPosko.innerHTML = poskos.slice(0, 3).map(f => {
        const p = f.properties;
        const pct = Math.min(100, Math.round(p.persen_terisi || 0));
        const penuh = p.status_operasional !== 'Aktif' || p.sisa_kapasitas <= 0;
        const barCol = penuh ? 'bg-rose-600' : (pct >= 75 ? 'bg-amber-500' : 'bg-emerald-500');
        return `
          <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-2xs flex flex-col justify-between">
            <div>
              <div class="flex items-start justify-between gap-2">
                <b class="text-sm text-[#0b2545]">${escHtml(p.nama_tes)}</b>
                <span class="px-2 py-0.5 rounded-full text-[9.5px] font-bold shrink-0 ${penuh ? 'bg-rose-100 text-rose-700' : 'bg-emerald-100 text-emerald-700'}">${escHtml(p.status_operasional)}</span>
              </div>
              <div class="mt-2 flex items-center justify-between text-[11px] text-slate-500">
                <span>Terisi: <b class="text-slate-700">${p.terisi_saat_ini}/${p.kapasitas_maks} jiwa</b></span>
                <span class="font-bold text-emerald-700">Sisa ${p.sisa_kapasitas}</span>
              </div>
              <div class="mt-1.5 h-2 rounded-full bg-slate-100 overflow-hidden"><div class="h-full ${barCol}" style="width:${pct}%"></div></div>
              <div class="mt-2.5 flex flex-wrap gap-1">
                ${p.ramah_disabilitas ? '<span class="px-2 py-0.5 rounded bg-blue-50 text-blue-800 border border-blue-200 text-[9.5px] font-bold">Ramah Disabilitas</span>' : ''}
                ${p.ada_tenaga_medis ? '<span class="px-2 py-0.5 rounded bg-cyan-50 text-cyan-800 border border-cyan-200 text-[9.5px] font-bold">Tenaga Medis</span>' : ''}
              </div>
            </div>
            <a href="/peta?posko_id=${p.id}" class="mt-4 block text-center rounded-xl bg-[#0b2545] hover:bg-[#081a33] py-2 text-xs font-bold text-amber-300 transition">Lihat Lokasi &amp; Rute di Peta</a>
          </div>
        `;
      }).join('');
    } catch (e) {
      console.warn('Gagal memuat ringkasan beranda:', e);
    }
  })();
</script>
@endpush
