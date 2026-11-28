@extends('layouts.app')

@section('title', 'Kalender & Agenda — SIAP PL Deltamas')

@section('content')
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5 min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                {{ $agendas->count() }} Kegiatan
            </span>
            <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Kalender Agenda Kampus</h2>
            <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
                Jadwal resmi acara kampus, unit sekolah, dan agenda pribadi.
            </p>
        </div>

        @if($canCreate)
            <a href="{{ route('agendas.create') }}" class="inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98]">
                <i class="bi bi-plus-lg"></i>
                <span>Jadwalkan Agenda</span>
            </a>
        @endif
    </div>

    <!-- Success Alert -->
    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-xs flex items-center gap-2">
            <i class="bi bi-check-circle-fill text-emerald-600 dark:text-emerald-400"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Filter: satu baris, geser horizontal -->
    @php
        $tabs = [
            'all' => ['label' => 'Semua', 'active' => 'bg-brand border-transparent text-white shadow-brand'],
            'campus' => ['label' => 'Kampus', 'active' => 'bg-purple-600 border-transparent text-white shadow-sm'],
            'unit' => ['label' => 'Unit', 'active' => 'bg-brand border-transparent text-white shadow-brand'],
            'personal' => ['label' => 'Pribadi', 'active' => 'bg-emerald-600 border-transparent text-white shadow-sm'],
        ];
    @endphp
    <div class="-mx-4 sm:mx-0 overflow-x-auto no-scrollbar fade-x">
        <div class="flex w-max items-center gap-2 px-4 sm:px-0 text-xs">
            @foreach($tabs as $key => $tab)
                <a href="{{ route('agendas.index', ['category' => $key]) }}"
                   class="inline-flex h-9 items-center whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $category === $key ? $tab['active'] : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Agenda List -->
    <div class="space-y-3.5">
        @forelse($agendas as $item)
            @php
                $start = \Carbon\Carbon::parse($item->start_at);
                $end = \Carbon\Carbon::parse($item->end_at);
                $isSameDay = $start->isSameDay($end);
            @endphp
            <article class="rounded-2xl border {{ $item->blocks_booking ? 'border-amber-300 dark:border-amber-500/40 bg-amber-50/50 dark:bg-amber-950/20' : 'border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60' }} p-4 sm:p-5 shadow-card">

                <!-- Tag -->
                <div class="flex flex-wrap items-center gap-1.5">
                    @if($item->category === 'campus')
                        <span class="rounded-full border border-purple-200 bg-purple-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/15 dark:text-purple-300">Kampus</span>
                    @elseif($item->category === 'unit')
                        <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">Unit {{ $item->unit_code }}</span>
                    @else
                        <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Pribadi</span>
                    @endif

                    @if($item->blocks_booking)
                        <span class="inline-flex items-center gap-1 rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300" title="Agenda ini mengunci fasilitas kampus sehingga menolak reservasi lain yang bentrok">
                            <i class="bi bi-lock-fill"></i> Blokir Reservasi
                        </span>
                    @endif
                </div>

                <!-- Judul -->
                <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $item->title }}</h3>
                @if($item->description)
                    <p class="mt-1 text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">{{ $item->description }}</p>
                @endif

                <!-- Waktu & lokasi -->
                <div class="mt-3 space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                    <div class="flex items-start gap-2">
                        <i class="bi bi-clock-fill mt-0.5 shrink-0 text-emerald-600 dark:text-emerald-400"></i>
                        @if($isSameDay)
                            <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $start->translatedFormat('d M Y') }} · {{ $start->format('H:i') }} - {{ $end->format('H:i') }} WIB</span>
                        @else
                            <span class="font-semibold text-slate-800 dark:text-slate-100">{{ $start->translatedFormat('d M H:i') }} s.d. {{ $end->translatedFormat('d M H:i') }} WIB</span>
                        @endif
                    </div>
                    <div class="flex items-start gap-2">
                        <i class="bi bi-geo-alt-fill mt-0.5 shrink-0 text-blue-600 dark:text-blue-400"></i>
                        <span class="min-w-0">{{ $item->facility_name ?? ($item->location_text ?? 'Kampus PL Deltamas') }}</span>
                    </div>
                </div>

                <!-- Penyelenggara -->
                <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold">{{ strtoupper(substr($item->creator_name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1 leading-tight">
                        <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $item->creator_name }}</div>
                        <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $item->creator_title }}</div>
                    </div>
                </div>
            </article>
        @empty
            <div class="text-center py-12 border border-dashed border-slate-300 dark:border-slate-800 rounded-2xl bg-white/40 dark:bg-slate-800/40 p-8 space-y-3">
                <i class="bi bi-calendar-x text-3xl text-slate-600 dark:text-slate-400"></i>
                <h3 class="text-sm font-bold text-slate-800 dark:text-white">Tidak ada agenda untuk kategori ini</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300">Agenda kegiatan baru yang ditambahkan pimpinan atau panitia akan otomatis tampil di kalender ini.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
