<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Smart-Way') | Smart City Kota Bandar Lampung</title>
  <link rel="icon" type="image/png" href="{{ asset('images/logo-bandar-lampung.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  @stack('head')
  <style>
    html, body { margin: 0; font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; background: #f8fafc; color: #0f172a; }
    .nav-link.active { background: #10b981; color: #ffffff; box-shadow: 0 4px 12px rgba(16, 185, 129, 0.25); }
    .scroll-slim::-webkit-scrollbar { width: 5px; height: 5px; }
    .scroll-slim::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
    @media print {
      #topbar, #appFooter, #toastNotif, .no-print { display: none !important; }
      body { background: white !important; }
    }
  </style>
</head>
<body class="min-h-screen flex flex-col antialiased">
  @php
    $initialAuthState = [
      'authenticated' => auth()->check(),
      'isAdmin' => auth()->check() && auth()->user()->isAdmin(),
      'user' => auth()->check() ? [
        'id' => auth()->id(),
        'name' => auth()->user()->name,
        'email' => auth()->user()->email,
        'role' => auth()->user()->role,
      ] : null,
    ];
  @endphp

  <!-- Header Ringkas & Bersih Portal Publik Smart-Way -->
  <header id="topbar" class="sticky top-0 z-[1200] h-16 bg-[#081a33] border-b border-white/10 text-white shadow-md">
    <div class="h-full max-w-[1500px] mx-auto px-4 md:px-6 flex items-center justify-between gap-4">
      <a href="{{ route('home') }}" class="flex items-center gap-2.5 shrink-0">
        <img src="{{ asset('images/logo-bandar-lampung.png') }}" alt="Logo Kota Bandar Lampung" class="w-9 h-9 object-contain drop-shadow-sm">
        <div class="leading-tight">
          <div class="text-[15px] font-extrabold tracking-tight text-white">Smart-<span class="text-amber-400">Way</span></div>
          <div class="text-[9.5px] text-slate-300/85 font-medium">Kota Bandar Lampung</div>
        </div>
      </a>

      <nav class="flex items-center gap-1 overflow-x-auto scroll-slim" aria-label="Menu utama publik">
        @php($menu = [
          ['Beranda', 'home', '/'],
          ['Peta & Evakuasi', 'peta', '/peta'],
          ['Lapor & Lacak', 'lapor', '/lapor'],
          ['Posko & Logistik', 'posko', '/posko'],
        ])
        @foreach($menu as [$label, $route, $path])
          <a href="{{ $path }}" class="nav-link shrink-0 px-3.5 py-2 rounded-lg text-xs font-bold text-slate-200 hover:text-white hover:bg-white/10 transition {{ request()->routeIs($route) ? 'active' : '' }}">{{ $label }}</a>
        @endforeach
      </nav>

      <div class="shrink-0 flex items-center gap-2">
        <button id="btnLoginAdmin" onclick="bukaModalLoginAdmin()" class="{{ $initialAuthState['isAdmin'] ? 'hidden' : '' }} flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-amber-400/40 bg-amber-400/10 hover:bg-amber-400/20 text-xs font-bold text-amber-300 transition">
          <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
          <span>Portal Admin</span>
        </button>

        <div id="adminControls" class="{{ $initialAuthState['isAdmin'] ? 'flex' : 'hidden' }} items-center gap-1.5">
          <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-amber-500 hover:bg-amber-400 text-slate-950 text-xs font-extrabold transition">
            <span>Panel Admin</span>
            <span>&rarr;</span>
          </a>
          <button id="adminStatus" onclick="bukaModalLogoutAdmin()" title="Keluar sesi Admin" class="hidden sm:inline-flex items-center px-2.5 py-2 rounded-lg bg-white/10 hover:bg-rose-600 text-xs font-bold text-slate-200 hover:text-white transition">
            Keluar
          </button>
        </div>
      </div>
    </div>
  </header>

  <main class="flex-1">@yield('content')</main>

  <footer id="appFooter" class="border-t border-slate-800 bg-[#07162b] text-slate-300">
    <div class="max-w-[1500px] mx-auto px-5 py-10 grid md:grid-cols-3 gap-8 text-xs">
      <div class="space-y-3">
        <div class="flex items-center gap-3">
          <img src="{{ asset('images/logo-bandar-lampung.png') }}" alt="Logo Kota Bandar Lampung" class="w-10 h-10 object-contain shrink-0">
          <div>
            <div class="font-extrabold text-sm text-white">Smart-<span class="text-amber-400">Way</span></div>
            <div class="text-[10.5px] text-amber-300/90 font-semibold">Pemerintah Kota Bandar Lampung • BPBD</div>
          </div>
        </div>
        <p class="text-slate-400 leading-relaxed">Platform Smart City ketahanan banjir, pelaporan warga terverifikasi, dan Sistem Pendukung Keputusan (DSS) rute evakuasi Kota Bandar Lampung — Ragom Gawi.</p>
      </div>
      <div>
        <div class="font-bold text-white uppercase tracking-wider text-[11px]">Sumber Data &amp; Standar Spasial</div>
        <ul class="mt-3 space-y-1.5 text-slate-400">
          <li>• BIG RBI 1:50.000 (Batas 20 Kecamatan &amp; Sungai)</li>
          <li>• OpenStreetMap (Jaringan Jalan &amp; Routing OSRM)</li>
          <li>• BPBD Kota Bandar Lampung (Historis Banjir &amp; Posko TES)</li>
          <li>• BMKG &amp; CHIRPS v3.0 (Curah Hujan Bulanan • WGS 84)</li>
        </ul>
      </div>
      <div>
        <div class="font-bold text-white uppercase tracking-wider text-[11px]">Layanan Publik</div>
        <div class="mt-3 grid grid-cols-2 gap-2.5 text-slate-300">
          <a href="{{ route('home') }}" class="hover:text-amber-300 transition">Beranda</a>
          <a href="{{ route('peta') }}" class="hover:text-amber-300 transition">Peta &amp; Evakuasi</a>
          <a href="{{ route('lapor') }}" class="hover:text-amber-300 transition">Lapor &amp; Lacak</a>
          <a href="{{ route('posko') }}" class="hover:text-amber-300 transition">Posko &amp; Logistik</a>
        </div>
        <div class="mt-5 pt-4 border-t border-white/10 text-[11px] text-slate-400">
          &copy; {{ date('Y') }} <b class="text-white">Smart-Way</b> • Pemerintah Kota Bandar Lampung
        </div>
      </div>
    </div>
  </footer>

  <!-- Modal Login Admin -->
  <div id="modalLoginAdmin" class="hidden fixed inset-0 z-[1300] bg-slate-950/75 backdrop-blur-sm items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white shadow-2xl overflow-hidden border border-slate-200">
      <div class="bg-[#081a33] text-white px-5 py-4 border-b border-amber-400/40 flex items-center justify-between">
        <div class="flex items-center gap-2.5">
          <img src="{{ asset('images/logo-bandar-lampung.png') }}" alt="Kota Bandar Lampung" class="w-8 h-8 object-contain">
          <div>
            <b class="text-sm block leading-tight">Masuk Portal Admin</b>
            <span class="text-[10px] text-amber-300">Smart-Way • BPBD Kota Bandar Lampung</span>
          </div>
        </div>
        <button type="button" onclick="tutupModalLoginAdmin()" class="text-slate-300 hover:text-white text-xl leading-none">&times;</button>
      </div>
      <form id="formLoginAdmin" onsubmit="submitLoginAdmin(event)" class="p-5 space-y-3.5">
        <div id="loginAdminAlert" class="hidden rounded-lg bg-rose-50 border border-rose-200 p-2.5 text-xs font-semibold text-rose-700"></div>
        <p class="text-[11px] text-slate-500 leading-relaxed">Khusus petugas &amp; operator BPBD untuk verifikasi laporan warga, manajemen CRUD Posko TES/spasial, monitoring jalur, dan analitik curah hujan.</p>
        <label class="block text-xs font-bold text-slate-700">Email Administrator
          <input id="loginEmail" type="email" required autocomplete="username" placeholder="admin@waysigap.go.id" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#0b2545] outline-none">
        </label>
        <label class="block text-xs font-bold text-slate-700">Password
          <input id="loginPassword" type="password" required autocomplete="current-password" placeholder="••••••••" class="mt-1 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm focus:border-[#0b2545] outline-none">
        </label>
        <button id="btnSubmitLoginAdmin" type="submit" class="w-full rounded-xl bg-[#0b2545] hover:bg-[#081a33] py-2.5 text-sm font-extrabold text-amber-300 shadow-sm transition">Masuk ke Portal Admin</button>
      </form>
    </div>
  </div>

  <!-- Modal Konfirmasi Logout -->
  <div id="modalLogoutAdmin" class="hidden fixed inset-0 z-[1300] bg-slate-950/75 backdrop-blur-sm items-center justify-center p-4">
    <div class="w-full max-w-sm rounded-2xl bg-white p-5 text-center shadow-2xl border border-slate-200">
      <b class="text-slate-800 text-sm">Keluar dari sesi Admin Smart-Way?</b>
      <p class="mt-1 text-xs text-slate-500">Anda akan kembali ke tampilan Portal Publik Masyarakat.</p>
      <div class="mt-4 flex gap-2">
        <button type="button" onclick="tutupModalLogoutAdmin()" class="flex-1 rounded-xl border border-slate-300 py-2 text-xs font-bold text-slate-700 hover:bg-slate-50">Batal</button>
        <button type="button" onclick="logoutAdmin()" class="flex-1 rounded-xl bg-rose-600 hover:bg-rose-700 py-2 text-xs font-bold text-white">Keluar</button>
      </div>
    </div>
  </div>

  <div id="toastNotif" class="hidden fixed bottom-5 right-5 z-[1400] max-w-sm rounded-xl bg-[#081a33] px-4 py-3 text-xs font-bold text-white shadow-2xl border border-amber-400/30"></div>

  <script>
    let csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let authState = @json($initialAuthState);
    let toastTimer = null;

    function tampilToast(pesan, t = 'info') {
      const el = document.getElementById('toastNotif');
      if (!el) return;
      el.textContent = pesan;
      el.className = 'fixed bottom-5 right-5 z-[1400] max-w-sm rounded-xl px-4 py-3 text-xs font-bold text-white shadow-2xl border ' + (t === 'error' ? 'bg-rose-700 border-rose-400/40' : (t === 'success' ? 'bg-emerald-700 border-emerald-400/40' : 'bg-[#081a33] border-amber-400/40'));
      if (toastTimer) clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.add('hidden'), 4200);
    }

    function updateCsrfToken(t) {
      if (t) {
        csrfToken = t;
        document.querySelector('meta[name="csrf-token"]')?.setAttribute('content', t);
      }
    }

    async function apiFetch(url, options = {}) {
      const o = { ...options, credentials: 'same-origin', headers: new Headers(options.headers || {}) };
      o.headers.set('Accept', 'application/json');
      const method = (o.method || 'GET').toUpperCase();
      if (method !== 'GET' && method !== 'HEAD') o.headers.set('X-CSRF-TOKEN', csrfToken);
      return fetch(url, o);
    }

    async function fetchJsonSafe(url) {
      const r = await fetch(url, { credentials: 'same-origin' });
      if (!r.ok) throw new Error(`HTTP ${r.status} pada ${url}`);
      return r.json();
    }

    function terapkanTampilanAuth() {
      const a = !!authState.isAdmin;
      document.getElementById('btnLoginAdmin')?.classList.toggle('hidden', a);
      const ctrl = document.getElementById('adminControls');
      if (ctrl) {
        ctrl.classList.toggle('hidden', !a);
        ctrl.classList.toggle('flex', a);
      }
      document.querySelectorAll('[data-admin-only]').forEach(e => e.classList.toggle('hidden', !a));
    }

    function bukaModalLoginAdmin() {
      document.getElementById('loginAdminAlert').classList.add('hidden');
      const m = document.getElementById('modalLoginAdmin');
      m.classList.remove('hidden');
      m.classList.add('flex');
      setTimeout(() => document.getElementById('loginEmail')?.focus(), 50);
    }

    function tutupModalLoginAdmin() {
      const m = document.getElementById('modalLoginAdmin');
      m.classList.add('hidden');
      m.classList.remove('flex');
      document.getElementById('loginPassword').value = '';
    }

    async function submitLoginAdmin(e) {
      e.preventDefault();
      const b = document.getElementById('btnSubmitLoginAdmin');
      b.disabled = true;
      b.textContent = 'Memeriksa kredensial...';
      try {
        const r = await apiFetch('/api/auth/login', {
          method: 'POST',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({
            email: document.getElementById('loginEmail').value.trim(),
            password: document.getElementById('loginPassword').value
          })
        });
        const j = await r.json();
        if (j.csrf_token) updateCsrfToken(j.csrf_token);
        if (!r.ok || !j.is_admin) {
          const a = document.getElementById('loginAdminAlert');
          a.textContent = j.message || 'Login gagal. Pastikan akun memiliki role Admin.';
          a.classList.remove('hidden');
          return;
        }
        authState = { authenticated: true, isAdmin: true, user: j.user };
        tutupModalLoginAdmin();
        terapkanTampilanAuth();
        tampilToast('Login Admin berhasil! Mengalihkan ke Portal Admin...', 'success');
        window.location.href = '{{ route('admin.dashboard') }}';
      } catch (x) {
        const a = document.getElementById('loginAdminAlert');
        a.textContent = 'Terjadi kesalahan jaringan saat menghubungi server.';
        a.classList.remove('hidden');
      } finally {
        b.disabled = false;
        b.textContent = 'Masuk ke Portal Admin';
      }
    }

    function bukaModalLogoutAdmin() {
      const m = document.getElementById('modalLogoutAdmin');
      m.classList.remove('hidden');
      m.classList.add('flex');
    }

    function tutupModalLogoutAdmin() {
      const m = document.getElementById('modalLogoutAdmin');
      m.classList.add('hidden');
      m.classList.remove('flex');
    }

    async function logoutAdmin() {
      try {
        const r = await apiFetch('/api/auth/logout', { method: 'POST' });
        const j = await r.json();
        if (j.csrf_token) updateCsrfToken(j.csrf_token);
      } catch (e) {}
      authState = { authenticated: false, isAdmin: false, user: null };
      tutupModalLogoutAdmin();
      terapkanTampilanAuth();
      tampilToast('Sesi Admin berakhir.', 'info');
      window.dispatchEvent(new CustomEvent('admin-auth-changed'));
    }

    function muatTopbarAlert() {}
    terapkanTampilanAuth();
  </script>
  @stack('scripts')
</body>
</html>
