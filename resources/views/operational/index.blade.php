@extends('layouts.app')

@section('title', 'Operasional Lapangan & Keamanan — SIAP PL Deltamas')

@section('content')
@php
    $tabs = [
        'tasks' => ['label' => 'Tugas', 'full' => 'Tugas Langsung', 'icon' => 'bi-check2-square', 'count' => $tasks->count(), 'on' => 'bg-brand border-transparent text-white shadow-brand'],
        'tickets' => ['label' => 'Tiket', 'full' => 'Tiket Kerusakan', 'icon' => 'bi-wrench-adjustable', 'count' => $tickets->count(), 'on' => 'bg-brand border-transparent text-white shadow-brand'],
        'panic' => ['label' => 'Panic', 'full' => 'Log Panic', 'icon' => 'bi-bell-fill', 'count' => $panicAlerts->count(), 'on' => 'bg-rose-600 border-transparent text-white'],
        'guests' => ['label' => 'Buku Tamu', 'full' => 'Buku Tamu', 'icon' => 'bi-journal-text', 'count' => $guestLogs->count(), 'on' => 'bg-brand border-transparent text-white shadow-brand'],
    ];
    $label = 'mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300';
    $field = 'w-full h-11 rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-950 dark:text-white';
    $area = 'w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-sm leading-relaxed text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-950 dark:text-white';
    $primaryBtn = 'inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98]';
    $sheetOuter = 'fixed inset-0 z-50 flex hidden items-end justify-center bg-slate-950/70 p-0 backdrop-blur-sm sm:items-center sm:p-4';
    $sheetInner = 'max-h-[92vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-t-3xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-slate-900 sm:rounded-3xl sm:p-6';
    $closeBtn = 'grid h-10 w-10 place-items-center rounded-full text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800';
    $cancelBtn = 'inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-5 font-semibold text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300';
    $sevHigh = 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300';
    $sevOther = 'border-slate-200 bg-slate-50 text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300';
    $emptyBox = 'rounded-2xl border border-dashed border-slate-300 bg-white/40 p-10 text-center text-slate-600 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400';
@endphp
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5 min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <i class="bi bi-shield-check text-[10px]"></i> Lapangan & Keamanan
            </span>
            <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Operasional Lapangan</h2>
            <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
                Penugasan langsung, helpdesk kerusakan, tombol darurat, dan buku tamu gerbang.
            </p>
        </div>

        <!-- Panic Button (OP-04) -->
        @if($user->can('panic.trigger'))
            <form action="{{ route('operational.panic') }}" method="POST" onsubmit="return confirm('PERINGATAN: Apakah Anda yakin ingin memicu sinyal PANIC BUTTON darurat? Notifikasi prioritas tinggi akan segera dikirimkan ke seluruh pimpinan kampus.')" class="w-full sm:w-auto">
                @csrf
                <button type="submit" class="inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-rose-600 px-5 text-sm font-extrabold text-white shadow-lg shadow-rose-600/30 transition hover:bg-rose-500 active:scale-[.98] animate-pulse">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <span>PANIC BUTTON (DARURAT)</span>
                </button>
            </form>
        @endif
    </div>

    <!-- Success Alert -->
    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-xs flex items-center gap-2">
            <i class="bi bi-check-circle-fill text-emerald-600 dark:text-emerald-400"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Sub navigasi: satu baris, geser horizontal -->
    <div class="-mx-4 sm:mx-0 overflow-x-auto no-scrollbar fade-x">
        <div class="flex w-max items-center gap-2 px-4 sm:px-0 text-xs">
            @foreach($tabs as $key => $t)
                <a href="{{ route('operational.index', ['tab' => $key]) }}"
                   class="inline-flex h-9 items-center gap-1.5 whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $viewTab === $key ? $t['on'] : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">
                    <i class="bi {{ $t['icon'] }}"></i>
                    <span>{{ $t['full'] }}</span>
                    <span class="{{ $viewTab === $key ? 'opacity-80' : 'text-slate-400' }}">({{ $t['count'] }})</span>
                </a>
            @endforeach
        </div>
    </div>

    @if($viewTab === 'tasks')
        <!-- TAB 1: DIRECT TASKING (OP-01 & OP-02) -->
        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">Instruksi kerja pimpinan langsung ke TU, Pelaksana Kebersihan, dan Satpam.</p>
                @if($user->can('task.assign'))
                    <button type="button" onclick="document.getElementById('modalTask').classList.remove('hidden')" class="{{ $primaryBtn }}">
                        <i class="bi bi-plus-lg"></i>
                        <span>Beri Tugas Baru</span>
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
                @forelse($tasks as $t)
                    <article class="rounded-2xl border p-4 shadow-card sm:p-5 {{ $t->status === 'done' ? 'border-emerald-200 bg-emerald-50/40 dark:border-emerald-500/30 dark:bg-emerald-950/10' : ($t->priority === 'urgent' ? 'border-rose-300 bg-rose-50/60 dark:border-rose-500/40 dark:bg-rose-950/20' : 'border-slate-200 bg-white dark:border-white/10 dark:bg-slate-800/60') }}">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $t->priority === 'urgent' ? 'border-rose-300 bg-rose-100 text-rose-700 dark:border-rose-500/40 dark:bg-rose-500/25 dark:text-rose-200' : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300' }}">
                                {{ $t->priority === 'urgent' ? 'Urgent' : 'Prioritas ' . $t->priority }}
                            </span>
                            @if($t->status === 'done')
                                <span class="ml-auto rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Selesai</span>
                            @else
                                <span class="ml-auto rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Menunggu</span>
                            @endif
                        </div>

                        <h4 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $t->title }}</h4>
                        @if($t->description)
                            <p class="mt-1 text-xs leading-relaxed text-slate-600 dark:text-slate-300">{{ $t->description }}</p>
                        @endif

                        <div class="mt-3 flex items-center justify-between gap-3 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-white/5 dark:text-slate-400">
                            <div class="min-w-0 truncate">Dari <strong class="text-slate-700 dark:text-slate-200">{{ $t->creator_name }}</strong></div>
                            @if($t->due_at)
                                <div class="shrink-0">Tenggat {{ \Carbon\Carbon::parse($t->due_at)->format('d M H:i') }} WIB</div>
                            @endif
                        </div>

                        @if($t->status !== 'done' && $user->can('task.receive'))
                            <form action="{{ route('operational.complete_task', $t->id) }}" method="POST" class="mt-3">
                                @csrf
                                <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-emerald-600 text-xs font-bold text-white transition hover:bg-emerald-500 active:scale-[.98]">
                                    <i class="bi bi-check2-circle text-base"></i>
                                    <span>Konfirmasi Selesai</span>
                                </button>
                            </form>
                        @endif
                    </article>
                @empty
                    <div class="{{ $emptyBox }} md:col-span-2">
                        <i class="bi bi-check2-all text-3xl"></i>
                        <p class="mt-2 text-xs font-semibold">Tidak ada tugas lapangan aktif saat ini.</p>
                    </div>
                @endforelse
            </div>
        </div>

    @elseif($viewTab === 'tickets')
        <!-- TAB 2: TIKET KERUSAKAN (OP-03) -->
        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">Helpdesk pelaporan kerusakan sarpras dan insiden lapangan.</p>
                <button type="button" onclick="document.getElementById('modalTicket').classList.remove('hidden')" class="{{ $primaryBtn }}">
                    <i class="bi bi-plus-lg"></i>
                    <span>Lapor Kerusakan</span>
                </button>
            </div>

            @if($tickets->isEmpty())
                <div class="{{ $emptyBox }}">
                    <i class="bi bi-wrench-adjustable text-3xl"></i>
                    <p class="mt-2 text-xs font-semibold">Tidak ada tiket kerusakan yang dilaporkan.</p>
                </div>
            @else
                <!-- Kartu (ponsel) -->
                <div class="space-y-3.5 md:hidden">
                    @foreach($tickets as $tk)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $tk->severity === 'high' ? $sevHigh : $sevOther }}">{{ $tk->severity }}</span>
                                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">{{ $tk->status }}</span>
                                <span class="ml-auto text-[11px] font-bold text-blue-600 dark:text-blue-400">{{ $tk->ticket_no }}</span>
                            </div>
                            <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $tk->location_text }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $tk->facility_name ?? "Unit {$tk->unit_code}" }}</p>
                            <p class="mt-2 text-xs leading-relaxed text-slate-700 dark:text-slate-300">{{ $tk->description }}</p>
                            <div class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-white/5 dark:text-slate-400">
                                Pelapor <strong class="text-slate-700 dark:text-slate-200">{{ $tk->reporter_name }}</strong>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Tabel (desktop / tablet) -->
                <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:border-white/10 dark:bg-slate-800/80 dark:text-slate-300">
                            <tr>
                                <th class="py-3 px-4">No Tiket</th>
                                <th class="py-3 px-4">Lokasi & Fasilitas</th>
                                <th class="py-3 px-4">Uraian</th>
                                <th class="py-3 px-4">Pelapor</th>
                                <th class="py-3 px-4">Status & Tingkat</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-300">
                            @foreach($tickets as $tk)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                    <td class="py-3 px-4 font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ $tk->ticket_no }}</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $tk->location_text }}</div>
                                        <div class="text-[11px] text-slate-600 dark:text-slate-300">{{ $tk->facility_name ?? "Unit {$tk->unit_code}" }}</div>
                                    </td>
                                    <td class="py-3 px-4 max-w-xs">{{ $tk->description }}</td>
                                    <td class="py-3 px-4 whitespace-nowrap text-slate-600 dark:text-slate-400">{{ $tk->reporter_name }}</td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase {{ $tk->severity === 'high' ? $sevHigh : $sevOther }}">{{ $tk->severity }}</span>
                                        <span class="ml-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">{{ $tk->status }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    @elseif($viewTab === 'panic')
        <!-- TAB 3: PANIC BUTTON LOG (OP-04) -->
        <div class="space-y-4">
            <div class="flex items-center gap-3 rounded-2xl border border-rose-300 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/40 dark:bg-rose-950/20 dark:text-rose-300">
                <i class="bi bi-shield-exclamation shrink-0 text-xl text-rose-600"></i>
                <span class="min-w-0 flex-1 leading-relaxed">Log aktivasi Panic Button dari pos keamanan dan pelaksana darurat.</span>
                <span class="hidden shrink-0 rounded-full bg-rose-200 px-2.5 py-1 text-[10px] font-bold uppercase dark:bg-rose-900/50 sm:inline">Prioritas Darurat</span>
            </div>

            @if($panicAlerts->isEmpty())
                <div class="{{ $emptyBox }}">
                    <i class="bi bi-shield-check text-3xl"></i>
                    <p class="mt-2 text-xs font-semibold">Belum pernah ada sinyal darurat yang diaktifkan. Kondisi kampus aman.</p>
                </div>
            @else
                <!-- Kartu (ponsel) -->
                <div class="space-y-3.5 md:hidden">
                    @foreach($panicAlerts as $pa)
                        <article class="rounded-2xl border p-4 shadow-card {{ $pa->status === 'active' ? 'border-rose-300 bg-rose-50/70 dark:border-rose-500/40 dark:bg-rose-950/30' : 'border-slate-200 bg-white dark:border-white/10 dark:bg-slate-800/60' }}">
                            <div class="flex items-center gap-1.5">
                                @if($pa->status === 'active')
                                    <span class="rounded-full bg-rose-600 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white animate-pulse">Aktif</span>
                                @else
                                    <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-700 dark:border-white/10 dark:bg-slate-700 dark:text-slate-300">Ditangani</span>
                                @endif
                                <span class="ml-auto text-[11px] text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::parse($pa->triggered_at)->translatedFormat('d M Y, H:i:s') }} WIB</span>
                            </div>
                            <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-rose-600 dark:text-rose-400">{{ $pa->trigger_name }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400"><i class="bi bi-geo-alt-fill"></i> {{ $pa->location_text }}</p>
                            @if($pa->note)
                                <p class="mt-2 text-xs leading-relaxed text-slate-800 dark:text-slate-200">{{ $pa->note }}</p>
                            @endif
                        </article>
                    @endforeach
                </div>

                <!-- Tabel (desktop / tablet) -->
                <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:border-white/10 dark:bg-slate-800/80 dark:text-slate-300">
                            <tr>
                                <th class="py-3 px-4">Waktu Pemicu</th>
                                <th class="py-3 px-4">Petugas</th>
                                <th class="py-3 px-4">Lokasi</th>
                                <th class="py-3 px-4">Pesan / Kondisi</th>
                                <th class="py-3 px-4">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-300">
                            @foreach($panicAlerts as $pa)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/60 {{ $pa->status === 'active' ? 'bg-rose-50/50 dark:bg-rose-950/30' : '' }}">
                                    <td class="py-3 px-4 font-bold text-slate-900 dark:text-white whitespace-nowrap">{{ \Carbon\Carbon::parse($pa->triggered_at)->translatedFormat('d M Y, H:i:s') }} WIB</td>
                                    <td class="py-3 px-4 font-bold text-rose-600 dark:text-rose-400 whitespace-nowrap">{{ $pa->trigger_name }}</td>
                                    <td class="py-3 px-4 whitespace-nowrap">{{ $pa->location_text }}</td>
                                    <td class="py-3 px-4 text-slate-800 dark:text-slate-200">{{ $pa->note }}</td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if($pa->status === 'active')
                                            <span class="rounded-full bg-rose-600 px-2.5 py-1 text-[10px] font-bold uppercase text-white animate-pulse">Aktif</span>
                                        @else
                                            <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-1 text-[10px] font-bold uppercase text-slate-700 dark:border-white/10 dark:bg-slate-700 dark:text-slate-300">Ditangani</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    @else
        <!-- TAB 4: BUKU TAMU DIGITAL (OP-05) -->
        <div class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">Pencatatan identitas tamu, vendor, dan wali murid di gerbang masuk kampus.</p>
                @if($user->can('guestbook.record'))
                    <button type="button" onclick="document.getElementById('modalGuest').classList.remove('hidden')" class="{{ $primaryBtn }}">
                        <i class="bi bi-person-plus-fill"></i>
                        <span>Catat Tamu Masuk</span>
                    </button>
                @endif
            </div>

            @if($guestLogs->isEmpty())
                <div class="{{ $emptyBox }}">
                    <i class="bi bi-journal-text text-3xl"></i>
                    <p class="mt-2 text-xs font-semibold">Belum ada catatan buku tamu untuk hari ini.</p>
                </div>
            @else
                <!-- Kartu (ponsel) -->
                <div class="space-y-3.5 md:hidden">
                    @foreach($guestLogs as $gl)
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60">
                            <div class="flex items-center gap-1.5">
                                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">{{ ucfirst($gl->guest_type) }}</span>
                                @if($gl->vehicle_plate)
                                    <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300"><i class="bi bi-car-front-fill"></i> {{ $gl->vehicle_plate }}</span>
                                @endif
                                <span class="ml-auto text-[11px] text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::parse($gl->check_in_at)->translatedFormat('d M H:i') }} WIB</span>
                            </div>
                            <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $gl->guest_name }}</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $gl->institution ?? 'Pribadi' }}</p>
                            <p class="mt-2 text-xs leading-relaxed text-slate-800 dark:text-slate-200">{{ $gl->purpose }}</p>
                            @if($gl->visit_to)
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">Menuju: {{ $gl->visit_to }}</p>
                            @endif
                            <div class="mt-3 border-t border-slate-100 pt-3 text-[11px] text-slate-500 dark:border-white/5 dark:text-slate-400">
                                Satpam <strong class="text-slate-700 dark:text-slate-200">{{ $gl->satpam_name }}</strong>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Tabel (desktop / tablet) -->
                <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:border-white/10 dark:bg-slate-800/80 dark:text-slate-300">
                            <tr>
                                <th class="py-3 px-4">Jam Masuk</th>
                                <th class="py-3 px-4">Tamu & Instansi</th>
                                <th class="py-3 px-4">Plat</th>
                                <th class="py-3 px-4">Tujuan / Menuju</th>
                                <th class="py-3 px-4">Satpam</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-300">
                            @foreach($guestLogs as $gl)
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                    <td class="py-3 px-4 font-bold text-slate-900 dark:text-white whitespace-nowrap">{{ \Carbon\Carbon::parse($gl->check_in_at)->translatedFormat('d M H:i') }} WIB</td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $gl->guest_name }}</div>
                                        <div class="text-[11px] text-slate-600 dark:text-slate-300">{{ $gl->institution ?? 'Pribadi' }} ({{ ucfirst($gl->guest_type) }})</div>
                                    </td>
                                    <td class="py-3 px-4 font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">{{ $gl->vehicle_plate ?: '-' }}</td>
                                    <td class="py-3 px-4">
                                        <div class="text-slate-800 dark:text-slate-200">{{ $gl->purpose }}</div>
                                        @if($gl->visit_to)
                                            <div class="text-[11px] text-slate-600 dark:text-slate-400">Menuju: {{ $gl->visit_to }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap text-slate-600 dark:text-slate-300">{{ $gl->satpam_name }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    @endif

</div>

<!-- Modal 1: Direct Tasking (bottom-sheet di ponsel) -->
<div id="modalTask" class="{{ $sheetOuter }}">
    <div class="{{ $sheetInner }}">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Beri Tugas Lapangan</h3>
            <button type="button" onclick="document.getElementById('modalTask').classList.add('hidden')" aria-label="Tutup" class="{{ $closeBtn }}"><i class="bi bi-x-lg"></i></button>
        </div>
        <form action="{{ route('operational.store_task') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="{{ $label }}">Judul Tugas</label>
                <input type="text" name="title" required placeholder="Contoh: Bersihkan Aula SMA & pasang sound system" class="{{ $field }}">
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Pelaksana</label>
                    <select name="assignee_id" required class="{{ $field }}">
                        @foreach(\App\Models\User::role(['satpam_pelaksana', 'tata_usaha'])->get() as $u)
                            <option value="{{ $u->id }}">{{ $u->name }} ({{ $u->job_title }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Prioritas</label>
                    <select name="priority" class="{{ $field }}">
                        <option value="normal">Normal</option>
                        <option value="urgent">Urgent (Penting)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="{{ $label }}">Rincian Instruksi</label>
                <textarea name="description" rows="3" placeholder="Rincian acuan tugas..." class="{{ $area }}"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-2 sm:flex sm:justify-end">
                <button type="button" onclick="document.getElementById('modalTask').classList.add('hidden')" class="{{ $cancelBtn }}">Batal</button>
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-brand px-5 font-bold">Kirim Tugas</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 2: Lapor Tiket Kerusakan -->
<div id="modalTicket" class="{{ $sheetOuter }}">
    <div class="{{ $sheetInner }}">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Lapor Kerusakan Sarpras / Insiden</h3>
            <button type="button" onclick="document.getElementById('modalTicket').classList.add('hidden')" aria-label="Tutup" class="{{ $closeBtn }}"><i class="bi bi-x-lg"></i></button>
        </div>
        <form action="{{ route('operational.store_ticket') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Unit Lokasi</label>
                    <select name="unit_id" required class="{{ $field }}">
                        @foreach(\App\Models\Unit::all() as $un)
                            <option value="{{ $un->id }}">Unit {{ $un->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Tingkat Keparahan</label>
                    <select name="severity" class="{{ $field }}">
                        <option value="low">Rendah (Low)</option>
                        <option value="medium" selected>Sedang (Medium)</option>
                        <option value="high">Tinggi (High / Rusak Berat)</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="{{ $label }}">Lokasi Ruang / Sarana</label>
                <input type="text" name="location_text" required placeholder="Contoh: Lab Komputer SMP, AC Bocor" class="{{ $field }}">
            </div>
            <div>
                <label class="{{ $label }}">Jenis Kerusakan</label>
                <select name="type" class="{{ $field }}">
                    <option value="damage">Kerusakan Fasilitas / Fisik</option>
                    <option value="cleanliness">Kebersihan</option>
                    <option value="security">Keamanan / Insiden</option>
                    <option value="other">Lainnya</option>
                </select>
            </div>
            <div>
                <label class="{{ $label }}">Uraian Kerusakan</label>
                <textarea name="description" rows="3" required placeholder="Jelaskan kondisi kerusakan..." class="{{ $area }}"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-2 sm:flex sm:justify-end">
                <button type="button" onclick="document.getElementById('modalTicket').classList.add('hidden')" class="{{ $cancelBtn }}">Batal</button>
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-brand px-5 font-bold">Kirim Laporan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal 3: Catat Tamu Masuk -->
<div id="modalGuest" class="{{ $sheetOuter }}">
    <div class="{{ $sheetInner }}">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Catat Tamu Masuk Gerbang</h3>
            <button type="button" onclick="document.getElementById('modalGuest').classList.add('hidden')" aria-label="Tutup" class="{{ $closeBtn }}"><i class="bi bi-x-lg"></i></button>
        </div>
        <form action="{{ route('operational.store_guest') }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Nama Tamu</label>
                    <input type="text" name="guest_name" required placeholder="Nama lengkap..." class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}">Jenis Tamu</label>
                    <select name="guest_type" class="{{ $field }}">
                        <option value="tamu">Tamu Umum / Dinas</option>
                        <option value="wali_murid">Orang Tua / Wali Murid</option>
                        <option value="vendor">Vendor / Ekspedisi</option>
                        <option value="peminjam_eksternal">Peminjam Fasilitas</option>
                    </select>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Instansi / Asal</label>
                    <input type="text" name="institution" placeholder="Contoh: PT ABC, Paroki..." class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}">Plat Kendaraan</label>
                    <input type="text" name="vehicle_plate" placeholder="B 1234 ABC" class="{{ $field }} uppercase">
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Unit Tujuan</label>
                    <select name="unit_id" required class="{{ $field }}">
                        @foreach(\App\Models\Unit::all() as $un)
                            <option value="{{ $un->id }}">Unit {{ $un->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Bertemu / Menuju Ke</label>
                    <input type="text" name="visit_to" placeholder="Kepsek SD / Ruang TU" class="{{ $field }}">
                </div>
            </div>
            <div>
                <label class="{{ $label }}">Keperluan / Tujuan Kunjungan</label>
                <textarea name="purpose" rows="2" required placeholder="Alasan kunjungan..." class="{{ $area }}"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-2 pt-2 sm:flex sm:justify-end">
                <button type="button" onclick="document.getElementById('modalGuest').classList.add('hidden')" class="{{ $cancelBtn }}">Batal</button>
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-brand px-5 font-bold">Simpan Buku Tamu</button>
            </div>
        </form>
    </div>
</div>
@endsection
