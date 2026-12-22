@extends('layouts.app')

@section('title', 'Beranda — SIAP PL Deltamas')

@section('content')
@php
    $needAttention = $stats['unread_announcements'] + $stats['unread_messages'] + $stats['pending_leaves'];
    $nextAgenda = $upcomingAgendas->first();
    $hour = (int) now()->format('H');
    $greeting = $hour < 11 ? 'Selamat pagi' : ($hour < 15 ? 'Selamat siang' : ($hour < 18 ? 'Selamat sore' : 'Selamat malam'));
@endphp
<div class="mx-auto w-full max-w-6xl space-y-5 px-4 pt-5 pb-8 sm:px-6 lg:px-8 lg:pt-8">

    {{-- Panic button: hanya peran dengan izin panic.trigger (satpam) --}}
    @can('panic.trigger')
        <form action="{{ route('operational.panic') }}" method="POST"
              onsubmit="return confirm('DARURAT: Kirim sinyal PANIC BUTTON ke seluruh pimpinan kampus sekarang?')">
            @csrf
            <button type="submit" class="flex w-full items-center gap-4 rounded-[1.75rem] bg-rose-600 p-4 text-left text-white shadow-lg shadow-rose-600/30 transition active:scale-[0.98] sm:p-5">
                <span class="grid h-14 w-14 shrink-0 place-items-center rounded-2xl bg-white/20 text-3xl"><i class="bi bi-exclamation-octagon-fill"></i></span>
                <span class="min-w-0 flex-1">
                    <b class="block text-base font-extrabold uppercase tracking-wide">Panic Button</b>
                    <small class="mt-0.5 block text-xs leading-snug text-white/90">Tekan saat darurat. Pimpinan langsung diberi tahu.</small>
                </span>
                <i class="bi bi-chevron-right text-lg text-white/80"></i>
            </button>
        </form>
    @endcan

    {{-- Ulang tahun hari ini (semua pegawai) --}}
    @if($birthdayToday->isNotEmpty())
        <section class="rounded-[1.75rem] bg-gradient-to-br from-amber-200 via-amber-300 to-yellow-400 p-4 text-amber-950 shadow-lg shadow-amber-500/25 dark:from-amber-400 dark:via-amber-500 dark:to-yellow-600 sm:p-5">
            <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wide text-amber-900/80">
                <i class="bi bi-balloon-heart-fill text-base"></i> Ulang tahun hari ini
            </div>
            <ul class="mt-3 space-y-2.5">
                @foreach($birthdayToday as $b)
                    @php $age = now()->year - $b->birth_date->year; @endphp
                    <li class="flex items-center gap-3 rounded-2xl bg-white/40 p-3">
                        @include('partials.avatar', ['u' => $b, 'size' => 'h-10 w-10 text-sm'])
                        <span class="min-w-0 flex-1">
                            <b class="block truncate text-sm">{{ $b->name }}@if($b->id === $user->id) (Anda)@endif</b>
                            <small class="block truncate text-xs text-amber-900/80">
                                {{ $b->units->pluck('code')->implode(' & ') ?: 'Kampus' }} · {{ $age }} tahun
                            </small>
                        </span>
                        <i class="bi bi-cake2-fill text-lg text-amber-900/80"></i>
                    </li>
                @endforeach
            </ul>
            <p class="mt-3 text-xs text-amber-900/80">
                @if($birthdayToday->contains('id', $user->id))
                    Selamat ulang tahun! Semoga sehat dan bahagia selalu.
                @else
                    Jangan lupa ucapkan selamat.
                @endif
            </p>
        </section>

        @if($birthdayToday->contains('id', $user->id))
            @php $myAge = now()->year - $user->birth_date->year; @endphp
            <div id="bdayModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-black/50 p-5 backdrop-blur-sm">
                <div class="relative w-full max-w-sm rounded-[2rem] bg-gradient-to-br from-amber-200 via-amber-300 to-yellow-400 p-6 text-center text-amber-950 shadow-2xl dark:from-amber-400 dark:via-amber-500 dark:to-yellow-600">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-white/50 text-3xl"><i class="bi bi-cake2-fill"></i></div>
                    <h2 class="mt-4 text-xl font-extrabold">Selamat Ulang Tahun, {{ explode(' ', trim($user->name))[0] }}!</h2>
                    <p class="mt-1 text-sm font-semibold text-amber-900/80">Usia ke-{{ $myAge }} tahun</p>
                    <p class="mt-3 text-sm leading-relaxed">
                        Semoga sehat, bahagia, dan semakin sukses dalam setiap langkah.
                        Terima kasih atas dedikasimu di SIAP PL Deltamas.
                    </p>
                    <p class="mt-3 text-xs text-amber-900/70">— Sistem SIAP PL</p>
                    <button type="button" id="bdayClose" class="mt-5 w-full rounded-2xl bg-amber-950 py-3 text-sm font-bold text-amber-100">Terima kasih</button>
                </div>
            </div>
            <script nonce="{{ $cspNonce ?? '' }}">
                (function () {
                    var key = 'bday_seen_{{ $user->id }}_{{ now()->format('Y-m-d') }}';
                    var m = document.getElementById('bdayModal');
                    if (!m) return;
                    try { if (localStorage.getItem(key)) return; } catch (e) {}
                    m.classList.remove('hidden'); m.classList.add('flex');
                    document.getElementById('bdayClose').addEventListener('click', function () {
                        try { localStorage.setItem(key, '1'); } catch (e) {}
                        m.classList.add('hidden'); m.classList.remove('flex');
                    });
                })();
            </script>
        @endif
    @endif

    {{-- Sapaan + kartu perhatian --}}
    <section class="grid gap-4 lg:grid-cols-[minmax(0,1.5fr)_minmax(0,1fr)]">
        <div class="bg-brand shadow-brand relative overflow-hidden rounded-[1.75rem] p-5 sm:p-6">
            <span class="pointer-events-none absolute -right-14 -top-16 h-52 w-52 rounded-full bg-white/[0.07]"></span>
            <span class="pointer-events-none absolute -bottom-24 right-8 h-44 w-44 rounded-full bg-white/[0.05]"></span>

            <p class="relative text-xs font-semibold text-white/80">{{ $greeting }}, {{ explode(' ', trim($user->name))[0] }}</p>
            <p class="relative mt-3 text-[11px] font-bold uppercase tracking-[0.12em] text-white/70">Perlu perhatianmu</p>
            <div class="relative mt-1 flex items-baseline gap-2">
                <span class="font-display text-[3.25rem] font-extrabold leading-none tracking-tight">{{ $needAttention }}</span>
                <span class="text-sm text-white/85">{{ $needAttention === 0 ? 'semua beres' : 'hal belum selesai' }}</span>
            </div>

            @if($nextAgenda)
                <a href="{{ route('agendas.index') }}" class="relative mt-4 inline-flex max-w-full items-center gap-2 rounded-full bg-white/15 px-3.5 py-2 text-xs font-semibold text-white">
                    <i class="bi bi-clock shrink-0"></i>
                    <span class="shrink-0">{{ \Carbon\Carbon::parse($nextAgenda->start_at)->translatedFormat('D, H.i') }}</span>
                    <span class="truncate font-medium text-white/90">{{ $nextAgenda->title }}</span>
                </a>
            @endif

            <div class="relative mt-5 grid grid-cols-3 gap-2">
                <a href="{{ route('announcements.index') }}" class="rounded-2xl bg-white/[0.16] px-3 py-3 transition active:scale-95">
                    <b class="block text-2xl font-extrabold leading-none">{{ $stats['unread_announcements'] }}</b>
                    <small class="mt-1.5 block text-[11px] leading-tight text-white/90">Pengumuman baru</small>
                </a>
                <a href="{{ route('messages.index') }}" class="rounded-2xl bg-white/[0.16] px-3 py-3 transition active:scale-95">
                    <b class="block text-2xl font-extrabold leading-none">{{ $stats['unread_messages'] }}</b>
                    <small class="mt-1.5 block text-[11px] leading-tight text-white/90">Pesan belum dibuka</small>
                </a>
                <a href="{{ route('leaves.index') }}" class="rounded-2xl bg-white/[0.16] px-3 py-3 transition active:scale-95">
                    <b class="block text-2xl font-extrabold leading-none">{{ $stats['pending_leaves'] }}</b>
                    <small class="mt-1.5 block text-[11px] leading-tight text-white/90">Izin menunggu</small>
                </a>
            </div>
        </div>

        <dl class="portal-card grid grid-cols-1 content-center divide-y divide-slate-200 overflow-hidden text-sm dark:divide-white/5">
            <div class="flex items-center justify-between gap-4 px-5 py-4">
                <dt class="label-caps">Peran</dt>
                <dd class="rounded-full bg-blue-100 px-2.5 py-1 text-[11px] font-bold uppercase text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">{{ str_replace('_', ' ', $user->getRoleNames()->first() ?? 'Staf') }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 px-5 py-4">
                <dt class="label-caps">Kode Akun</dt>
                <dd class="font-mono font-semibold text-slate-900 dark:text-white">{{ $user->nip ?? '-' }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 px-5 py-4">
                <dt class="label-caps">Penempatan</dt>
                <dd class="text-right font-semibold text-slate-900 dark:text-white">{{ $user->units->isNotEmpty() ? $user->units->pluck('code')->implode(' & ') : 'Kampus' }}</dd>
            </div>
            <div class="flex items-center justify-between gap-4 px-5 py-4">
                <dt class="label-caps">Semester</dt>
                <dd class="font-semibold text-slate-900 dark:text-white">2026/2027 Ganjil</dd>
            </div>
        </dl>
    </section>

    @if(true)
        <a href="{{ route('leaves.index') }}" class="portal-card block p-4 sm:p-5">
            <div class="flex items-center justify-between gap-3">
                <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-slate-900 dark:text-white">
                    <i class="bi bi-person-x-fill text-rose-500"></i><span>Tidak hadir hari ini ({{ $campusWide ? 'seluruh kampus' : 'unit saya' }})</span>
                </h3>
                <span class="shrink-0 rounded-full bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700 dark:bg-rose-500/15 dark:text-rose-300">{{ $campusAbsent->count() }} pegawai</span>
            </div>
            @forelse($campusAbsent as $ab)
                <div class="mt-2 flex items-center justify-between gap-2 text-xs">
                    <span class="truncate font-semibold text-slate-800 dark:text-slate-100">{{ $ab->name }}</span>
                    <span class="shrink-0 text-[11px] text-slate-500 dark:text-slate-400">{{ $ab->unit_code }} · {{ $ab->leave_name }}</span>
                </div>
            @empty
                <p class="mt-2 text-xs italic text-slate-500 dark:text-slate-400">Seluruh pegawai hadir hari ini.</p>
            @endforelse
        </a>
    @endif

    {{-- Akses cepat --}}
    <section>
        @php
            $shortcuts = [
                ['route' => 'leaves.index', 'icon' => 'bi-file-earmark-check', 'title' => 'Izin'],
                ['route' => 'facilities.index', 'icon' => 'bi-building', 'title' => 'Reservasi'],
                ['route' => 'letters.index', 'icon' => 'bi-envelope-paper', 'title' => 'Surat'],
                ['route' => 'groups.index', 'icon' => 'bi-people', 'title' => 'Grup'],
                ['route' => 'operational.index', 'icon' => 'bi-tools', 'title' => 'Operasional'],
                ['route' => 'messages.index', 'icon' => 'bi-chat-left-text', 'title' => 'Pesan'],
                ['route' => 'greeting.show', 'icon' => 'bi-chat-quote', 'title' => 'Sapaan'],
            ];
        @endphp
        <div class="grid grid-cols-4 gap-x-2 gap-y-3.5 sm:grid-cols-8">
            @foreach($shortcuts as $item)
                <a href="{{ route($item['route']) }}" class="group flex flex-col items-center gap-2 text-center text-[11.5px] font-semibold text-slate-800 transition active:scale-95 dark:text-slate-200">
                    <span class="portal-card grid h-14 w-14 place-items-center text-[1.35rem] text-blue-700 transition group-hover:shadow-card-hover dark:text-blue-300">
                        <i class="bi {{ $item['icon'] }}"></i>
                    </span>
                    <span class="leading-tight">{{ $item['title'] }}</span>
                </a>
            @endforeach
            <button type="button" onclick="showDevelopmentNotice()" class="group flex flex-col items-center gap-2 text-center text-[11.5px] font-semibold text-slate-800 transition active:scale-95 dark:text-slate-200">
                <span class="portal-card grid h-14 w-14 place-items-center border-dashed text-[1.35rem] text-slate-500 dark:text-slate-400"><i class="bi bi-book-half"></i></span>
                <span class="leading-tight">Kurikulum</span>
            </button>
        </div>
    </section>

    {{-- Agenda terdekat: geser horizontal di ponsel --}}
    <section>
        <div class="mb-1 flex items-center justify-between">
            <h2 class="font-display text-base text-slate-900 dark:text-white">Agenda terdekat</h2>
            <a href="{{ route('agendas.index') }}" class="inline-flex h-9 items-center px-2 text-xs font-semibold text-blue-700 dark:text-blue-300">Semua</a>
        </div>
        @if($upcomingAgendas->isEmpty())
            <div class="portal-card px-5 py-10 text-center">
                <i class="bi bi-calendar3 text-2xl text-slate-400"></i>
                <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">Tidak ada agenda mendatang.</p>
            </div>
        @else
            <div class="no-scrollbar -mx-4 flex snap-x snap-proximity gap-3 overflow-x-auto px-4 pb-1 sm:mx-0 sm:px-0 lg:grid lg:grid-cols-4 lg:overflow-visible">
                @foreach($upcomingAgendas as $ag)
                    @php $start = \Carbon\Carbon::parse($ag->start_at); $first = $loop->first; @endphp
                    <a href="{{ route('agendas.index') }}" class="{{ $first ? 'bg-brand shadow-brand' : 'portal-card' }} flex min-w-[13.5rem] snap-start flex-col gap-3 rounded-[1.375rem] p-4 transition active:scale-[0.98] lg:min-w-0">
                        <div class="flex items-baseline gap-2">
                            <span class="font-display text-3xl font-extrabold leading-none">{{ $start->format('d') }}</span>
                            <span class="text-xs font-semibold uppercase tracking-wide {{ $first ? 'text-white/80' : 'text-slate-600 dark:text-slate-400' }}">{{ $start->translatedFormat('M · D') }}</span>
                        </div>
                        <p class="line-clamp-2 text-sm font-bold leading-snug {{ $first ? '' : 'text-slate-900 dark:text-white' }}">{{ $ag->title }}</p>
                        <p class="mt-auto flex items-center gap-1.5 text-[11.5px] {{ $first ? 'text-white/85' : 'text-slate-600 dark:text-slate-400' }}">
                            <i class="bi bi-geo-alt"></i>
                            <span class="truncate">{{ $ag->facility_name ?: ($ag->location_text ?: 'Kampus') }} · {{ $start->format('H.i') }}</span>
                        </p>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    {{-- Pengumuman terbaru --}}
    <section class="overflow-hidden rounded-[1.375rem] border border-blue-200 bg-white shadow-lg shadow-blue-900/10 dark:border-blue-400/30 dark:bg-slate-900 dark:shadow-none">
        <div class="bg-brand flex items-center justify-between gap-3 px-4 py-3.5">
            <div class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-white/20 text-lg"><i class="bi bi-megaphone-fill"></i></span>
                <div>
                    <h2 class="font-display text-base font-extrabold leading-tight">Pengumuman terbaru</h2>
                    @if($latestAnnouncements->count())
                        <p class="text-[11px] text-white/80">{{ $latestAnnouncements->count() }} pengumuman aktif</p>
                    @endif
                </div>
            </div>
            <a href="{{ route('announcements.index') }}" class="inline-flex h-9 items-center gap-1 rounded-full bg-white/20 px-3 text-xs font-bold transition active:scale-95">Semua <i class="bi bi-chevron-right text-[10px]"></i></a>
        </div>
        <ul class="divide-y divide-slate-100 dark:divide-white/10">
            @forelse($latestAnnouncements as $ann)
                @php $isUnread = ! in_array($ann->id, $readAnnouncementIds); @endphp
                <li>
                    <a href="{{ route('announcements.index') }}" class="flex items-start gap-3 border-l-4 px-4 py-4 transition active:bg-slate-50 dark:active:bg-white/5 {{ $ann->is_urgent ? 'border-rose-600 bg-rose-50 dark:border-rose-400 dark:bg-rose-500/10' : 'border-blue-600 dark:border-blue-400' }}">
                        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-2xl text-lg {{ $ann->is_urgent ? 'bg-rose-600 text-white dark:bg-rose-500' : 'bg-blue-100 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300' }}">
                            <i class="bi {{ $ann->is_urgent ? 'bi-exclamation-triangle-fill' : 'bi-megaphone' }}"></i>
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:bg-blue-500/15 dark:text-blue-300">
                                    {{ $ann->scope === 'campus' ? 'Kampus' : 'Unit '.($ann->unit_code ?? '-') }}
                                </span>
                                @if($ann->is_urgent)
                                    <span class="rounded-full bg-rose-600 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white dark:bg-rose-500">Mendesak</span>
                                @endif
                                @if($isUnread)
                                    <span class="rounded-full bg-amber-400 px-2 py-0.5 text-[10px] font-bold uppercase text-slate-900">Baru</span>
                                @endif
                            </div>
                            <p class="mt-1.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $ann->body }}</p>
                            <p class="mt-1 text-[11.5px] text-slate-600 dark:text-slate-400">{{ $ann->sender_name }} · {{ \Carbon\Carbon::parse($ann->publish_at)->diffForHumans() }}</p>
                        </div>
                    </a>
                </li>
            @empty
                <li class="px-5 py-10 text-center">
                    <i class="bi bi-megaphone text-2xl text-slate-400"></i>
                    <p class="mt-2 text-xs text-slate-600 dark:text-slate-400">Belum ada pengumuman aktif.</p>
                </li>
            @endforelse
        </ul>
    </section>

    {{-- Notifikasi smartphone --}}
    <section class="portal-card flex flex-col gap-3.5 p-4 sm:flex-row sm:items-center sm:justify-between sm:p-5">
        <div class="flex items-start gap-3">
            <span class="bg-brand grid h-11 w-11 shrink-0 place-items-center rounded-2xl text-lg"><i class="bi bi-bell"></i></span>
            <div>
                <h3 class="text-sm font-bold text-slate-900 dark:text-white">Notifikasi di HP</h3>
                <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">Siaran kampus, persetujuan izin, dan alarm darurat langsung masuk ke layar HP.</p>
            </div>
        </div>
        <div class="grid shrink-0 grid-cols-2 gap-2 sm:flex sm:items-center">
            <button type="button" onclick="openNotificationModal()" class="bg-brand inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-2xl px-4 text-xs font-bold transition active:scale-95 sm:flex-none">
                <i class="bi bi-bell"></i><span>Atur</span>
            </button>
            <button type="button" onclick="handleSendTestPush()" class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-2xl border border-slate-300 bg-white px-4 text-xs font-bold text-slate-800 transition active:scale-95 dark:border-white/10 dark:bg-white/5 dark:text-slate-100 sm:flex-none">
                <i class="bi bi-send-check"></i><span>Tes</span>
            </button>
        </div>
    </section>

    {{-- Detail akun, hak akses, status modul: dilipat agar beranda ringkas --}}
    <details class="group">
        <summary class="portal-card flex cursor-pointer list-none items-center justify-between px-5 py-4 text-sm font-bold text-slate-900 dark:text-white">
            <span>Detail akun &amp; hak akses</span>
            <i class="bi bi-chevron-down text-xs transition group-open:rotate-180"></i>
        </summary>
    <section class="mt-3.5 grid gap-3.5 lg:grid-cols-3">
        <article class="portal-card p-5">
            <h3 class="label-caps">Informasi Akun Pegawai</h3>
            <dl class="mt-4 space-y-3 text-sm">
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-600 dark:text-slate-400">Peran Utama</dt>
                    <dd class="text-right font-semibold text-slate-900 dark:text-white">{{ ucfirst(str_replace('_', ' ', $user->getRoleNames()->first() ?? 'Staf')) }}</dd>
                </div>
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-600 dark:text-slate-400">Kategori</dt>
                    <dd class="text-right font-medium text-slate-900 dark:text-white">{{ ucfirst($user->staff_category ?? 'Umum') }}</dd>
                </div>
                <div class="flex items-start justify-between gap-4 border-b border-slate-100 pb-3 dark:border-slate-800">
                    <dt class="text-slate-600 dark:text-slate-400">Penempatan</dt>
                    <dd class="text-right font-medium text-slate-900 dark:text-white">
                        {{ $user->units->isNotEmpty() ? $user->units->pluck('name')->implode(', ') : 'Kampus Deltamas' }}
                    </dd>
                </div>
                <div class="flex items-center justify-between gap-4">
                    <dt class="text-slate-600 dark:text-slate-400">Status Akun</dt>
                    <dd class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</dd>
                </div>
            </dl>
        </article>

        <article class="portal-card p-5">
            <h3 class="label-caps">Hak Akses Otorisasi (RBAC)</h3>
            <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                Akun ini memiliki <strong class="font-mono text-slate-900 dark:text-white">{{ $user->getAllPermissions()->count() }} izin aktif</strong> yang diatur melalui paket <code class="font-mono text-blue-700 dark:text-blue-300">spatie/laravel-permission</code>.
            </p>
            <div class="mt-4 flex max-h-40 flex-wrap gap-1.5 overflow-y-auto">
                @foreach($user->getAllPermissions() as $p)
                    <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 font-mono text-[11px] text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                        <i class="bi bi-check2 text-emerald-600"></i>
                        {{ $p->name }}
                    </span>
                @endforeach
            </div>
        </article>

        <article class="portal-card p-5">
            <h3 class="label-caps">Status Modul Sistem</h3>
            <ul class="mt-4 space-y-2 text-sm">
                <li class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-3 dark:bg-white/5">
                    <span class="font-medium text-slate-800 dark:text-slate-200">Komunikasi & Fasilitas</span>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                </li>
                <li class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-3 dark:bg-white/5">
                    <span class="font-medium text-slate-800 dark:text-slate-200">Perizinan & Operasional</span>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300"><i class="bi bi-check-circle-fill"></i> Aktif</span>
                </li>
                <li class="flex items-center justify-between rounded-xl bg-slate-50 px-3 py-3 dark:bg-white/5">
                    <span class="font-medium text-slate-800 dark:text-slate-200">Modul Kurikulum</span>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold text-gold-600 dark:text-gold-300"><i class="bi bi-info-circle-fill"></i> Pengembangan</span>
                </li>
            </ul>
        </article>
    </section>
    </details>
</div>
@endsection
