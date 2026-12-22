@extends('layouts.app')

@section('title', 'Perizinan Pegawai — SIAP PL Deltamas')

@section('content')
@php
    // Peta status → label singkat, ikon, dan kelas lencana (dipakai kartu ponsel & tabel desktop)
    $statusMap = [
        'approved' => ['label' => 'Diizinkan', 'icon' => 'bi-check2-circle', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'pending_unit' => ['label' => 'Menunggu Kepsek', 'icon' => 'bi-hourglass-split', 'class' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300'],
        'pending_coordinator' => ['label' => 'Menunggu Koordinator', 'icon' => 'bi-hourglass-split', 'class' => 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/15 dark:text-purple-300'],
        'rejected' => ['label' => 'Ditolak', 'icon' => 'bi-x-circle', 'class' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300'],
    ];
    $tabs = [
        'all' => ['label' => 'Semua', 'on' => 'bg-brand border-transparent text-white shadow-brand'],
        'pending_unit' => ['label' => 'Menunggu Kepsek', 'on' => 'bg-amber-600 border-transparent text-white'],
        'pending_coordinator' => ['label' => 'Menunggu Koordinator', 'on' => 'bg-purple-600 border-transparent text-white'],
        'approved' => ['label' => 'Disetujui', 'on' => 'bg-emerald-600 border-transparent text-white'],
        'rejected' => ['label' => 'Ditolak', 'on' => 'bg-rose-600 border-transparent text-white'],
    ];
@endphp
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5 min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                {{ $leaveRequests->count() }} Pengajuan
            </span>
            <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Perizinan & Ketidakhadiran</h2>
            <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
                Pengajuan izin, sakit, cuti, penunjukan guru inval, dan persetujuan berjenjang.
            </p>
        </div>

        @if($user->can('leave.request'))
            <a href="{{ route('leaves.create') }}" class="inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98]">
                <i class="bi bi-file-earmark-plus-fill"></i>
                <span>Ajukan Izin / Sakit</span>
            </a>
        @endif
    </div>


    <!-- Ketidakhadiran hari ini (LV-07) -->
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5">
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-slate-900 dark:text-white">
                    <i class="bi bi-person-x-fill text-rose-500"></i>
                    <span>Tidak Hadir Hari Ini</span>
                </h3>
                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ now()->translatedFormat('d F Y') }}</p>
            </div>
            <span class="shrink-0 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[11px] font-bold text-slate-700 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200">
                {{ $absentToday->count() }} pegawai
            </span>
        </div>

        @if($absentToday->isNotEmpty())
            <div class="mt-3 grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($absentToday as $ab)
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-900/70">
                        <div class="flex items-start justify-between gap-2">
                            <span class="min-w-0 truncate text-[13px] font-bold text-slate-900 dark:text-white">{{ $ab->name }}</span>
                            <span class="shrink-0 rounded-full border border-rose-200 bg-rose-50 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                {{ $ab->leave_name }} · {{ $ab->unit_code }}
                            </span>
                        </div>
                        <p class="mt-1 truncate text-[11px] text-slate-600 dark:text-slate-300">Alasan: {{ $ab->reason }}</p>
                    </div>
                @endforeach
            </div>
        @else
            <p class="mt-3 text-xs italic leading-relaxed text-slate-600 dark:text-slate-300">
                Seluruh pegawai dijadwalkan hadir normal hari ini.
            </p>
        @endif
    </section>

    @if($user->hasAnyRole(['koordinator', 'kepala_sekolah', 'tata_usaha']))
    <!-- Unduh rekap Excel -->
    <details class="group overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm dark:border-white/10 dark:bg-slate-800">
        <summary class="flex cursor-pointer list-none items-center gap-3 bg-gradient-to-r from-blue-950 to-blue-600 p-4 text-white [&::-webkit-details-marker]:hidden"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-lg"><i class="bi bi-file-earmark-arrow-down-fill"></i></span><span class="min-w-0 flex-1"><span class="block text-sm font-bold leading-tight">Unduh Rekap Excel</span><span class="block text-[11px] text-blue-100">Pilih periode, lalu simpan ke Excel</span></span><i class="bi bi-chevron-down text-sm transition-transform group-open:rotate-180"></i></summary>
        <form method="GET" action="{{ route('leaves.export') }}" class="grid grid-cols-2 gap-3 p-4 text-xs">
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Dari</span>
                <input type="date" name="dari" value="{{ now()->startOfMonth()->toDateString() }}" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white"></label>
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Sampai</span>
                <input type="date" name="sampai" value="{{ now()->endOfMonth()->toDateString() }}" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white"></label>
            <label class="col-span-2 space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Status</span>
                <select name="status" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white">
                    <option value="all">Disetujui + menunggu</option>
                    <option value="approved">Disetujui saja</option>
                    <option value="rejected">Ditolak</option>
                    <option value="cancelled">Dibatalkan</option>
                </select></label>
            <button class="col-span-2 inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-900 to-blue-600 text-sm font-bold text-white shadow-md shadow-blue-600/20 active:scale-[.98]"><i class="bi bi-cloud-arrow-down-fill"></i> Unduh Excel (.xlsx)</button>
        </form>
    </details>
    @endif

    <!-- Aktif / Arsip -->
    <div class="flex items-center gap-2 text-xs">
        <a href="{{ route('leaves.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl border px-4 font-semibold {{ !$isArchive ? 'bg-brand border-transparent text-white' : 'border-slate-200 bg-white text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300' }}">
            <i class="bi bi-calendar-check"></i> Aktif
        </a>
        <a href="{{ route('leaves.index', ['arsip' => 1]) }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl border px-4 font-semibold {{ $isArchive ? 'bg-slate-700 border-transparent text-white' : 'border-slate-200 bg-white text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300' }}">
            <i class="bi bi-archive"></i> Arsip <span class="rounded-full bg-black/10 px-1.5 text-[10px]">{{ $archiveCount }}</span>
        </a>
    </div>

    @if($isArchive)
        <div class="-mx-4 sm:mx-0 overflow-x-auto no-scrollbar">
            <div class="flex w-max items-center gap-2 px-4 sm:px-0 text-xs">
                <a href="{{ route('leaves.index', ['arsip' => 1]) }}" class="inline-flex h-8 items-center whitespace-nowrap rounded-full border px-3 font-semibold {{ !$monthFilter ? 'bg-slate-700 border-transparent text-white' : 'border-slate-200 bg-white text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300' }}">Semua bulan</a>
                @foreach($archiveMonths as $ym)
                    <a href="{{ route('leaves.index', ['arsip' => 1, 'bulan' => $ym]) }}" class="inline-flex h-8 items-center whitespace-nowrap rounded-full border px-3 font-semibold {{ $monthFilter === $ym ? 'bg-slate-700 border-transparent text-white' : 'border-slate-200 bg-white text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300' }}">
                        {{ \Carbon\Carbon::createFromFormat('Y-m', $ym)->translatedFormat('F Y') }}
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Filter: satu baris, geser horizontal (LV-06) -->
    <div class="-mx-4 sm:mx-0 overflow-x-auto no-scrollbar fade-x">
        <div class="flex w-max items-center gap-2 px-4 sm:px-0 text-xs">
            @foreach($tabs as $key => $tab)
                <a href="{{ route('leaves.index', array_filter(['status' => $key, 'arsip' => $isArchive ? 1 : null, 'bulan' => $monthFilter])) }}"
                   class="inline-flex h-9 items-center whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $statusFilter === $key ? $tab['on'] : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Daftar pengajuan (LV-06) -->
    @if($leaveRequests->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white/40 p-10 text-center text-slate-600 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
            <i class="bi bi-inbox text-3xl"></i>
            <div class="mt-2 text-xs font-semibold">Tidak ada data perizinan pada kategori ini.</div>
        </div>
    @else
        <!-- Kartu (ponsel & tablet kecil) -->
        <div class="space-y-3.5 md:hidden">
            @foreach($leaveRequests as $lr)
                @php
                    $sub = $substitutes[$lr->id] ?? null;
                    $st = $statusMap[$lr->status] ?? null;
                @endphp
                <a href="{{ route('leaves.show', $lr->id) }}" class="block rounded-2xl border border-slate-200 bg-white p-4 shadow-card transition active:scale-[.99] dark:border-white/10 dark:bg-slate-800/60">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($st)
                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $st['class'] }}">
                                <i class="bi {{ $st['icon'] }}"></i> {{ $st['label'] }}
                            </span>
                        @else
                            <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase text-slate-600 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300">{{ $lr->status }}</span>
                        @endif
                        <span class="ml-auto text-[11px] text-slate-500 dark:text-slate-400">{{ $lr->total_days }} hari kerja</span>
                    </div>

                    <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $lr->leave_type_name }}</h3>
                    <p class="mt-0.5 text-[12px] text-slate-600 dark:text-slate-300">
                        {{ \Carbon\Carbon::parse($lr->start_date)->translatedFormat('d M Y') }} – {{ \Carbon\Carbon::parse($lr->end_date)->translatedFormat('d M Y') }}
                    </p>

                    <div class="mt-3 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold">{{ strtoupper(substr($lr->applicant_name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $lr->applicant_name }}</div>
                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $lr->applicant_nip ?? '-' }} · Unit {{ $lr->unit_code }}</div>
                        </div>
                        <i class="bi bi-chevron-right shrink-0 text-slate-400"></i>
                    </div>

                    <div class="mt-2.5 text-[11px] text-slate-500 dark:text-slate-400">
                        @if($sub)
                            <span class="font-semibold text-slate-700 dark:text-slate-200">Inval: {{ $sub->substitute_name }}</span>
                            @if($sub->status === 'acknowledged')
                                <span class="text-emerald-600 dark:text-emerald-400">· <i class="bi bi-check-circle-fill"></i> Dikonfirmasi</span>
                            @else
                                <span class="text-amber-600 dark:text-amber-400">· <i class="bi bi-clock"></i> Menunggu konfirmasi</span>
                            @endif
                        @else
                            <span class="italic">Tanpa guru inval</span>
                        @endif
                    </div>
                </a>
            @endforeach
        </div>

        <!-- Tabel (desktop / tablet) -->
        <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:border-white/10 dark:bg-slate-800/80 dark:text-slate-300">
                    <tr>
                        <th class="py-3 px-4">No</th>
                        <th class="py-3 px-4">Pegawai Pemohon</th>
                        <th class="py-3 px-4">Jenis Izin</th>
                        <th class="py-3 px-4">Rentang Waktu</th>
                        <th class="py-3 px-4">Guru Inval</th>
                        <th class="py-3 px-4">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-300">
                    @foreach($leaveRequests as $idx => $lr)
                        @php
                            $sub = $substitutes[$lr->id] ?? null;
                            $st = $statusMap[$lr->status] ?? null;
                        @endphp
                        <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                            <td class="py-3 px-4 text-slate-500 dark:text-slate-400">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $lr->applicant_name }}</div>
                                <div class="text-[11px] text-slate-600 dark:text-slate-300">{{ $lr->applicant_nip ?? '-' }} · Unit {{ $lr->unit_code }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $lr->leave_type_name }}</span>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">{{ $lr->total_days }} hari kerja</div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ \Carbon\Carbon::parse($lr->start_date)->translatedFormat('d M Y') }}</div>
                                <div class="text-[11px] text-slate-600 dark:text-slate-400">s.d. {{ \Carbon\Carbon::parse($lr->end_date)->translatedFormat('d M Y') }}</div>
                            </td>
                            <td class="py-3 px-4">
                                @if($sub)
                                    <div class="font-medium text-slate-900 dark:text-white">{{ $sub->substitute_name }}</div>
                                    @if($sub->status === 'acknowledged')
                                        <span class="flex items-center gap-1 text-[10px] text-emerald-600 dark:text-emerald-400"><i class="bi bi-check-circle-fill"></i> Dikonfirmasi</span>
                                    @else
                                        <span class="flex items-center gap-1 text-[10px] text-amber-600 dark:text-amber-400"><i class="bi bi-clock"></i> Menunggu Konfirmasi</span>
                                    @endif
                                @else
                                    <span class="text-[11px] italic text-slate-500 dark:text-slate-400">Tanpa inval</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($st)
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $st['class'] }}">
                                        <i class="bi {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold uppercase text-slate-600 dark:text-slate-400">{{ $lr->status }}</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('leaves.show', $lr->id) }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200">
                                    <span>Detail</span>
                                    <i class="bi bi-arrow-right"></i>
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</div>
@endsection
