<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Sapaan Koordinator — SIAP PL Deltamas</title>
    @include('partials.design-head')
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#102433">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="SIAP PL">
    <link rel="apple-touch-icon" href="/icons/apple-touch-icon.png">
</head>
<body class="flex min-h-screen flex-col bg-slate-50 text-slate-800 antialiased selection:bg-blue-800 selection:text-white dark:bg-slate-950 dark:text-slate-100">
    <header class="border-b border-slate-200 bg-white/100 backdrop-blur dark:border-slate-800 dark:bg-slate-950/80">
        <div class="mx-auto flex h-14 max-w-3xl items-center justify-between gap-2 px-4">
            <div class="flex min-w-0 items-center gap-2.5">
                <span class="grid h-9 w-9 shrink-0 place-items-center rounded-full bg-white p-0.5 ring-1 ring-slate-200 dark:ring-white/20">
                    <img src="{{ asset('images/logo-pangudi-luhur.png') }}" alt="Logo PL Deltamas" class="h-full w-full rounded-full object-contain" />
                </span>
                <span class="truncate text-sm font-semibold text-slate-900 dark:text-white">SIAP PL</span>
                
            </div>
            <div class="flex items-center gap-3">
                <button type="button" onclick="toggleTheme()" class="grid h-10 w-10 place-items-center rounded-full border border-slate-200 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200" title="Ganti Tema">
                    <i class="bi bi-sun-fill hidden text-amber-500 dark:inline"></i>
                    <i class="bi bi-moon-stars-fill inline dark:hidden"></i>
                </button>
                <span class="hidden font-mono text-xs text-slate-600 dark:text-slate-300 sm:block">{{ now()->translatedFormat('l, d F Y') }}</span>
            </div>
        </div>
    </header>

    <main class="flex flex-1 items-start justify-center px-4 pt-5 pb-8 sm:items-center sm:py-8">
        <article class="w-full max-w-2xl space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-8">
            @if($greeting)
            <div class="flex items-center gap-4 border-b border-slate-100 pb-4 dark:border-white/5">
                <div class="relative">
                    <div class="bg-brand grid h-14 w-14 place-items-center rounded-2xl text-lg font-bold uppercase">
                        {{ substr($author->name ?? 'Br', 0, 2) }}
                    </div>
                    <span class="absolute -bottom-1 -right-1 h-4 w-4 rounded-full border-2 border-white bg-emerald-500 dark:border-slate-900" title="Online"></span>
                </div>
                <div class="min-w-0">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:text-blue-300">Pesan dari Pimpinan Kampus</p>
                    <h1 class="font-display text-lg leading-tight text-slate-900 dark:text-white sm:text-2xl">{{ $author->name ?? 'Koordinator Sekolah' }}</h1>
                    <p class="text-[11px] leading-snug text-slate-500 dark:text-slate-400">{{ $author->job_title ?? 'Koordinator Kampus Pangudi Luhur Deltamas' }}</p>
                </div>
            </div>

            @if($greeting)
            <div class="space-y-3">
                <h2 class="font-display text-xl leading-snug text-slate-900 dark:text-white sm:text-3xl">{{ $greeting->title }}</h2>
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-[15px] leading-relaxed text-slate-700 dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200 whitespace-pre-line">
                    {{ $greeting->message }}
                </div>
            </div>

            @endif

            @if($highlights->isNotEmpty())
                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            <i class="bi bi-info-circle-fill text-amber-500"></i>
                            <span>Info Penting Hari Ini</span>
                        </span>
                        <span class="font-mono text-[10px] text-slate-600 dark:text-slate-400">{{ $highlights->count() }} poin</span>
                    </div>
                    <div class="space-y-2">
                        @foreach($highlights as $h)
                            <div class="flex items-start gap-3 rounded-xl border p-3.5 {{ $h->is_urgent ? 'border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10' : 'border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-slate-900/60' }}">
                                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full {{ $h->is_urgent ? 'bg-rose-500' : 'bg-blue-600' }}"></span>
                                <div class="min-w-0 flex-1 space-y-0.5">
                                    <div class="flex flex-wrap items-center gap-2 text-[13px] font-bold {{ $h->is_urgent ? 'text-rose-700 dark:text-rose-300' : 'text-slate-900 dark:text-white' }}">
                                        <span>{{ $h->title }}</span>
                                        @if($h->is_urgent)
                                            <span class="rounded border border-rose-200 bg-rose-100 px-1.5 py-0.5 text-[9px] font-bold uppercase text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-300">PENTING</span>
                                        @endif
                                    </div>
                                    @if($h->detail)
                                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $h->detail }}</p>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @else
                <div class="space-y-1 border-b border-slate-100 pb-4 dark:border-white/5">
                    <p class="text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:text-blue-300">Selamat datang</p>
                    <h1 class="font-display text-xl text-slate-900 dark:text-white">{{ explode(' ', trim($user->name))[0] }}, ini info terbaru untukmu</h1>
                </div>
            @endif

            @if($urgent->isNotEmpty() || ! empty($groups))
                <div class="flex items-center gap-3 pt-2">
                    <span class="h-px flex-1 bg-slate-200 dark:bg-white/10"></span>
                    <span class="text-[10px] font-bold uppercase tracking-widest text-slate-500 dark:text-slate-400">Pengumuman</span>
                    <span class="h-px flex-1 bg-slate-200 dark:bg-white/10"></span>
                </div>
            @endif

            @if($urgent->isNotEmpty())
                <section class="space-y-2">
                    <span class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-rose-700 dark:text-rose-300">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span>Pengumuman Penting</span>
                    </span>
                    @foreach($urgent as $a)
                        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 dark:border-rose-500/30 dark:bg-rose-500/10">
                            <p class="text-[13px] leading-relaxed text-slate-800 dark:text-slate-100">{{ $a->body }}</p>
                            <p class="mt-1.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $a->unit_code ? 'Unit '.$a->unit_code : 'Seluruh Kampus' }} · {{ $a->sender_name }} · {{ \Carbon\Carbon::parse($a->publish_at)->diffForHumans() }}</p>
                        </div>
                    @endforeach
                </section>
            @endif

            @foreach($groups as $label => $rows)
                <section class="space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-1.5 text-[11px] font-bold uppercase tracking-wide text-slate-600 dark:text-slate-300">
                            <i class="bi {{ $label === 'Seluruh Kampus' ? 'bi-building' : 'bi-megaphone-fill' }} text-blue-600 dark:text-blue-300"></i>
                            <span>Pengumuman {{ $label }}</span>
                        </span>
                        <span class="font-mono text-[10px] text-slate-500 dark:text-slate-400">{{ $rows->count() }}</span>
                    </div>
                    @foreach($rows as $a)
                        <div class="rounded-xl border p-3.5 {{ $a->is_urgent ? 'border-rose-200 bg-rose-50 dark:border-rose-500/30 dark:bg-rose-500/10' : 'border-slate-200 bg-slate-50 dark:border-white/10 dark:bg-slate-900/60' }}">
                            @if($a->is_urgent)
                                <span class="mb-1 inline-block rounded border border-rose-200 bg-rose-100 px-1.5 py-0.5 text-[9px] font-bold uppercase text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-300">Penting</span>
                            @endif
                            <p class="text-[13px] leading-relaxed text-slate-800 dark:text-slate-100">{{ $a->body }}</p>
                            <p class="mt-1.5 text-[10px] text-slate-500 dark:text-slate-400">{{ $a->sender_name }} · {{ \Carbon\Carbon::parse($a->publish_at)->diffForHumans() }}</p>
                        </div>
                    @endforeach
                </section>
            @endforeach

            @if(auth()->user()->hasRole('koordinator') && auth()->user()->can('greeting.manage'))
                <a href="{{ route('greeting.create') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-700 dark:text-blue-300"><i class="bi bi-pencil-square"></i> Buat / ganti sapaan</a>
            @endif

            <form action="{{ route('greeting.acknowledge') }}" method="POST" class="pt-1">
                @csrf
                <input type="hidden" name="greeting_id" value="{{ $greeting->id ?? '' }}">
                @foreach($announcementIds as $aid)<input type="hidden" name="announcement_ids[]" value="{{ $aid }}">@endforeach
                <button type="submit" class="group bg-brand shadow-brand inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl text-sm font-bold transition active:scale-[.98]">
                    <span>{{ $greeting->cta_label ?? 'Masuk Beranda Kampus' }}</span>
                    <i class="bi bi-arrow-right font-bold transition group-hover:translate-x-1"></i>
                </button>
                <p class="mt-2.5 text-center text-[11px] text-slate-600 dark:text-slate-400">
                    Menekan tombol ini mencatat konfirmasi keterbacaan ke sistem.
                </p>
            </form>
        </article>
    </main>

    <footer class="border-t border-slate-200 py-3 text-center text-xs text-slate-600 dark:text-slate-300 dark:border-slate-800">
        &copy; 2026 Yayasan Pangudi Luhur Kota Deltamas · SIAP PL Deltamas
    </footer>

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
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js').catch(() => {});
            });
        }
    </script>
</body>
</html>
