<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'SIAP PL Deltamas')</title>

    @include('partials.design-head')

    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#16316e">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SIAP PL">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
</head>
<body class="bg-slate-50 text-slate-800 dark:bg-slate-950 dark:text-slate-100 min-h-screen antialiased selection:bg-blue-700 selection:text-white">
@auth
    @php
        $portalUser = Auth::user();
        $portalRole = ucfirst(str_replace('_', ' ', $portalUser->getRoleNames()->first() ?? 'Staf'));
        $portalUnits = $portalUser->units->isNotEmpty()
            ? 'Unit '.$portalUser->units->pluck('code')->implode(' & ')
            : 'Kampus Deltamas';
        $navGroups = [
            'Pusat Informasi' => [
                ['route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'bi-grid-1x2', 'label' => 'Dasbor'],
                ['route' => 'announcements.index', 'pattern' => 'announcements.*', 'icon' => 'bi-megaphone', 'label' => 'Pengumuman'],
                ['route' => 'agendas.index', 'pattern' => 'agendas.*', 'icon' => 'bi-calendar3', 'label' => 'Agenda Kampus'],
            ],
            'Layanan Pegawai' => [
                ['route' => 'leaves.index', 'pattern' => 'leaves.*', 'icon' => 'bi-file-earmark-check', 'label' => 'Perizinan & Guru Inval'],
                ['route' => 'facilities.index', 'pattern' => 'facilities.*', 'icon' => 'bi-building', 'label' => 'Reservasi Fasilitas'],
                ['route' => 'letters.index', 'pattern' => 'letters.*', 'icon' => 'bi-envelope-paper', 'label' => 'Tata Persuratan & Arsip'],
            ],
            'Operasional' => [
                ['route' => 'operational.index', 'pattern' => 'operational.*', 'icon' => 'bi-tools', 'label' => 'Operasional Lapangan'],
            ],
            'Komunikasi' => [
                ['route' => 'messages.index', 'pattern' => 'messages.*', 'icon' => 'bi-chat-left-text', 'label' => 'Pesan'],
                ['route' => 'groups.index', 'pattern' => 'groups.*', 'icon' => 'bi-people', 'label' => 'Grup & Kepanitiaan'],
                ['route' => 'greeting.show', 'pattern' => 'greeting.show', 'icon' => 'bi-chat-quote', 'label' => 'Sapaan Koordinator'],
            ],
        ];

        // Kelompok Pimpinan hanya tampil bagi pemilik wewenang panel admin
        if ($portalUser->hasPermissionTo('dashboard.analytics')) {
            $navGroups['Pimpinan'] = [
                ['route' => 'admin.dashboard', 'pattern' => 'admin.dashboard', 'icon' => 'bi-speedometer2', 'label' => 'Panel Koordinator'],
                ['route' => 'admin.users', 'pattern' => 'admin.users', 'icon' => 'bi-people-fill', 'label' => 'Akun Pegawai'],
                ['route' => 'admin.delegations', 'pattern' => 'admin.delegations', 'icon' => 'bi-person-fill-up', 'label' => 'Delegasi Wewenang'],
                ['route' => 'admin.audit', 'pattern' => 'admin.audit', 'icon' => 'bi-shield-check', 'label' => 'Jejak Audit'],
                ['route' => 'admin.master', 'pattern' => 'admin.master', 'icon' => 'bi-diagram-3-fill', 'label' => 'Data Induk'],
                ['route' => 'facility-admin.index', 'pattern' => 'facility-admin.*', 'icon' => 'bi-buildings', 'label' => 'Kelola Tempat & Kendaraan'],
            ];
        }

        // Satpam & pelaksana: scan e-tiket gerbang
        if ($portalUser->hasRole('satpam_pelaksana')) {
            $navGroups['Operasional'][] = ['route' => 'gate.scan', 'pattern' => 'gate.*', 'icon' => 'bi-qr-code-scan', 'label' => 'Scan E-Tiket'];
        }

        // Kepala sekolah: kelola akun pegawai unitnya
        if ($portalUser->hasRole('kepala_sekolah') && ! $portalUser->hasPermissionTo('user.manage')) {
            // Menu admin.users hanya untuk koordinator (403 bagi kepsek): ganti ke akun unit sendiri
            $navGroups['Pimpinan'] = array_values(array_filter($navGroups['Pimpinan'] ?? [], fn ($m) => $m['route'] !== 'admin.users'));
            $navGroups['Pimpinan'][] = ['route' => 'unit-accounts.index', 'pattern' => 'unit-accounts.*', 'icon' => 'bi-people-fill', 'label' => 'Akun Pegawai'];
        }

        // Asisten AI: hanya koordinator + kepala sekolah
        if ($portalUser->hasAnyRole(['koordinator', 'kepala_sekolah'])) {
            $navGroups['Pimpinan'][] = ['route' => 'ai.index', 'pattern' => 'ai.*', 'icon' => 'bi-stars', 'label' => 'Asisten AI'];
        }

        // Tab bawah (ponsel). Menu membuka drawer berisi seluruh navigasi.
        $bottomTabs = [
            ['route' => 'dashboard', 'pattern' => 'dashboard', 'icon' => 'bi-house-door', 'label' => 'Beranda', 'badge' => 0],
            ['route' => 'announcements.index', 'pattern' => 'announcements.*', 'icon' => 'bi-megaphone', 'label' => 'Info', 'badge' => $navBadges['announcements'] ?? 0],
            ['route' => 'agendas.index', 'pattern' => 'agendas.*', 'icon' => 'bi-calendar3', 'label' => 'Agenda', 'badge' => 0],
            ['route' => 'messages.index', 'pattern' => 'messages.*', 'icon' => 'bi-chat-left-text', 'label' => 'Pesan', 'badge' => $navBadges['messages'] ?? 0],
        ];
    @endphp

    <div id="navDrawerBackdrop" onclick="toggleNavDrawer()" class="fixed inset-0 z-40 bg-ink-950/70 opacity-0 backdrop-blur-sm transition-opacity duration-300 pointer-events-none lg:hidden"></div>

    <aside id="navDrawer" class="fixed inset-y-0 left-0 z-50 flex w-[18rem] max-w-[86vw] -translate-x-full flex-col border-r border-white/10 bg-ink-950 text-slate-200 transition-transform duration-300 ease-out lg:translate-x-0">
        <div class="flex items-center justify-between gap-3 border-b border-white/10 px-4 py-4">
            <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3" onclick="closeNavDrawer()">
                <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-white p-1 shadow-sm ring-2 ring-blue-400/60">
                    <img src="{{ asset('images/logo-pangudi-luhur.png') }}" alt="Logo PL Deltamas" class="h-full w-full rounded-full object-contain" />
                </span>
                <span class="min-w-0 text-left">
                    <span class="block truncate font-display text-base leading-tight text-white">SIAP PL Deltamas</span>
                    <span class="mt-0.5 block truncate text-[11px] text-slate-400">{{ $portalUnits }}</span>
                </span>
            </a>
            <button type="button" onclick="toggleNavDrawer()" class="grid h-10 w-10 place-items-center rounded-full text-slate-300 hover:bg-white/10 lg:hidden" title="Tutup menu" aria-label="Tutup menu">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <div class="mx-4 mt-4 rounded-2xl border border-white/10 bg-white/5 px-3 py-3">
            <a href="{{ route('profile.edit') }}" onclick="closeNavDrawer()" class="flex items-center gap-3" title="Profil saya">
                @include('partials.avatar', ['u' => $portalUser, 'size' => 'h-11 w-11 text-sm'])
                <span class="min-w-0">
                    <span class="block truncate text-sm font-semibold text-white">{{ $portalUser->name }}</span>
                    <span class="block truncate font-mono text-[11px] text-slate-400">{{ $portalUser->nip ?? $portalUser->email }}</span>
                    <span class="mt-1 inline-flex rounded-full bg-blue-500/20 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-blue-200">{{ $portalRole }}</span>
                </span>
            </a>
        </div>

        <nav class="portal-scroll mt-3 flex-1 space-y-4 overflow-y-auto px-3 pb-4">
            @foreach($navGroups as $group => $items)
                <div>
                    <p class="label-caps px-3 pb-2">{{ $group }}</p>
                    <div class="space-y-0.5">
                        @foreach($items as $item)
                            @php $active = request()->routeIs($item['pattern']); @endphp
                            <a href="{{ route($item['route']) }}" onclick="closeNavDrawer()"
                               class="flex items-center gap-3 rounded-2xl px-3 py-3 text-[13px] font-semibold transition {{ $active ? 'bg-brand shadow-brand' : 'text-slate-300 hover:bg-white/10 hover:text-white' }}">
                                <i class="bi {{ $item['icon'] }} w-5 text-center text-base {{ $active ? 'text-white' : 'text-blue-300' }}"></i>
                                <span class="leading-snug">{{ $item['label'] }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div>
                <p class="label-caps px-3 pb-2">Lainnya</p>
                <button type="button" onclick="showDevelopmentNotice()" class="flex w-full items-center gap-3 rounded-2xl px-3 py-3 text-left text-[13px] font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white">
                    <i class="bi bi-book-half w-5 text-center text-base text-blue-300"></i>
                    <span>Kurikulum</span>
                </button>
                <button type="button" onclick="openNotificationModal()" class="flex w-full items-center justify-between gap-3 rounded-2xl px-3 py-3 text-left text-[13px] font-semibold text-slate-300 transition hover:bg-white/10 hover:text-white">
                    <span class="flex items-center gap-3">
                        <i class="bi bi-bell w-5 text-center text-base text-blue-300"></i>
                        <span>Notifikasi Smartphone</span>
                    </span>
                    <span id="drawerPushTag" class="rounded-full bg-white/10 px-2 py-0.5 font-mono text-[10px] text-slate-300">Cek</span>
                </button>
            </div>
        </nav>

        <div class="border-t border-white/10 p-4">
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-2xl border border-rose-400/30 bg-rose-500/10 px-4 py-3 text-xs font-bold text-rose-300 transition hover:bg-rose-500/20">
                    <i class="bi bi-box-arrow-right"></i>
                    <span>Keluar dari Akun</span>
                </button>
            </form>
        </div>
    </aside>
@endauth

    <div class="flex min-h-screen flex-col pb-[7rem] lg:pb-0 @auth lg:pl-[18rem] @endauth">
        <header style="padding-top:max(env(safe-area-inset-top),var(--safe-area-inset-top,0px))" class="sticky top-0 z-30 border-b border-slate-200/70 bg-slate-50/85 backdrop-blur-xl dark:border-white/5 dark:bg-slate-950/80">
            <div class="flex h-[4.25rem] items-center justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div class="min-w-0">
                    @auth
                        <a href="{{ route('profile.edit') }}" class="flex items-center gap-3 lg:hidden">
                            @include('partials.avatar', ['u' => $portalUser, 'size' => 'h-10 w-10 text-sm'])
                            <span class="min-w-0">
                                <span class="block truncate text-[11px] text-slate-600 dark:text-slate-400">{{ $portalUnits }}</span>
                                <span class="block truncate text-[15px] font-bold leading-tight text-slate-900 dark:text-white">{{ explode(' ', trim($portalUser->name))[0] }}</span>
                            </span>
                        </a>
                        <div class="hidden lg:block">
                            <p class="label-caps">Kampus Pangudi Luhur Deltamas</p>
                            <p class="truncate text-sm text-slate-600 dark:text-slate-300">{{ $portalRole }} · {{ $portalUnits }}</p>
                        </div>
                    @else
                        <a href="{{ route('landing') }}" class="font-display text-lg text-slate-900 dark:text-white">SIAP PL Deltamas</a>
                    @endauth
                </div>

                <div class="flex items-center gap-2">
                    <button type="button" onclick="toggleTheme()" class="grid h-11 w-11 place-items-center rounded-full border border-slate-200 bg-white text-slate-700 transition active:scale-95 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200" title="Ganti Tema" aria-label="Ganti tema">
                        <i id="themeIconSun" class="bi bi-sun-fill hidden text-blue-300 dark:inline"></i>
                        <i id="themeIconMoon" class="bi bi-moon-stars-fill inline dark:hidden"></i>
                    </button>

                    @auth
                    <button type="button" onclick="openNotificationModal()" class="relative grid h-11 w-11 place-items-center rounded-full border border-slate-200 bg-white text-slate-700 transition active:scale-95 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200" title="Pengaturan Notifikasi Smartphone" aria-label="Notifikasi">
                        <i class="bi bi-bell text-base"></i>
                        <span id="pushHeaderDot" class="absolute right-2.5 top-2.5 hidden h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-slate-900"></span>
                    </button>
                    @endauth
                </div>
            </div>
        </header>

        <main class="mx-auto w-full min-w-0 max-w-5xl flex-1">
            @if(session('impersonator_id'))
                {{-- Pita peringatan mode simulasi akun agar koordinator tidak lupa keluar --}}
                <div class="flex flex-col gap-3 border-b border-amber-300 bg-amber-100 px-4 py-3 text-amber-900 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-200 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
                    <p class="flex items-start gap-2 text-xs">
                        <i class="bi bi-person-badge mt-0.5 shrink-0"></i>
                        <span>
                            <span class="font-bold">Mode simulasi akun aktif.</span>
                            Anda melihat portal sebagai <span class="font-semibold">{{ $portalUser->name }}</span> ({{ $portalUser->nip }}). Seluruh aktivitas tercatat di jejak audit.
                        </span>
                    </p>
                    <form action="{{ route('admin.stop_impersonate') }}" method="POST" class="shrink-0">
                        @csrf
                        <button type="submit" class="flex items-center gap-1.5 rounded-xl btn-primary px-3.5 py-2 text-xs font-bold text-white transition hover:btn-primary">
                            <i class="bi bi-box-arrow-left"></i>
                            <span>Akhiri Simulasi</span>
                        </button>
                    </form>
                </div>
            @endif

            @yield('content')
        </main>

        <footer class="px-4 py-4 text-center text-[11px] text-slate-600 dark:text-slate-400">
            &copy; 2026 Yayasan Pangudi Luhur Kota Deltamas · SIAP PL Deltamas
        </footer>
    </div>

    @auth
    {{-- Navigasi bawah melayang (ponsel). Di desktop diganti sidebar. --}}
    <nav class="fixed inset-x-4 bottom-3 z-30 mx-auto max-w-md lg:hidden safe-bottom sm:max-w-lg" aria-label="Navigasi utama">
        <div class="grid grid-cols-5 gap-1 rounded-[1.75rem] border border-slate-200/80 bg-white/[0.97] p-2 shadow-[0_14px_34px_-14px_rgba(15,27,51,0.4)] backdrop-blur-xl dark:border-white/10 dark:bg-slate-900/[0.97]">
            @foreach($bottomTabs as $tab)
                @php $on = request()->routeIs($tab['pattern']); @endphp
                <a href="{{ route($tab['route']) }}" class="relative flex min-h-[3.4rem] flex-col items-center justify-center gap-0.5 rounded-[1.25rem] text-[10.5px] font-semibold transition {{ $on ? 'bg-brand shadow-brand' : 'text-slate-600 dark:text-slate-400' }}" @if($on) aria-current="page" @endif>
                    <i class="bi {{ $tab['icon'] }} text-[1.15rem] leading-none"></i>
                    <span>{{ $tab['label'] }}</span>
                    @if(($tab['badge'] ?? 0) > 0)
                        <span class="absolute right-[calc(50%-1.5rem)] top-1.5 grid h-4 min-w-4 place-items-center rounded-full border-2 border-white bg-rose-600 px-1 text-[9.5px] font-bold leading-none text-white dark:border-slate-900 dark:bg-rose-500">{{ $tab['badge'] > 9 ? '9+' : $tab['badge'] }}</span>
                    @endif
                </a>
            @endforeach
            <button type="button" onclick="toggleNavDrawer()" class="flex min-h-[3.4rem] flex-col items-center justify-center gap-0.5 rounded-[1.25rem] text-[10.5px] font-semibold text-slate-600 transition dark:text-slate-400" aria-label="Buka menu">
                <i class="bi bi-grid text-[1.15rem] leading-none"></i>
                <span>Menu</span>
            </button>
        </div>
    </nav>
    @endauth

    <div id="toastStack" aria-live="polite">
        @if(session('success'))
            <div class="toast ok" role="status"><span class="toast-ico"><i class="bi bi-check-lg"></i></span><span>{{ session('success') }}</span></div>
        @endif
        @if(session('error'))
            <div class="toast err" role="alert"><span class="toast-ico"><i class="bi bi-exclamation-lg"></i></span><span>{{ session('error') }}</span></div>
        @endif
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        // Toast otomatis hilang; tombol submit menampilkan status memuat agar pengguna tahu aksi berjalan
        document.querySelectorAll('#toastStack .toast').forEach(function (t) {
            setTimeout(function () { t.classList.add('out'); setTimeout(function () { t.remove(); }, 320); }, 4200);
            t.addEventListener('click', function () { t.remove(); });
        });
        document.addEventListener('submit', function (e) {
            var f = e.target;
            if (f.method && f.method.toLowerCase() === 'get') return;
            var b = e.submitter || f.querySelector('button[type=submit]');
            if (!b || b.dataset.noLoading !== undefined) return;
            setTimeout(function () { b.classList.add('btn-loading'); }, 0);
        });
        window.addEventListener('pageshow', function () {
            document.querySelectorAll('.btn-loading').forEach(function (b) { b.classList.remove('btn-loading'); });
        });
    </script>

    <div id="pushNotificationModal" class="fixed inset-0 z-50 hidden items-end justify-center bg-ink-950/70 p-4 backdrop-blur-sm sm:items-center">
        <div class="w-full max-w-md space-y-4 rounded-3xl border border-slate-200 bg-white p-6 text-left shadow-2xl dark:border-slate-800 dark:bg-slate-900 sm:p-7">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-slate-800">
                <div class="flex items-center gap-2.5">
                    <div class="grid h-10 w-10 place-items-center rounded-2xl bg-blue-100 text-xl text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">
                        <i class="bi bi-bell"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white">Notifikasi Smartphone</h3>
                        <p class="text-[11px] font-medium text-slate-600 dark:text-slate-300">PWA Web Push Notification</p>
                    </div>
                </div>
                <button type="button" onclick="closeNotificationModal()" class="grid h-8 w-8 place-items-center rounded-lg text-slate-600 dark:text-slate-400 hover:bg-slate-100 hover:text-slate-900 dark:hover:bg-slate-800 dark:hover:text-white">
                    <i class="bi bi-x-lg text-sm"></i>
                </button>
            </div>

            <div class="space-y-2 rounded-2xl border border-slate-200 bg-slate-50 p-3.5 dark:border-slate-700 dark:bg-slate-800/80">
                <div class="flex items-center justify-between text-xs">
                    <span class="font-medium text-slate-600 dark:text-slate-300">Status di HP ini:</span>
                    <span id="pushStatusBadge" class="rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-300">
                        Memeriksa...
                    </span>
                </div>
                <p id="pushStatusDescription" class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                    Notifikasi web push memungkinkan pesan siaran kampus, izin, dan peringatan darurat masuk langsung ke layar smartphone Anda.
                </p>
            </div>

            <div class="space-y-2 pt-1">
                <button type="button" id="btnSubscribePush" onclick="handleSubscribePush()" class="flex w-full items-center justify-center gap-2 rounded-xl btn-primary py-2.5 px-4 text-xs font-semibold text-white transition hover:btn-primary">
                    <i class="bi bi-bell"></i>
                    <span>Aktifkan Notifikasi di HP Ini</span>
                </button>
                <button type="button" id="btnTestPush" onclick="handleSendTestPush()" class="flex w-full items-center justify-center gap-2 rounded-xl btn-primary py-2.5 px-4 text-xs font-semibold text-white transition hover:btn-primary">
                    <i class="bi bi-send-check"></i>
                    <span>Kirim Notifikasi Uji Coba Sekarang</span>
                </button>
            </div>

            <div id="pushFeedbackBox" class="hidden items-start gap-2 rounded-xl p-3 text-xs"></div>

            <div class="space-y-1 border-t border-slate-100 pt-3 text-[11px] text-slate-600 dark:text-slate-300 dark:border-slate-800">
                <div class="font-semibold text-slate-700 dark:text-slate-300">Petunjuk Khusus Smartphone:</div>
                <ul class="list-disc space-y-0.5 pl-4">
                    <li><strong>Android (Chrome):</strong> Tekan "Aktifkan" lalu pilih <em>"Izinkan" (Allow)</em> saat pop-up browser muncul.</li>
                    <li><strong>iPhone / iOS:</strong> Wajib pasang aplikasi lewat menu <em>Share → Add to Home Screen</em> terlebih dahulu (syarat resmi iOS 16.4+).</li>
                </ul>
            </div>
        </div>
    </div>

    <div id="devNoticeModal" class="fixed inset-0 z-50 hidden items-end justify-center bg-ink-950/70 p-4 backdrop-blur-sm sm:items-center">
        <div class="w-full max-w-sm space-y-4 rounded-3xl border border-slate-200 bg-white p-6 text-center shadow-2xl dark:border-slate-800 dark:bg-slate-900 sm:p-7">
            <div class="mx-auto grid h-16 w-16 place-items-center rounded-full border border-blue-200 bg-blue-50 text-3xl text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/20 dark:text-blue-300">
                <i class="bi bi-info-circle"></i>
            </div>
            <div class="space-y-1.5">
                <h3 class="font-display text-2xl text-slate-900 dark:text-white">Modul Kurikulum</h3>
                <p class="pt-1 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                    Fitur ini <strong class="text-slate-900 dark:text-white">masih dalam pengembangan</strong>.
                </p>
            </div>
            <button type="button" onclick="closeDevelopmentNotice()" class="w-full rounded-xl btn-primary py-2.5 px-4 text-xs font-semibold text-white transition hover:btn-primary">
                Mengerti & Tutup
            </button>
        </div>
    </div>

    <script nonce="{{ $cspNonce ?? '' }}">
        function toggleTheme() {
            if (document.documentElement.classList.contains('dark')) {
                document.documentElement.classList.remove('dark');
                localStorage.theme = 'light';
            } else {
                document.documentElement.classList.add('dark');
                localStorage.theme = 'dark';
            }
        }

        function isDesktopNav() {
            return window.matchMedia('(min-width: 1024px)').matches;
        }

        function toggleNavDrawer() {
            const drawer = document.getElementById('navDrawer');
            const backdrop = document.getElementById('navDrawerBackdrop');
            if (!drawer || !backdrop || isDesktopNav()) return;

            const isClosed = drawer.classList.contains('-translate-x-full');
            if (isClosed) {
                drawer.classList.remove('-translate-x-full');
                backdrop.classList.remove('opacity-0', 'pointer-events-none');
                backdrop.classList.add('opacity-100');
            } else {
                closeNavDrawer();
            }
        }

        function closeNavDrawer() {
            const drawer = document.getElementById('navDrawer');
            const backdrop = document.getElementById('navDrawerBackdrop');
            if (!drawer || !backdrop || isDesktopNav()) return;
            drawer.classList.add('-translate-x-full');
            backdrop.classList.add('opacity-0', 'pointer-events-none');
            backdrop.classList.remove('opacity-100');
        }

        function showDevelopmentNotice() {
            const modal = document.getElementById('devNoticeModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
            closeNavDrawer();
        }

        function closeDevelopmentNotice() {
            const modal = document.getElementById('devNoticeModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function openNotificationModal() {
            const modal = document.getElementById('pushNotificationModal');
            if (modal) {
                modal.classList.remove('hidden');
                modal.classList.add('flex');
            }
            checkNotificationStatus();
            closeNavDrawer();
        }

        function closeNotificationModal() {
            const modal = document.getElementById('pushNotificationModal');
            if (modal) {
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            }
        }

        function urlBase64ToUint8Array(base64String) {
            const padding = '='.repeat((4 - base64String.length % 4) % 4);
            const base64 = (base64String + padding).replace(/\-/g, '+').replace(/_/g, '/');
            const rawData = window.atob(base64);
            const outputArray = new Uint8Array(rawData.length);
            for (let i = 0; i < rawData.length; ++i) {
                outputArray[i] = rawData.charCodeAt(i);
            }
            return outputArray;
        }

        function nativePush() {
            const cap = window.Capacitor;
            if (!cap || !cap.isNativePlatform || !cap.isNativePlatform()) return null;
            return (cap.Plugins && cap.Plugins.PushNotifications) || null;
        }

        async function checkNotificationStatus() {
            const nPN = nativePush();
            if (nPN) {
                const nb = document.getElementById('pushStatusBadge');
                const nd = document.getElementById('pushStatusDescription');
                const ndot = document.getElementById('pushHeaderDot');
                const ntag = document.getElementById('drawerPushTag');
                let st = 'prompt';
                try { st = (await nPN.checkPermissions()).receive; } catch (e) {}
                if (st === 'granted') {
                    if (nb) { nb.textContent = 'Aktif & Terhubung'; nb.className = 'rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-emerald-800'; }
                    if (nd) nd.textContent = 'Aplikasi siap menerima notifikasi instan dari kampus.';
                    if (ndot) ndot.classList.remove('hidden');
                    if (ntag) ntag.textContent = 'Aktif';
                } else if (st === 'denied') {
                    if (nb) { nb.textContent = 'Diblokir'; nb.className = 'rounded-full border border-rose-200 bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-rose-800'; }
                    if (nd) nd.textContent = 'Izin notifikasi ditolak. Buka Setelan Android > Aplikasi > SIAP PL > Notifikasi, lalu izinkan.';
                    if (ndot) ndot.classList.add('hidden');
                } else {
                    if (nb) { nb.textContent = 'Belum Aktif'; nb.className = 'rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-amber-800'; }
                    if (nd) nd.textContent = 'Ketuk tombol di bawah untuk mengaktifkan notifikasi di aplikasi ini.';
                    if (ndot) ndot.classList.add('hidden');
                }
                const nbtn = document.getElementById('btnSubscribePush');
                if (nbtn) nbtn.disabled = false;
                return;
            }
            const badge = document.getElementById('pushStatusBadge');
            const desc = document.getElementById('pushStatusDescription');
            const dot = document.getElementById('pushHeaderDot');
            const drawerTag = document.getElementById('drawerPushTag');
            const btnSubscribe = document.getElementById('btnSubscribePush');

            if (!('Notification' in window) || !('serviceWorker' in navigator)) {
                if (badge) {
                    badge.textContent = 'Tidak Didukung';
                    badge.className = 'rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-slate-600';
                }
                if (desc) desc.textContent = 'Browser ini tidak mendukung Web Push Notification.';
                if (btnSubscribe) btnSubscribe.disabled = true;
                return;
            }

            if (Notification.permission === 'granted') {
                if (badge) {
                    badge.textContent = 'Aktif & Terhubung';
                    badge.className = 'rounded-full border border-emerald-200 bg-emerald-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/20 dark:text-emerald-300';
                }
                if (desc) desc.textContent = 'Smartphone Anda sudah siap menerima notifikasi instan dari kampus Pangudi Luhur.';
                if (dot) dot.classList.remove('hidden');
                if (drawerTag) {
                    drawerTag.textContent = 'Aktif';
                    drawerTag.className = 'rounded-full bg-emerald-500/20 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-300';
                }
                if (btnSubscribe) {
                    btnSubscribe.innerHTML = '<i class="bi bi-arrow-repeat"></i><span>Sinkronkan Ulang Perangkat Ini</span>';
                    btnSubscribe.className = 'flex w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-slate-100 py-2.5 px-4 text-xs font-semibold text-slate-800 transition hover:bg-slate-200 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200';
                }
            } else if (Notification.permission === 'denied') {
                if (badge) {
                    badge.textContent = 'Diblokir';
                    badge.className = 'rounded-full border border-rose-200 bg-rose-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-300';
                }
                if (desc) desc.textContent = 'Izin notifikasi diblokir pada browser HP ini. Buka ikon gembok/setelan situs di browser untuk mengizinkan notifikasi.';
                if (dot) dot.classList.add('hidden');
            } else {
                if (badge) {
                    badge.textContent = 'Belum Aktif';
                    badge.className = 'rounded-full border border-amber-200 bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold uppercase text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-300';
                }
                if (desc) desc.textContent = 'Ketuk tombol di bawah untuk mengaktifkan notifikasi di smartphone ini.';
                if (dot) dot.classList.add('hidden');
            }
        }

        async function handleSubscribePush() {
            const feedback = document.getElementById('pushFeedbackBox');
            const btn = document.getElementById('btnSubscribePush');
            if (feedback) feedback.classList.add('hidden');

            const nPN = nativePush();
            if (nPN) {
                try {
                    if (btn) btn.disabled = true;
                    const r = await nPN.requestPermissions();
                    if (r.receive === 'granted') {
                        await nPN.register();
                    }
                    if (feedback) {
                        const ok = r.receive === 'granted';
                        feedback.className = ok
                            ? 'flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800'
                            : 'flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700';
                        feedback.innerHTML = ok ? '<i class="bi bi-check-circle-fill"></i><span>Perangkat terdaftar untuk notifikasi.</span>' : '<i class="bi bi-x-circle-fill"></i><span>Izin notifikasi ditolak.</span>';
                        feedback.classList.remove('hidden');
                    }
                    checkNotificationStatus();
                } catch (err) {
                    if (feedback) {
                        feedback.className = 'flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700';
                        feedback.innerHTML = '<span>Gagal mendaftarkan notifikasi: ' + (err.message || err) + '</span>';
                        feedback.classList.remove('hidden');
                    }
                } finally {
                    if (btn) btn.disabled = false;
                }
                return;
            }

            if (!('serviceWorker' in navigator) || !('PushManager' in window)) {
                alert('Browser ini tidak mendukung Push Notification.');
                return;
            }

            try {
                if (btn) btn.disabled = true;
                const permission = await Notification.requestPermission();
                if (permission !== 'granted') {
                    if (feedback) {
                        feedback.className = 'flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300';
                        feedback.innerHTML = '<i class="bi bi-x-circle-fill"></i><span>Izin notifikasi ditolak oleh pengguna.</span>';
                        feedback.classList.remove('hidden');
                    }
                    checkNotificationStatus();
                    if (btn) btn.disabled = false;
                    return;
                }

                const registration = await navigator.serviceWorker.ready;
                const keyRes = await fetch('{{ route("push.key") }}');
                const keyData = await keyRes.json();
                const convertedKey = urlBase64ToUint8Array(keyData.publicKey);

                let subscription = await registration.pushManager.getSubscription();
                if (subscription) {
                    await subscription.unsubscribe();
                }

                subscription = await registration.pushManager.subscribe({
                    userVisibleOnly: true,
                    applicationServerKey: convertedKey
                });

                const subJson = subscription.toJSON();
                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                await fetch('{{ route("push.subscribe") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify(subJson)
                });

                if (feedback) {
                    feedback.className = 'flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300';
                    feedback.innerHTML = '<i class="bi bi-check-circle-fill"></i><span>Smartphone Anda berhasil didaftarkan untuk menerima notifikasi!</span>';
                    feedback.classList.remove('hidden');
                }
                checkNotificationStatus();
            } catch (err) {
                console.error('Push registration error:', err);
                if (feedback) {
                    feedback.className = 'flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300';
                    feedback.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i><span>Gagal mendaftarkan notifikasi: ' + (err.message || 'Kesalahan jaringan') + '</span>';
                    feedback.classList.remove('hidden');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        }

        async function handleSendTestPush() {
            const feedback = document.getElementById('pushFeedbackBox');
            const btn = document.getElementById('btnTestPush');
            if (feedback) feedback.classList.add('hidden');

            try {
                if (btn) btn.disabled = true;
                const isNative = !!nativePush();
                if (isNative) {
                    if ((await nativePush().checkPermissions()).receive !== 'granted') {
                        await handleSubscribePush();
                    }
                } else if (Notification.permission !== 'granted') {
                    await handleSubscribePush();
                }

                const csrfToken = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                const res = await fetch('{{ route("push.test") }}', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json'
                    },
                    body: JSON.stringify({
                        title: 'SIAP PL Deltamas (Uji Coba)',
                        body: 'Pemberitahuan berhasil masuk ke smartphone Anda pada ' + new Date().toLocaleTimeString('id-ID') + ' WIB.',
                        url: '{{ route("dashboard") }}'
                    })
                });

                const data = await res.json();

                if (data.success && data.sent > 0) {
                    if (feedback) {
                        feedback.className = 'flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300';
                        feedback.innerHTML = '<i class="bi bi-check-circle-fill"></i><span>Notifikasi uji coba terkirim! Cek status bar atau layar kunci smartphone Anda.</span>';
                        feedback.classList.remove('hidden');
                    }
                } else {
                    if (!isNative && Notification.permission === 'granted') {
                        const reg = await navigator.serviceWorker.ready;
                        reg.showNotification('SIAP PL Deltamas (Lokal)', {
                            body: 'Notifikasi instan aktif di browser smartphone Anda.',
                            icon: '/icons/icon-192x192.png',
                            badge: '/icons/icon-192x192.png',
                            vibrate: [200, 100, 200]
                        });
                    }
                    if (feedback) {
                        feedback.className = 'flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-xs text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300';
                        feedback.innerHTML = '<i class="bi bi-info-circle-fill"></i><span>' + (data.message || 'Notifikasi lokal dipicu langsung di browser.') + '</span>';
                        feedback.classList.remove('hidden');
                    }
                }
            } catch (err) {
                console.error('Send test push error:', err);
                if (feedback) {
                    feedback.className = 'flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300';
                    feedback.innerHTML = '<i class="bi bi-exclamation-triangle-fill"></i><span>Gagal mengirim notifikasi: ' + err.message + '</span>';
                    feedback.classList.remove('hidden');
                }
            } finally {
                if (btn) btn.disabled = false;
            }
        }


        // Push native (FCM) saat berjalan di dalam APK Capacitor
        (function () {
            const cap = window.Capacitor;
            if (!cap || !cap.isNativePlatform || !cap.isNativePlatform()) return;
            const PN = cap.Plugins && cap.Plugins.PushNotifications;
            if (!PN) return;
            @auth
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
            PN.addListener('registration', function (t) {
                fetch('{{ route("push.fcm") }}', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                    body: JSON.stringify({token: t.value})
                }).catch(function () {});
            });
            PN.addListener('pushNotificationReceived', function (n) {
                const d = document.createElement('div');
                d.style.cssText = 'position:fixed;top:12px;left:12px;right:12px;z-index:99999;background:#1e3a8a;color:#fff;padding:12px 14px;border-radius:14px;box-shadow:0 8px 24px rgba(0,0,0,.35);font-size:13px';
                const t = document.createElement('div'); t.style.fontWeight = '700'; t.textContent = n.title || 'SIAP PL';
                const bd = document.createElement('div'); bd.textContent = n.body || '';
                d.appendChild(t); d.appendChild(bd);
                d.onclick = function () { const u = n.data && n.data.url; if (u) window.location.href = u; else d.remove(); };
                document.body.appendChild(d);
                setTimeout(function () { d.remove(); }, 6000);
            });
            PN.addListener('pushNotificationActionPerformed', function (a) {
                const u = a.notification && a.notification.data && a.notification.data.url;
                if (u) window.location.href = u;
            });
            PN.requestPermissions().then(function (r) {
                if (r.receive === 'granted') PN.register();
                if (typeof checkNotificationStatus === 'function') checkNotificationStatus();
            });
            @endauth
        })();

        // Alarm darurat panic button: sirine + layar merah sampai dikonfirmasi
        @auth
        (function () {
            let ctx = null, osc = null, sirenTimer = null, vibTimer = null, showing = null;
            const csrf = document.querySelector('meta[name="csrf-token"]').getAttribute('content');

            function startSiren() {
                try {
                    ctx = ctx || new (window.AudioContext || window.webkitAudioContext)();
                    if (ctx.state === 'suspended') ctx.resume();
                    osc = ctx.createOscillator();
                    const gain = ctx.createGain();
                    osc.type = 'sawtooth'; gain.gain.value = 0.9;
                    osc.frequency.value = 640;
                    osc.connect(gain); gain.connect(ctx.destination); osc.start();
                    let hi = false;
                    sirenTimer = setInterval(function () {
                        hi = !hi; osc.frequency.setValueAtTime(hi ? 960 : 640, ctx.currentTime);
                    }, 450);
                } catch (e) {}
                if (navigator.vibrate) { navigator.vibrate([600, 200, 600, 200, 600]); vibTimer = setInterval(function () { navigator.vibrate([600, 200, 600, 200, 600]); }, 2500); }
            }
            function stopSiren() {
                try { if (osc) { osc.stop(); osc.disconnect(); } } catch (e) {}
                osc = null; clearInterval(sirenTimer); clearInterval(vibTimer);
                if (navigator.vibrate) navigator.vibrate(0);
            }
            function hideAlarm() {
                stopSiren(); showing = null;
                try { const PA = window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.PanicAlarm; if (PA) PA.stop(); } catch (e) {}
                ['panicOverlay', 'panicStyle'].forEach(function (i) { const e = document.getElementById(i); if (e) e.remove(); });
            }
            function showAlarm(a) {
                if (showing === a.id) return;
                hideAlarm();
                showing = a.id;
                const d = document.createElement('div');
                d.id = 'panicOverlay';
                d.style.cssText = 'position:fixed;inset:0;z-index:2147483647;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:14px;padding:24px;text-align:center;color:#fff;background:#b91c1c;animation:panicFlash .7s infinite alternate';
                const st = document.createElement('style');
                st.id = 'panicStyle';
                st.textContent = '@@keyframes panicFlash{from{background:#7f1d1d}to{background:#ef4444}}';
                document.head.appendChild(st);
                const mk = function (css, txt) { const e = document.createElement('div'); e.style.cssText = css; e.textContent = txt; return e; };
                d.appendChild(mk('font-size:64px;line-height:1', '\u26A0'));
                d.appendChild(mk('font-size:26px;font-weight:900;letter-spacing:.05em', 'DARURAT - PANIC BUTTON'));
                d.appendChild(mk('font-size:18px;font-weight:700', (a.trigger_name || '') + ' meminta bantuan'));
                d.appendChild(mk('font-size:14px;opacity:.95', 'Lokasi: ' + (a.location_text || '-')));
                d.appendChild(mk('font-size:13px;opacity:.9', a.note || ''));
                const b = document.createElement('button');
                b.style.cssText = 'margin-top:12px;padding:16px 28px;border:0;border-radius:16px;background:#fff;color:#b91c1c;font-size:17px;font-weight:900';
                b.textContent = 'KONFIRMASI - SAYA MENERIMA';
                b.onclick = function () {
                    b.disabled = true;
                    fetch('/operational/panic/' + a.id + '/ack', { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, credentials: 'same-origin' })
                        .then(function () { hideAlarm(); poll(); })
                        .catch(function () { b.disabled = false; });
                };
                d.appendChild(b);
                document.body.appendChild(d);
                startSiren();
            }
            function poll() {
                fetch('/operational/panic/active', { headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (j) {
                        if (!j) return;
                        if (j.alerts && j.alerts.length) showAlarm(j.alerts[0]); else { if (showing) hideAlarm(); else { try { const PA = window.Capacitor && window.Capacitor.Plugins && window.Capacitor.Plugins.PanicAlarm; if (PA) PA.stop(); } catch (e) {} } }
                    }).catch(function () {});
            }
            poll();
            setInterval(poll, 5000);
            document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
            document.addEventListener('click', function () { if (ctx && ctx.state === 'suspended') ctx.resume(); }, { once: true });

            const PN = nativePush();
            if (PN) {
                if (PN.createChannel) PN.createChannel({ id: 'panic_alarm', name: 'Alarm Darurat', description: 'Panic button', importance: 5, visibility: 1, vibration: true, lights: true }).catch(function () {});
                PN.addListener('pushNotificationReceived', function () { poll(); });
                PN.addListener('pushNotificationActionPerformed', function () { poll(); });
            }
        })();
        @endauth

        window.addEventListener('load', () => { if (nativePush()) checkNotificationStatus(); });

        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').then(() => {
                    checkNotificationStatus();
                }).catch(() => {});
            });
        }
    </script>
</body>
</html>
