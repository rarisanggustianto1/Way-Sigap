<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Admin Console') | Smart-Way Admin BPBD Bandar Lampung</title>
  <link rel="icon" type="image/png" href="{{ asset('images/logo-bandar-lampung.png') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  @stack('head')
  <style>
    html, body { margin: 0; font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif; background: #f1f5f9; color: #0f172a; }
    .scroll-slim::-webkit-scrollbar { width: 5px; height: 5px; }
    .scroll-slim::-webkit-scrollbar-thumb { background: #94a3b8; border-radius: 999px; }
    .admin-nav-item.active {
      background: linear-gradient(90deg, rgba(245, 158, 11, 0.22), rgba(245, 158, 11, 0.06));
      color: #fde68a;
      border-left: 3px solid #f59e0b;
    }
    @media print {
      #adminSidebar, #adminTopbar, #toastNotif, .no-print { display: none !important; }
      #adminMainWrap { margin-left: 0 !important; }
      body { background: white !important; }
    }
  </style>
</head>
<body class="min-h-screen flex bg-slate-100 antialiased">
  <!-- SIDEBAR KHUSUS PORTAL ADMIN -->
  <aside id="adminSidebar" class="fixed inset-y-0 left-0 z-[1250] w-[264px] -translate-x-full lg:translate-x-0 bg-[#061224] text-slate-200 border-r border-white/10 flex flex-col transition-transform duration-200 shadow-2xl">
    <!-- Brand Admin -->
    <div class="px-4 py-4 border-b border-white/10 flex items-center justify-between gap-2">
      <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 min-w-0">
        <img src="{{ asset('images/logo-bandar-lampung.png') }}" alt="Logo Kota Bandar Lampung" class="w-9 h-9 object-contain shrink-0">
        <div class="min-w-0">
          <div class="flex items-center gap-1.5">
            <span class="font-extrabold text-sm text-white">Smart-<span class="text-amber-400">Way</span></span>
            <span class="px-1.5 py-0.5 rounded bg-amber-500 text-[#061224] text-[8.5px] font-black uppercase">Admin</span>
          </div>
          <div class="text-[9.5px] text-slate-400 truncate mt-0.5">BPBD Kota Bandar Lampung</div>
        </div>
      </a>
      <button type="button" onclick="toggleAdminMobileMenu()" class="lg:hidden text-slate-400 hover:text-white text-xl">&times;</button>
    </div>

    <!-- Menu Navigasi Admin -->
    <nav class="flex-1 overflow-y-auto scroll-slim px-3 py-4 space-y-5 text-xs">
      <div>
        <div class="px-2.5 mb-2 text-[9.5px] font-extrabold uppercase tracking-widest text-slate-500">Operasi &amp; Monitoring</div>
        <div class="space-y-1">
          <a href="{{ route('admin.dashboard') }}" class="admin-nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-bold text-slate-300 hover:bg-white/5 hover:text-white transition {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
            <span class="truncate">Dashboard &amp; Monitoring</span>
          </a>
          <a href="{{ route('admin.laporan') }}" class="admin-nav-item flex items-center justify-between gap-2 px-3 py-2.5 rounded-lg font-bold text-slate-300 hover:bg-white/5 hover:text-white transition {{ request()->routeIs('admin.laporan') ? 'active' : '' }}">
            <span class="flex items-center gap-2.5 min-w-0">
              <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
              <span class="truncate">Laporan Masuk Warga</span>
            </span>
            <span id="sidebarPendingBadge" class="hidden px-1.5 py-0.5 rounded-full bg-rose-600 text-white text-[9.5px] font-black shrink-0">0</span>
          </a>
        </div>
      </div>

      <div>
        <div class="px-2.5 mb-2 text-[9.5px] font-extrabold uppercase tracking-widest text-slate-500">Manajemen Data (CRUD)</div>
        <div class="space-y-1">
          <a href="{{ route('admin.posko') }}" class="admin-nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-bold text-slate-300 hover:bg-white/5 hover:text-white transition {{ request()->routeIs('admin.posko') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
            <span class="truncate">Posko TES &amp; Logistik</span>
          </a>
          <a href="{{ route('admin.spasial') }}" class="admin-nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-bold text-slate-300 hover:bg-white/5 hover:text-white transition {{ request()->routeIs('admin.spasial') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/></svg>
            <span class="truncate">Spasial &amp; Curah Hujan</span>
          </a>
        </div>
      </div>

      <div>
        <div class="px-2.5 mb-2 text-[9.5px] font-extrabold uppercase tracking-widest text-slate-500">Analisis &amp; Tren</div>
        <div class="space-y-1">
          <a href="{{ route('admin.analitik') }}" class="admin-nav-item flex items-center gap-2.5 px-3 py-2.5 rounded-lg font-bold text-slate-300 hover:bg-white/5 hover:text-white transition {{ request()->routeIs('admin.analitik') ? 'active' : '' }}">
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>
            <span class="truncate">Analitik &amp; Tren CHIRPS</span>
          </a>
        </div>
      </div>
    </nav>

    <!-- Footer Sidebar: Portal Publik + Profil Admin + Logout -->
    <div class="p-3 border-t border-white/10 space-y-2 bg-[#040d1a]">
      <a href="{{ route('home') }}" class="flex items-center justify-center gap-1.5 w-full py-2 rounded-lg bg-white/5 hover:bg-white/10 border border-white/10 text-[11px] font-bold text-slate-200 transition">
        <span>↗ Lihat Portal Publik Warga</span>
      </a>
      <div class="flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg bg-white/[0.04]">
        <div class="min-w-0">
          <div class="text-[11px] font-extrabold text-white truncate">{{ auth()->user()?->name ?? 'Administrator' }}</div>
          <div class="text-[9.5px] text-amber-300/80 truncate">{{ auth()->user()?->email ?? '' }}</div>
        </div>
        <button type="button" onclick="logoutDariAdmin()" title="Keluar sesi Admin" class="px-2.5 py-1.5 rounded-lg bg-rose-600/85 hover:bg-rose-600 text-white text-[10px] font-bold shrink-0 transition">
          Keluar
        </button>
      </div>
    </div>
  </aside>

  <!-- Backdrop Mobile -->
  <div id="adminBackdrop" onclick="toggleAdminMobileMenu()" class="hidden fixed inset-0 z-[1240] bg-slate-950/60 lg:hidden"></div>

  <!-- Area Konten Utama Admin -->
  <div id="adminMainWrap" class="flex-1 lg:ml-[264px] min-w-0 flex flex-col min-h-screen">
    <!-- Topbar Admin (Bersih & Terang, Kontras dengan Portal Publik) -->
    <header id="adminTopbar" class="sticky top-0 z-[1100] h-14 bg-white border-b border-slate-200 px-4 md:px-6 flex items-center justify-between gap-3 shadow-2xs">
      <div class="flex items-center gap-3 min-w-0">
        <button type="button" onclick="toggleAdminMobileMenu()" class="lg:hidden p-1.5 rounded-lg border border-slate-300 text-slate-700">
          <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <div class="min-w-0">
          <div class="text-[10px] font-bold uppercase tracking-wider text-amber-600">Smart-Way Admin Console</div>
          <h1 class="text-sm md:text-base font-black text-[#0b2545] truncate">@yield('page_title', 'Dashboard Operasi')</h1>
        </div>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <div id="adminTopAlert" class="hidden sm:flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[10.5px] font-bold"></div>
        @yield('topbar_actions')
      </div>
    </header>

    <main class="flex-1 p-4 md:p-6">
      @yield('content')
    </main>
  </div>

  <div id="toastNotif" class="hidden fixed bottom-5 right-5 z-[1400] max-w-sm rounded-xl bg-[#081a33] px-4 py-3 text-xs font-bold text-white shadow-2xl border border-amber-400/30"></div>

  <script>
    let csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
    let toastTimer = null;

    function escHtml(v) {
      return String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
    }

    function tampilToast(pesan, t = 'info') {
      const el = document.getElementById('toastNotif');
      if (!el) return;
      el.textContent = pesan;
      el.className = 'fixed bottom-5 right-5 z-[1400] max-w-sm rounded-xl px-4 py-3 text-xs font-bold text-white shadow-2xl border ' + (t === 'error' ? 'bg-rose-700 border-rose-400/40' : (t === 'success' ? 'bg-emerald-700 border-emerald-400/40' : 'bg-[#081a33] border-amber-400/40'));
      if (toastTimer) clearTimeout(toastTimer);
      toastTimer = setTimeout(() => el.classList.add('hidden'), 4200);
    }

    function toggleAdminMobileMenu() {
      document.getElementById('adminSidebar').classList.toggle('-translate-x-full');
      document.getElementById('adminBackdrop').classList.toggle('hidden');
    }

    async function apiFetch(url, options = {}) {
      const o = { ...options, credentials: 'same-origin', headers: new Headers(options.headers || {}) };
      o.headers.set('Accept', 'application/json');
      const method = (o.method || 'GET').toUpperCase();
      if (method !== 'GET' && method !== 'HEAD') o.headers.set('X-CSRF-TOKEN', csrfToken);
      const res = await fetch(url, o);
      if (res.status === 401 || res.status === 403) {
        window.location.href = '{{ route('home') }}';
      }
      return res;
    }

    async function fetchJsonSafe(url) {
      const r = await fetch(url, { credentials: 'same-origin' });
      if (!r.ok) throw new Error(`HTTP ${r.status} pada ${url}`);
      return r.json();
    }

    async function logoutDariAdmin() {
      try {
        await apiFetch('/api/auth/logout', { method: 'POST' });
      } catch (e) {}
      window.location.href = '{{ route('home') }}';
    }

    async function muatStatusSidebarAdmin() {
      try {
        const tasks = [fetchJsonSafe('/api/early-warning').catch(() => null)];
        if (!window.__SKIP_SIDEBAR_LAPORAN_FETCH) {
          tasks.push(apiFetch('/api/admin/laporan-banjir').then(r => r.ok ? r.json() : null).catch(() => null));
        }
        const [warn, lap] = await Promise.all(tasks);
        const badge = document.getElementById('sidebarPendingBadge');
        if (badge && lap) {
          const p = lap.pending_count || 0;
          badge.textContent = p;
          badge.classList.toggle('hidden', p <= 0);
        }
        const topAlert = document.getElementById('adminTopAlert');
        if (topAlert && warn) {
          const a = warn.peringatan || [];
          if (!a.length) {
            topAlert.className = 'hidden sm:flex items-center gap-1.5 px-2.5 py-1 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-800 text-[10.5px] font-bold';
            topAlert.innerHTML = '<span class="w-2 h-2 rounded-full bg-emerald-500"></span><span>Kota Normal</span>';
          } else {
            const awas = a.some(x => x.status === 'AWAS');
            topAlert.className = 'hidden sm:flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-[10.5px] font-bold ' + (awas ? 'border-red-300 bg-red-50 text-red-700' : 'border-amber-300 bg-amber-50 text-amber-800');
            topAlert.innerHTML = `<span class="w-2 h-2 rounded-full ${awas ? 'bg-red-600 animate-ping' : 'bg-amber-500 animate-pulse'}"></span><span>${awas ? 'AWAS' : 'SIAGA'} • ${a.length} Wilayah</span>`;
          }
        }
      } catch (e) {}
    }

    muatStatusSidebarAdmin();
  </script>
  @stack('scripts')
</body>
</html>
