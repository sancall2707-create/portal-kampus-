<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <title>Masuk — SIAP PL Deltamas</title>
    @include('partials.design-head')
    <script nonce="{{ $cspNonce ?? '' }}">
        // Login ikut tema tersimpan; belum pernah diatur = terang.
        (function () {
            var dark = localStorage.getItem('theme') === 'dark';
            document.documentElement.classList.toggle('dark', dark);
            var m = document.querySelector('meta[name=theme-color]');
            if (m) m.content = dark ? '#0b1530' : '#d6e5f8';
        })();
    </script>
    <style>
        html { background: #ffffff; min-height: 100%; }
        html.dark { background: #111b2f; color-scheme: dark; }
        body.login-bg { background: linear-gradient(180deg,#d6e5f8 0%,#eef4fc 55%,#ffffff 100%) fixed; }
        .dark body.login-bg { background: linear-gradient(180deg,#0b1530 0%,#0f1d3d 55%,#111b2f 100%) fixed; }
    </style>
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#d6e5f8">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SIAP PL">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
</head>
<body class="login-bg min-h-screen text-slate-800 antialiased dark:text-slate-100">
    <main class="mx-auto flex min-h-screen w-full max-w-md flex-col justify-center px-4 py-8" style="padding-top:max(2rem,env(safe-area-inset-top));padding-bottom:max(2rem,env(safe-area-inset-bottom))">
        <div class="rounded-[20px] border border-white/80 bg-white px-6 pb-7 pt-8 shadow-[0_8px_28px_rgba(30,70,140,0.14)] dark:border-white/10 dark:bg-[#111b2f] dark:shadow-[0_10px_30px_rgba(0,0,0,0.5)]">
            <div class="text-center">
                <span class="mx-auto grid h-[88px] w-[88px] place-items-center rounded-full bg-white p-1 ring-1 ring-blue-100 dark:ring-white/15">
                    <img src="{{ asset('images/logo-pangudi-luhur.png') }}" alt="Logo Pangudi Luhur" class="h-full w-full rounded-full object-contain">
                </span>
                <h1 class="mt-4 text-[22px] font-extrabold leading-tight text-[#0f3e94] dark:text-white">SIAP PL</h1>
                <p class="mt-0.5 text-[13px] font-bold uppercase tracking-[0.3em] text-[#2455ae] dark:text-blue-300">Deltamas</p>
                <p class="mt-2.5 text-[13px] italic text-slate-600 dark:text-slate-300">Satu pintu untuk staf, guru, dan pimpinan</p>
                <p class="mt-1 text-[10.5px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">Sistem Informasi &amp; Administrasi Pegawai</p>
            </div>

            @if ($errors->any())
                <div class="mt-5 flex items-start gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700" role="alert">
                    <i class="bi bi-exclamation-triangle-fill mt-0.5 shrink-0"></i>
                    <div>
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            @endif

            <form action="{{ route('login.post') }}" method="POST" class="mt-6" onsubmit="this.querySelector('button[type=submit]').classList.add('btn-loading')">
                @csrf
                <label for="login" class="mb-2 block text-sm font-semibold text-slate-900 dark:text-slate-100">Kode Akun Pegawai / Email</label>
                <input type="text" id="login" name="login" value="{{ old('login') }}" placeholder="Masukkan Kode Akun atau email Anda" required autofocus autocomplete="username" class="h-11 w-full rounded-xl border border-[#dce3ee] bg-white px-4 dark:border-slate-600 dark:bg-slate-900/80 dark:text-white dark:placeholder-slate-400 text-sm text-slate-900 placeholder-slate-500">

                <label for="password" class="mb-2 mt-4 block text-sm font-semibold text-slate-900 dark:text-slate-100">Kata Sandi</label>
                <div class="relative">
                    <input type="password" id="password" name="password" placeholder="Masukkan kata sandi Anda" required autocomplete="current-password" class="h-11 w-full rounded-xl border border-[#dce3ee] bg-white px-4 dark:border-slate-600 dark:bg-slate-900/80 dark:text-white dark:placeholder-slate-400 pr-12 text-sm text-slate-900 placeholder-slate-500">
                    <button type="button" onclick="togglePassword()" class="absolute right-0 top-0 grid h-11 w-12 place-items-center text-base text-slate-600 dark:text-slate-300" aria-label="Tampilkan sandi">
                        <i id="eyeIcon" class="bi bi-eye"></i>
                    </button>
                </div>

                <label class="mt-4 flex min-h-11 cursor-pointer select-none items-center gap-2.5 text-[13px] text-slate-700 dark:text-slate-300">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-slate-300 accent-[#1350b8]">
                    <span>Ingat saya di perangkat ini</span>
                </label>

                <button type="submit" class="mt-3 inline-flex h-11 w-full items-center justify-center rounded-xl text-sm font-bold tracking-[0.12em] text-white shadow-[0_4px_12px_rgba(19,80,184,0.35)] transition active:scale-[.98]" style="background:linear-gradient(180deg,#1d63d6,#1350b8);border-radius:0.75rem">LOGIN</button>
            </form>

            @if (app()->environment('local', 'testing'))
                <details class="mt-5 rounded-xl border border-dashed border-blue-200 bg-blue-50/50 dark:border-white/15 dark:bg-white/5 px-3 py-2">
                    <summary class="flex min-h-9 cursor-pointer list-none items-center justify-between text-xs font-semibold text-[#1f4aa8] dark:text-blue-300">
                        <span>Akun uji (hanya mode lokal)</span>
                        <i class="bi bi-chevron-down text-[10px]"></i>
                    </summary>
                    <div class="mt-1 grid grid-cols-2 gap-2 pb-1 text-xs">
                        @foreach ([['PL0001','Koordinator'],['PL1002','Kepsek SD'],['PL2002','Guru Multi-Unit'],['PL4001','Satpam Gerbang']] as [$nip, $role])
                            <button type="button" onclick="fillTest('{{ $nip }}', 'password123')" class="flex min-h-11 flex-col items-start justify-center rounded-xl border border-blue-100 bg-white px-3 dark:border-white/10 dark:bg-slate-900/70 py-1.5 text-left active:scale-[.98]" style="border-radius:0.75rem">
                                <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $role }}</span>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $nip }}</span>
                            </button>
                        @endforeach
                    </div>
                </details>
            @endif

            <p class="mt-6 text-center text-[11px] leading-relaxed text-slate-600 dark:text-slate-300">
                Akun dikelola oleh Tata Usaha kampus. Lupa sandi? Hubungi Tata Usaha.<br>
                Yayasan Pangudi Luhur — Kampus Deltamas
            </p>
        </div>
    </main>

    <script nonce="{{ $cspNonce ?? '' }}">
        function fillTest(nip, pwd) {
            document.getElementById('login').value = nip;
            document.getElementById('password').value = pwd;
        }
        function togglePassword() {
            const pwd = document.getElementById('password');
            const icon = document.getElementById('eyeIcon');
            if (pwd.type === 'password') {
                pwd.type = 'text';
                icon.className = 'bi bi-eye-slash';
            } else {
                pwd.type = 'password';
                icon.className = 'bi bi-eye';
            }
        }
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
