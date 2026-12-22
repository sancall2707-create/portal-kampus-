@extends('layouts.app')

@section('title', 'Pesan — SIAP PL Deltamas')

@section('content')
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5 min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <i class="bi bi-people-fill text-[10px]"></i> Maks. 50 penerima
            </span>
            <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Pesan Satu Arah</h2>
            <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
                Kirim instruksi dan memo dinas secara privat ke individu atau kelompok staf.
            </p>
        </div>

        <a href="{{ route('messages.create') }}" class="inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98]">
            <i class="bi bi-pencil-square"></i>
            <span>Tulis Pesan</span>
        </a>
    </div>


    <!-- Segmented tabs -->
    <div class="grid {{ $isCoordinator ? 'grid-cols-3' : 'grid-cols-2' }} gap-1 rounded-2xl bg-slate-100 p-1 text-xs dark:bg-slate-800/70">
        <a href="{{ route('messages.index', ['tab' => 'inbox']) }}"
           class="inline-flex h-10 items-center justify-center gap-2 rounded-xl font-bold transition {{ $tab === 'inbox' ? 'bg-white text-blue-700 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}">
            <i class="bi bi-inbox-fill"></i>
            <span>Kotak Masuk</span>
            @if($unreadCount > 0)
                <span class="min-w-[18px] rounded-full bg-rose-500 px-1.5 text-center text-[10px] font-extrabold leading-[18px] text-white">{{ $unreadCount }}</span>
            @endif
        </a>
        <a href="{{ route('messages.index', ['tab' => 'sent']) }}"
           class="inline-flex h-10 items-center justify-center gap-2 rounded-xl font-bold transition {{ $tab === 'sent' ? 'bg-white text-blue-700 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}">
            <i class="bi bi-send-fill"></i>
            <span>Terkirim</span>
            <span class="text-[10px] text-slate-400">({{ count($sentBatches) }})</span>
        </a>
        @if($isCoordinator)
        <a href="{{ route('messages.index', ['tab' => 'all']) }}"
           class="inline-flex h-10 items-center justify-center gap-2 rounded-xl font-bold transition {{ $tab === 'all' ? 'bg-white text-blue-700 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}">
            <i class="bi bi-eye-fill"></i>
            <span>Semua</span>
        </a>
        @endif
    </div>

    @php
        $categoryBadges = [
            'arahan'     => 'bg-blue-100 dark:bg-blue-500/20 text-blue-800 dark:text-blue-300 border-blue-200 dark:border-blue-500/30',
            'instruksi'  => 'bg-purple-100 dark:bg-purple-500/20 text-purple-800 dark:text-purple-300 border-purple-200 dark:border-purple-500/30',
            'teguran'    => 'bg-rose-100 dark:bg-rose-500/20 text-rose-800 dark:text-rose-300 border-rose-200 dark:border-rose-500/30',
            'apresiasi'  => 'bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border-emerald-200 dark:border-emerald-500/30',
            'rahasia'    => 'bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-200 border-slate-300 dark:border-slate-600',
            'umum'       => 'bg-cyan-100 dark:bg-cyan-500/20 text-cyan-800 dark:text-cyan-300 border-cyan-200 dark:border-cyan-500/30',
        ];
    @endphp

    @if($tab === 'inbox')
        <!-- TAB KOTAK MASUK -->
        <div class="space-y-3">
            @forelse($inboxMessages as $m)
                @php
                    $isUnread = !$m->isRead();
                    $badgeClass = $categoryBadges[$m->category] ?? $categoryBadges['arahan'];
                @endphp

                <a href="{{ route('messages.show', $m->id) }}" class="block rounded-2xl border {{ $isUnread ? 'border-blue-300 dark:border-blue-500/50 bg-blue-50/50 dark:bg-blue-950/20' : 'border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60' }} p-4 shadow-card transition active:scale-[.99]">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $badgeClass }}">{{ $m->category }}</span>
                        <span class="inline-flex items-center gap-1 text-[11px] text-slate-500 dark:text-slate-400">
                            <i class="bi bi-lock-fill text-[10px] text-amber-500"></i> Rahasia
                        </span>
                        @if($isUnread)
                            <span class="ml-auto inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wide text-blue-600 dark:text-blue-300">
                                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span> Baru
                            </span>
                        @endif
                    </div>

                    <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $m->subject }}</h3>
                    @if($m->isTask())
                        <span class="mt-2 inline-flex items-center gap-1 rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $m->task_status === 'done' ? 'bg-emerald-600 text-white' : ($m->task_status ? 'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300' : 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300') }}"><i class="bi bi-list-task"></i>{{ $m->taskLabel() }}</span>
                    @endif

                    <div class="mt-3 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold">{{ strtoupper(substr($m->sender->name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1 leading-tight">
                            <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $m->sender->name }}</div>
                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $m->sender->job_title ?? 'Pegawai' }}</div>
                        </div>
                        <div class="shrink-0 text-right text-[11px] leading-tight text-slate-500 dark:text-slate-400">
                            <div>{{ $m->created_at->translatedFormat('d M Y') }}</div>
                            <div>{{ $m->created_at->translatedFormat('H:i') }}</div>
                        </div>
                        <i class="bi bi-chevron-right shrink-0 text-slate-400"></i>
                    </div>
                </a>
            @empty
                <div class="p-12 text-center rounded-3xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 space-y-2">
                    <i class="bi bi-chat-left-dots text-4xl"></i>
                    <div class="text-xs font-semibold">Tidak ada pesan masuk pada kotak ini.</div>
                </div>
            @endforelse
        </div>

    @elseif($tab === 'all' && $isCoordinator)
        <!-- TAB SEMUA PESAN (pemantauan koordinator, baca saja) -->
        <div class="space-y-3">
            @forelse($allBatches as $b)
                @php
                    $badgeClass = $categoryBadges[$b->category] ?? $categoryBadges['arahan'];
                    $recNames = $b->recipients->pluck('name')->toArray();
                    $displayRec = count($recNames) > 2 ? $recNames[0] . ', ' . $recNames[1] . ', dan ' . (count($recNames) - 2) . ' lainnya' : implode(', ', $recNames);
                @endphp
                <a href="{{ route('messages.show', $b->id) }}" class="block rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60 p-4 shadow-card transition active:scale-[.99]">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $badgeClass }}">{{ $b->category }}</span>
                        <span class="inline-flex items-center gap-1 text-[11px] text-slate-500 dark:text-slate-400"><i class="bi bi-people-fill text-[10px]"></i> {{ $b->total_recipients }} penerima</span>
                    </div>
                    <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $b->subject }}</h3>
                    <div class="mt-3 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                        <div class="min-w-0 flex-1 leading-tight">
                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">Dari: <span class="font-bold text-slate-800 dark:text-slate-100">{{ $b->sender->name ?? '-' }}</span></div>
                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">Kepada: <span class="font-bold text-slate-800 dark:text-slate-100">{{ $displayRec }}</span></div>
                        </div>
                        <div class="shrink-0 text-right text-[11px] leading-tight">
                            <div class="{{ $b->read_count > 0 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500 dark:text-slate-400' }}"><i class="bi bi-check2-all"></i> {{ $b->read_count }}/{{ $b->total_recipients }}</div>
                            <div class="text-slate-500 dark:text-slate-400">{{ $b->created_at->translatedFormat('d M, H:i') }}</div>
                        </div>
                        <i class="bi bi-chevron-right shrink-0 text-slate-400"></i>
                    </div>
                </a>
            @empty
                <div class="p-12 text-center rounded-3xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 text-xs font-semibold">Belum ada pesan.</div>
            @endforelse
        </div>

    @else
        <!-- TAB PESAN TERKIRIM (Bisa Multi-Penerima s.d 50 Orang) -->
        <div class="space-y-3">
            @forelse($sentBatches as $b)
                @php
                    $badgeClass = $categoryBadges[$b->category] ?? $categoryBadges['arahan'];
                    $recNames = $b->recipients->pluck('name')->toArray();
                    $displayRec = count($recNames) > 2 
                        ? $recNames[0] . ', ' . $recNames[1] . ', dan ' . (count($recNames) - 2) . ' lainnya' 
                        : implode(', ', $recNames);
                @endphp

                <a href="{{ route('messages.show', $b->id) }}" class="block rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60 p-4 shadow-card transition active:scale-[.99]">
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $badgeClass }}">{{ $b->category }}</span>
                        <span class="inline-flex items-center gap-1 text-[11px] text-slate-500 dark:text-slate-400">
                            <i class="bi bi-people-fill text-[10px]"></i> {{ $b->total_recipients }} penerima
                        </span>
                    </div>

                    <h3 class="mt-2.5 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $b->subject }}</h3>

                    <div class="mt-3 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                        <div class="min-w-0 flex-1 leading-tight">
                            <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">Kepada</div>
                            <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $displayRec }}</div>
                        </div>
                        <div class="shrink-0 text-right text-[11px] leading-tight">
                            <div class="{{ $b->read_count > 0 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500 dark:text-slate-400' }}"><i class="bi bi-check2-all"></i> {{ $b->read_count }}/{{ $b->total_recipients }}</div>
                            @if($b->category === 'instruksi')<div class="text-blue-600 dark:text-blue-300 font-bold"><i class="bi bi-list-task"></i> {{ $b->done_count }}/{{ $b->total_recipients }} selesai</div>@endif
                            <div class="text-slate-500 dark:text-slate-400">{{ $b->created_at->translatedFormat('d M, H:i') }}</div>
                        </div>
                        <i class="bi bi-chevron-right shrink-0 text-slate-400"></i>
                    </div>
                </a>
            @empty
                <div class="p-12 text-center rounded-3xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-400 space-y-2">
                    <i class="bi bi-send-x text-4xl"></i>
                    <div class="text-xs font-semibold">Belum ada pesan yang Anda kirimkan.</div>
                </div>
            @endforelse
        </div>
    @endif

</div>
@endsection
