@extends('layouts.app')

@section('title', 'Fasilitas & Reservasi — SIAP PL Deltamas')

@section('content')
@php
    $mainTabs = [
        'bookings' => ['label' => 'Peminjaman', 'icon' => 'bi-calendar-check'],
        'calendar' => ['label' => 'Kalender', 'icon' => 'bi-calendar-week-fill'],
        'catalog' => ['label' => 'Katalog', 'icon' => 'bi-building'],
    ];
    $statusTabs = [
        ['key' => 'all', 'route' => ['tab' => 'bookings', 'status' => 'all'], 'label' => 'Semua ('.$bookings->count().')', 'on' => 'bg-brand border-transparent text-white shadow-brand'],
        ['key' => 'pending_screening', 'route' => ['tab' => 'bookings', 'status' => 'pending_screening'], 'label' => 'Screening TU', 'on' => 'bg-cyan-600 border-transparent text-white'],
        ['key' => 'pending_unit', 'route' => ['tab' => 'bookings', 'status' => 'pending_unit'], 'label' => 'Menunggu Kepsek', 'on' => 'bg-amber-600 border-transparent text-white'],
        ['key' => 'pending_coordinator', 'route' => ['tab' => 'bookings', 'status' => 'pending_coordinator'], 'label' => 'Menunggu Koordinator', 'on' => 'bg-purple-600 border-transparent text-white'],
        ['key' => 'approved', 'route' => ['tab' => 'bookings', 'status' => 'approved'], 'label' => 'Disetujui', 'on' => 'bg-emerald-600 border-transparent text-white'],
        ['key' => 'rejected', 'route' => ['tab' => 'bookings', 'status' => 'rejected'], 'label' => 'Ditolak', 'on' => 'bg-rose-600 border-transparent text-white'],
    ];
    $statusMap = [
        'approved' => ['label' => 'Disetujui Sah', 'icon' => 'bi-qr-code', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'pending_screening' => ['label' => 'Screening TU', 'icon' => 'bi-search', 'class' => 'border-cyan-200 bg-cyan-50 text-cyan-800 dark:border-cyan-500/30 dark:bg-cyan-500/15 dark:text-cyan-300'],
        'pending_unit' => ['label' => 'Tier 1 (Kepsek)', 'icon' => 'bi-hourglass-split', 'class' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300'],
        'pending_coordinator' => ['label' => 'Tier 2 (Sarpras)', 'icon' => 'bi-hourglass-split', 'class' => 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/15 dark:text-purple-300'],
        'rejected' => ['label' => 'Ditolak', 'icon' => 'bi-x-circle', 'class' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300'],
    ];
@endphp
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5 min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                {{ $facilities->count() }} Fasilitas
            </span>
            <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Fasilitas & Reservasi</h2>
            <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
                Katalog sarana prasarana, kalender ketersediaan, dan e-surat izin resmi.
            </p>
        </div>

        <a href="{{ route('facilities.create') }}" class="inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98]">
            <i class="bi bi-calendar-plus-fill"></i>
            <span>Ajukan Peminjaman</span>
        </a>
    </div>


    @if(Auth::user()->hasAnyRole(['koordinator', 'tata_usaha', 'kepala_sekolah']))
    <details class="group overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm dark:border-white/10 dark:bg-slate-800">
        <summary class="flex cursor-pointer list-none items-center gap-3 bg-gradient-to-r from-blue-950 to-blue-600 p-4 text-white [&::-webkit-details-marker]:hidden"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-lg"><i class="bi bi-file-earmark-arrow-down-fill"></i></span><span class="min-w-0 flex-1"><span class="block text-sm font-bold leading-tight">Unduh Rekap Excel</span><span class="block text-[11px] text-blue-100">Pilih periode, lalu simpan ke Excel</span></span><i class="bi bi-chevron-down text-sm transition-transform group-open:rotate-180"></i></summary>
        <form method="GET" action="{{ route('facility-admin.export') }}" class="grid grid-cols-2 gap-3 p-4 text-xs">
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Dari</span>
                <input type="date" name="dari" value="{{ now()->startOfMonth()->toDateString() }}" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white"></label>
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Sampai</span>
                <input type="date" name="sampai" value="{{ now()->endOfMonth()->toDateString() }}" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white"></label>
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Jenis</span>
                <select name="kategori" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white">
                    <option value="all">Semua</option><option value="Ruang">Ruang</option><option value="Rohani">Rohani</option><option value="Kendaraan">Kendaraan</option><option value="Peralatan">Peralatan</option>
                </select></label>
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Status</span>
                <select name="status" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white">
                    <option value="all">Disetujui + menunggu</option><option value="approved">Disetujui saja</option><option value="rejected">Ditolak</option><option value="cancelled">Dibatalkan</option>
                </select></label>
            <button class="col-span-2 inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-900 to-blue-600 text-sm font-bold text-white shadow-md shadow-blue-600/20 active:scale-[.98]"><i class="bi bi-cloud-arrow-down-fill"></i> Unduh Excel (.xlsx)</button>
        </form>
    </details>
    @endif


    <!-- Segmented tabs -->
    <div class="grid grid-cols-3 gap-1 rounded-2xl bg-slate-100 p-1 text-xs dark:bg-slate-800/70">
        @foreach($mainTabs as $key => $t)
            <a href="{{ route('facilities.index', ['tab' => $key]) }}"
               class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl font-bold transition {{ $tab === $key ? 'bg-white text-blue-700 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}">
                <i class="bi {{ $t['icon'] }}"></i>
                <span>{{ $t['label'] }}</span>
            </a>
        @endforeach
    </div>

    @if($tab === 'bookings')
        <!-- TAB 1: DAFTAR PEMINJAMAN -->
        <div class="space-y-4">
            <div class="-mx-4 sm:mx-0 overflow-x-auto no-scrollbar fade-x">
                <div class="flex w-max items-center gap-2 px-4 sm:px-0 text-xs">
                    @foreach($statusTabs as $st)
                        <a href="{{ route('facilities.index', $st['route']) }}"
                           class="inline-flex h-9 items-center whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $statusFilter === $st['key'] ? $st['on'] : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">
                            {{ $st['label'] }}
                        </a>
                    @endforeach
                </div>
            </div>

            @if($bookings->isEmpty())
                <div class="rounded-2xl border border-dashed border-slate-300 bg-white/40 p-10 text-center text-slate-600 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
                    <i class="bi bi-inbox text-3xl"></i>
                    <div class="mt-2 text-xs font-semibold">Tidak ada data peminjaman fasilitas pada filter ini.</div>
                </div>
            @else
                <!-- Kartu (ponsel) -->
                <div class="space-y-3.5 md:hidden">
                    @foreach($bookings as $b)
                        @php $st = $statusMap[$b->status] ?? null; @endphp
                        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60">
                            <div class="flex flex-wrap items-center gap-1.5">
                                @if($st)
                                    <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $st['class'] }}">
                                        <i class="bi {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                    </span>
                                @endif
                                <span class="ml-auto text-[11px] font-bold text-blue-600 dark:text-blue-400">{{ $b->booking_code }}</span>
                            </div>

                            <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $b->facility_name }}</h3>
                            <p class="mt-0.5 text-[12px] text-slate-600 dark:text-slate-300">{{ $b->event_name ?? $b->purpose }}</p>
                            @if($b->destination)
                                <p class="mt-0.5 text-[11px] text-emerald-600 dark:text-emerald-400">Tujuan: {{ $b->destination }}</p>
                            @endif

                            <div class="mt-3 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                                <div class="min-w-0 flex-1 leading-tight">
                                    <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $b->requester_name }}</div>
                                    <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">PIC: {{ $b->pic_name ?? '-' }} ({{ $b->pic_phone ?? '-' }})</div>
                                </div>
                                <div class="shrink-0 text-right text-[11px] leading-tight text-slate-500 dark:text-slate-400">
                                    <div>{{ \Carbon\Carbon::parse($b->start_at)->translatedFormat('d M Y') }}</div>
                                    <div>{{ \Carbon\Carbon::parse($b->start_at)->format('H:i') }}–{{ \Carbon\Carbon::parse($b->end_at)->format('H:i') }}</div>
                                </div>
                            </div>

                            <div class="mt-3 grid gap-2 {{ $b->status === 'approved' ? 'grid-cols-2' : 'grid-cols-1' }}">
                                <a href="{{ route('facilities.show', $b->id) }}" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 transition dark:border-white/10 dark:bg-slate-800 dark:text-slate-200">
                                    Detail <i class="bi bi-arrow-right"></i>
                                </a>
                                @if($b->status === 'approved')
                                    <a href="{{ route('facilities.letter', $b->id) }}" target="_blank" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-brand text-xs font-bold transition active:scale-[.98]" title="Cetak Surat Izin">
                                        <i class="bi bi-printer-fill"></i> Surat
                                    </a>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Tabel (desktop / tablet) -->
                <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
                    <table class="w-full border-collapse text-left text-xs">
                        <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:border-white/10 dark:bg-slate-900 dark:text-slate-300">
                            <tr>
                                <th class="py-3 px-4">Kode / No. Surat</th>
                                <th class="py-3 px-4">Fasilitas / Acara</th>
                                <th class="py-3 px-4">Pemohon & PIC</th>
                                <th class="py-3 px-4">Jadwal</th>
                                <th class="py-3 px-4">Status</th>
                                <th class="py-3 px-4 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-300">
                            @foreach($bookings as $b)
                                @php $st = $statusMap[$b->status] ?? null; @endphp
                                <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                                    <td class="py-3 px-4 font-bold text-blue-600 dark:text-blue-400 whitespace-nowrap">
                                        {{ $b->booking_code }}
                                        @if($b->letter_number)
                                            <div class="text-[10px] font-normal text-slate-500 dark:text-slate-400">{{ $b->letter_number }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-bold text-slate-900 dark:text-white">{{ $b->facility_name }}</div>
                                        <div class="text-[11px] text-slate-600 dark:text-slate-300">{{ $b->event_name ?? $b->purpose }}</div>
                                        @if($b->destination)
                                            <div class="text-[10px] text-emerald-600 dark:text-emerald-400">Tujuan: {{ $b->destination }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4">
                                        <div class="font-medium text-slate-900 dark:text-white">{{ $b->requester_name }}</div>
                                        <div class="text-[11px] text-slate-600 dark:text-slate-300">PIC: {{ $b->pic_name ?? '-' }} ({{ $b->pic_phone ?? '-' }})</div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ \Carbon\Carbon::parse($b->start_at)->translatedFormat('d M Y') }}</div>
                                        <div class="text-[11px] text-slate-600 dark:text-slate-300">{{ \Carbon\Carbon::parse($b->start_at)->format('H:i') }} - {{ \Carbon\Carbon::parse($b->end_at)->format('H:i') }} WIB</div>
                                    </td>
                                    <td class="py-3 px-4 whitespace-nowrap">
                                        @if($st)
                                            <span class="inline-flex items-center gap-1 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $st['class'] }}">
                                                <i class="bi {{ $st['icon'] }}"></i> {{ $st['label'] }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3 px-4 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <a href="{{ route('facilities.show', $b->id) }}" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 text-[11px] font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200">
                                                <span>Detail</span> <i class="bi bi-arrow-right"></i>
                                            </a>
                                            @if($b->status === 'approved')
                                                <a href="{{ route('facilities.letter', $b->id) }}" target="_blank" class="inline-flex h-9 items-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 px-3.5 text-[11px] font-semibold text-blue-700 transition dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300" title="Cetak Surat Izin">
                                                    <i class="bi bi-printer-fill"></i> <span>Surat</span>
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

    @elseif($tab === 'calendar')
        <!-- TAB 2: KALENDER KETERSEDIAAN -->
        <div class="space-y-4">
            <!-- Legenda -->
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 rounded-2xl border border-slate-200 bg-white p-3.5 text-xs dark:border-white/10 dark:bg-slate-800/60">
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span><span class="text-slate-600 dark:text-slate-300">Tersedia</span></span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span><span class="text-slate-600 dark:text-slate-300">Diverifikasi</span></span>
                <span class="flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-500"></span><span class="text-slate-600 dark:text-slate-300">Dipesan sah</span></span>
                <span class="ml-auto text-[11px] text-slate-500 dark:text-slate-400"><i class="bi bi-arrow-left-right"></i> geser</span>
            </div>

            <!-- Grid Fasilitas x 7 Hari -->
            <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
                <table class="w-full border-collapse text-left text-xs">
                    <thead class="border-b border-slate-200 bg-slate-100 text-[11px] font-semibold uppercase tracking-wider text-slate-800 dark:border-white/10 dark:bg-slate-900 dark:text-slate-200">
                        <tr>
                            <th class="sticky left-0 z-10 min-w-[9.5rem] bg-slate-100 py-3 px-3 dark:bg-slate-900 sm:min-w-[12rem] sm:px-4">Fasilitas</th>
                            @foreach($calendarDays as $day)
                                <th class="min-w-[5.5rem] py-3 px-2 text-center {{ $day->isToday() ? 'bg-blue-100/70 text-blue-900 dark:bg-blue-950/80 dark:text-blue-300' : 'text-slate-700 dark:text-slate-300' }}">
                                    <div class="leading-tight">{{ $day->translatedFormat('D') }}</div>
                                    <div class="text-[10px] font-normal">{{ $day->format('d M') }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-300">
                        @foreach($facilities as $f)
                            <tr>
                                <td class="sticky left-0 z-10 bg-white py-3 px-3 dark:bg-slate-800 sm:px-4">
                                    <div class="font-bold leading-snug text-slate-900 dark:text-white">{{ $f->name }}</div>
                                    <div class="mt-0.5 text-[10px] text-slate-600 dark:text-slate-300">{{ $f->category_name }} · {{ $f->scope === 'campus' ? 'Kampus' : 'Unit ' . $f->unit_code }}</div>
                                </td>
                                @foreach($calendarDays as $day)
                                    @php
                                        $dayStr = $day->toDateString();
                                        $bookingsOnThisDay = $activeBookingsForCalendar->filter(function($b) use ($f, $dayStr) {
                                            if ($b->facility_id != $f->id) return false;
                                            $bStart = substr($b->start_at, 0, 10);
                                            $bEnd = substr($b->end_at, 0, 10);
                                            return ($dayStr >= $bStart && $dayStr <= $bEnd);
                                        });
                                    @endphp
                                    <td class="py-2.5 px-1.5 text-center align-middle {{ $day->isToday() ? 'bg-blue-50/50 dark:bg-blue-950/30' : '' }}">
                                        @if($bookingsOnThisDay->isEmpty())
                                            <a href="{{ route('facilities.create', ['facility_id' => $f->id]) }}" class="inline-flex min-h-[2rem] items-center gap-1 rounded-lg border border-emerald-200 bg-emerald-50 px-2 text-[10px] font-bold text-emerald-800 transition dark:border-emerald-500/30 dark:bg-emerald-950/40 dark:text-emerald-300" title="Fasilitas kosong - klik untuk pesan">
                                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                                                <span>Tersedia</span>
                                            </a>
                                        @else
                                            @foreach($bookingsOnThisDay as $bd)
                                                @if($bd->status === 'approved')
                                                    <div class="my-0.5 inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-2 py-1 text-[10px] font-bold text-rose-800 dark:border-rose-500/30 dark:bg-rose-950/50 dark:text-rose-300">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span><span>Dipesan</span>
                                                    </div>
                                                @else
                                                    <div class="my-0.5 inline-flex items-center gap-1 rounded-lg border border-amber-200 bg-amber-50 px-2 py-1 text-[10px] font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-950/50 dark:text-amber-300">
                                                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span><span>Verifikasi</span>
                                                    </div>
                                                @endif
                                            @endforeach
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

    @else
        <!-- TAB 3: KATALOG FASILITAS (FC-01) -->
        <div class="grid grid-cols-1 gap-3.5 md:grid-cols-2">
            @foreach($facilities as $f)
                <article class="space-y-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">{{ $f->category_name }}</span>
                                @if($f->scope === 'campus')
                                    <span class="rounded-full border border-purple-200 bg-purple-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/15 dark:text-purple-300">Kampus</span>
                                @else
                                    <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:border-white/10 dark:bg-slate-700 dark:text-slate-300">Unit {{ $f->unit_code }}</span>
                                @endif
                            </div>
                            <h3 class="break-words text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $f->name }}</h3>
                        </div>

                        @if($f->status === 'active')
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                                <i class="bi bi-check-circle-fill"></i> Siap
                            </span>
                        @else
                            <span class="inline-flex shrink-0 items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                                <i class="bi bi-tools"></i> Perawatan
                            </span>
                        @endif
                    </div>

                    <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                        {{ $f->description ?? 'Fasilitas resmi penunjang kegiatan Kampus Pangudi Luhur Deltamas.' }}
                    </p>

                    <div class="grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-[11px] text-slate-600 dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-300">
                        <div>Kapasitas<br><span class="font-bold text-slate-900 dark:text-white">{{ $f->capacity ? "~{$f->capacity} orang" : '-' }}</span></div>
                        <div>Akses<br><span class="font-bold text-slate-900 dark:text-white">{{ $f->visibility === 'public' ? 'Umum' : 'Internal' }}</span></div>
                    </div>

                    @if($f->rules_text)
                        <div class="rounded-xl border border-slate-100 bg-slate-50/60 p-3 text-[11px] leading-relaxed text-slate-600 dark:border-white/5 dark:bg-slate-900/50 dark:text-slate-300">
                            <strong class="text-slate-700 dark:text-slate-200">Tata Tertib:</strong> {{ $f->rules_text }}
                        </div>
                    @endif

                    <a href="{{ route('facilities.create', ['facility_id' => $f->id]) }}" class="inline-flex h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand text-xs font-bold transition active:scale-[.98]">
                        <i class="bi bi-calendar-plus"></i>
                        <span>Pilih Fasilitas Ini</span>
                    </a>
                </article>
            @endforeach
        </div>
    @endif

</div>
@endsection
