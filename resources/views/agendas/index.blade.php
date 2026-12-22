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

    <!-- Unduh rekap Excel -->
    <details class="group overflow-hidden rounded-2xl border border-blue-100 bg-white shadow-sm dark:border-white/10 dark:bg-slate-800">
        <summary class="flex cursor-pointer list-none items-center gap-3 bg-gradient-to-r from-blue-950 to-blue-600 p-4 text-white [&::-webkit-details-marker]:hidden"><span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-white/15 text-lg"><i class="bi bi-file-earmark-arrow-down-fill"></i></span><span class="min-w-0 flex-1"><span class="block text-sm font-bold leading-tight">Unduh Rekap Agenda (Excel)</span><span class="block text-[11px] text-blue-100">Pilih periode, lalu simpan ke Excel</span></span><i class="bi bi-chevron-down text-sm transition-transform group-open:rotate-180"></i></summary>
        <form method="GET" action="{{ route('agendas.export') }}" class="grid grid-cols-2 gap-3 p-4 text-xs">
            <input type="hidden" name="category" value="{{ $category }}">
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Dari</span>
                <input type="date" name="dari" value="{{ now()->startOfMonth()->toDateString() }}" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white"></label>
            <label class="space-y-1"><span class="font-semibold text-slate-600 dark:text-slate-300">Sampai</span>
                <input type="date" name="sampai" value="{{ now()->endOfMonth()->toDateString() }}" class="h-10 w-full rounded-xl border border-slate-200 px-3 dark:border-white/10 dark:bg-slate-900 dark:text-white"></label>
            <button class="col-span-2 inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-900 to-blue-600 text-sm font-bold text-white shadow-md shadow-blue-600/20 active:scale-[.98]"><i class="bi bi-cloud-arrow-down-fill"></i> Unduh Excel (.xlsx)</button>
        </form>
    </details>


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

    <!-- Kalender bulanan -->
    <section id="cal" class="rounded-2xl border border-slate-200 bg-white p-3 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5">
        <div class="mb-3 flex items-center justify-between">
            <button type="button" id="cal-prev" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-600 active:scale-95 dark:border-white/10 dark:text-slate-300" aria-label="Bulan sebelumnya"><i class="bi bi-chevron-left"></i></button>
            <div class="text-center leading-tight">
                <div id="cal-title" class="text-sm font-bold text-slate-900 dark:text-white"></div>
                <button type="button" id="cal-today" class="mt-0.5 text-[11px] font-semibold text-blue-600 dark:text-blue-300">Hari ini</button>
            </div>
            <button type="button" id="cal-next" class="flex h-9 w-9 items-center justify-center rounded-xl border border-slate-200 text-slate-600 active:scale-95 dark:border-white/10 dark:text-slate-300" aria-label="Bulan berikutnya"><i class="bi bi-chevron-right"></i></button>
        </div>
        <div class="grid grid-cols-7 gap-1 text-center text-[10px] font-bold uppercase text-slate-500 dark:text-slate-400">
            <div>Sen</div><div>Sel</div><div>Rab</div><div>Kam</div><div>Jum</div><div class="text-red-500">Sab</div><div class="text-red-500">Min</div>
        </div>
        <div id="cal-grid" class="mt-1 grid grid-cols-7 gap-1"></div>
        <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-1 text-[10px] text-slate-600 dark:text-slate-300">
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-purple-500"></span>Kampus</span>
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-blue-500"></span>Unit</span>
            <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-emerald-500"></span>Pribadi</span>
        </div>
        <div id="cal-filter" class="mt-3 hidden items-center justify-between gap-2 rounded-xl bg-blue-50 px-3 py-2 text-xs text-blue-800 dark:bg-blue-500/10 dark:text-blue-200">
            <span>Agenda tanggal <b id="cal-filter-date"></b></span>
            <button type="button" id="cal-reset" class="font-bold underline">Tampilkan semua</button>
        </div>
    </section>

    <!-- Agenda List -->
    <div class="space-y-3.5">
        @forelse($agendas as $item)
            @php
                $start = \Carbon\Carbon::parse($item->start_at);
                $end = \Carbon\Carbon::parse($item->end_at);
                $isSameDay = $start->isSameDay($end);
            @endphp
            <article data-agenda data-start="{{ $start->toDateString() }}" data-end="{{ $end->toDateString() }}" class="rounded-2xl border {{ $item->blocks_booking ? 'border-amber-300 dark:border-amber-500/40 bg-amber-50/50 dark:bg-amber-950/20' : 'border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60' }} p-4 sm:p-5 shadow-card">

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

    <div id="cal-empty" class="hidden rounded-2xl border border-dashed border-slate-300 bg-white/40 p-8 text-center text-xs text-slate-600 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-300">Tidak ada agenda pada tanggal ini.</div>

</div>
@php
    $calEvents = $agendas->map(fn ($a) => [
        's' => \Carbon\Carbon::parse($a->start_at)->toDateString(),
        'e' => \Carbon\Carbon::parse($a->end_at)->toDateString(),
        'c' => $a->category,
    ])->values();
@endphp
<script nonce="{{ $cspNonce ?? '' }}">
(function () {
    var events = {!! json_encode($calEvents) !!};
    var months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
    var color = { campus: 'bg-purple-500', unit: 'bg-blue-500', personal: 'bg-emerald-500' };
    var pad = function (n) { return (n < 10 ? '0' : '') + n; };
    var ymd = function (d) { return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); };
    var now = new Date(), todayStr = ymd(now);
    var cur = new Date(now.getFullYear(), now.getMonth(), 1);
    var selected = null;
    var grid = document.getElementById('cal-grid');

    function cats(day) {
        var set = {};
        events.forEach(function (ev) { if (ev.s <= day && ev.e >= day) { set[ev.c] = true; } });
        return Object.keys(set);
    }

    function render() {
        document.getElementById('cal-title').textContent = months[cur.getMonth()] + ' ' + cur.getFullYear();
        var first = new Date(cur.getFullYear(), cur.getMonth(), 1);
        var offset = (first.getDay() + 6) % 7; // Senin = 0
        var days = new Date(cur.getFullYear(), cur.getMonth() + 1, 0).getDate();
        var html = '';
        for (var i = 0; i < offset; i++) { html += '<div></div>'; }
        for (var d = 1; d <= days; d++) {
            var str = cur.getFullYear() + '-' + pad(cur.getMonth() + 1) + '-' + pad(d);
            var dow = (offset + d - 1) % 7;
            var isToday = str === todayStr, isSel = str === selected;
            var cls = 'relative flex h-11 flex-col items-center justify-center rounded-xl text-xs font-semibold transition active:scale-95 ';
            if (isSel) { cls += 'bg-brand text-white shadow-brand'; }
            else if (isToday) { cls += 'border border-blue-500 text-blue-700 dark:text-blue-300'; }
            else { cls += (dow >= 5 ? 'text-red-500 ' : 'text-slate-800 dark:text-slate-100 ') + 'hover:bg-slate-100 dark:hover:bg-white/5'; }
            var dots = cats(str).map(function (c) { return '<span class="h-1.5 w-1.5 rounded-full ' + (isSel ? 'bg-white' : color[c] || 'bg-slate-400') + '"></span>'; }).join('');
            html += '<button type="button" data-day="' + str + '" class="' + cls + '"><span>' + d + '</span><span class="mt-0.5 flex h-1.5 gap-0.5">' + dots + '</span></button>';
        }
        grid.innerHTML = html;
    }

    function applyFilter() {
        var items = document.querySelectorAll('[data-agenda]');
        var shown = 0;
        items.forEach(function (el) {
            var ok = !selected || (el.dataset.start <= selected && el.dataset.end >= selected);
            el.classList.toggle('hidden', !ok);
            if (ok) { shown++; }
        });
        var box = document.getElementById('cal-filter');
        box.classList.toggle('hidden', !selected);
        box.classList.toggle('flex', !!selected);
        if (selected) {
            var p = selected.split('-');
            document.getElementById('cal-filter-date').textContent = parseInt(p[2], 10) + ' ' + months[parseInt(p[1], 10) - 1] + ' ' + p[0];
        }
        document.getElementById('cal-empty').classList.toggle('hidden', !(selected && shown === 0));
    }

    grid.addEventListener('click', function (e) {
        var b = e.target.closest('[data-day]');
        if (!b) { return; }
        selected = selected === b.dataset.day ? null : b.dataset.day;
        render(); applyFilter();
    });
    document.getElementById('cal-prev').onclick = function () { cur.setMonth(cur.getMonth() - 1); render(); };
    document.getElementById('cal-next').onclick = function () { cur.setMonth(cur.getMonth() + 1); render(); };
    document.getElementById('cal-today').onclick = function () { cur = new Date(now.getFullYear(), now.getMonth(), 1); render(); };
    document.getElementById('cal-reset').onclick = function () { selected = null; render(); applyFilter(); };
    render();
})();
</script>
@endsection
