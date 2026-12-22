@extends('layouts.app')

@section('title', 'Papan Informasi & Siaran — SIAP PL Deltamas')

@section('content')
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5 min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                {{ $announcements->count() }} Aktif
            </span>
            <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Papan Siaran Resmi</h2>
            <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
                Pengumuman satu arah tingkat Kampus dan Unit sekolah.
            </p>
        </div>

        @if($canCreateCampus || $canCreateUnit)
            <a href="{{ route('announcements.create') }}" class="inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98]">
                <i class="bi bi-plus-lg"></i>
                <span>Buat Siaran Baru</span>
            </a>
        @endif
    </div>


    <!-- Filter: satu baris, geser horizontal -->
    @php
        $tabs = ['all' => 'Semua', 'campus' => 'Kampus', 'unit' => 'Unit Saya'];
    @endphp
    <div class="-mx-4 sm:mx-0 overflow-x-auto no-scrollbar fade-x">
        <div class="flex w-max items-center gap-2 px-4 sm:px-0 text-xs">
            @foreach($tabs as $key => $label)
                <a href="{{ route('announcements.index', ['filter' => $key]) }}"
                   class="inline-flex h-9 items-center whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $filter === $key ? 'bg-brand border-transparent text-white shadow-brand' : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    <!-- Announcements Feed List -->
    <div class="space-y-3.5">
        @forelse($announcements as $item)
            @php
                $isRead = isset($readStatus[$item->id]) && $readStatus[$item->id] !== null;
                $canTrackReceipts = $user->can('announcement.readreceipt.view') || $item->sender_id === $user->id;
                $canEdit = $item->sender_id === $user->id;
                $canDelete = in_array($item->id, $deletableIds);
                $edited = \Carbon\Carbon::parse($item->updated_at)->gt(\Carbon\Carbon::parse($item->created_at)->addSeconds(5));
            @endphp
            <article class="rounded-2xl border {{ $item->is_urgent ? 'bg-rose-50/60 dark:bg-rose-950/20 border-rose-300 dark:border-rose-500/40' : 'bg-white dark:bg-slate-800/60 border-slate-200 dark:border-white/10' }} p-4 sm:p-5 shadow-card">

                <!-- Tag + waktu -->
                <div class="flex flex-wrap items-center gap-1.5">
                    @if($item->scope === 'campus')
                        <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">Kampus</span>
                    @else
                        <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">Unit {{ $item->unit_code }}</span>
                    @endif

                    @if($item->category === 'reminder')
                        <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Reminder</span>
                    @endif

                    @if($item->is_urgent)
                        <span class="rounded-full border border-rose-300 bg-rose-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-rose-700 dark:border-rose-500/40 dark:bg-rose-500/25 dark:text-rose-200">Penting</span>
                    @endif

                    @unless($isRead)
                        <span class="ml-auto inline-flex items-center gap-1 text-[10px] font-bold uppercase tracking-wide text-blue-600 dark:text-blue-300">
                            <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span> Baru
                        </span>
                    @endunless
                </div>

                <!-- Isi -->
                <p class="mt-3 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100 font-medium">{{ $item->body }}</p>

                <!-- Pengirim -->
                <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold">{{ strtoupper(substr($item->sender_name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1 leading-tight">
                        <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $item->sender_name }}</div>
                        <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $item->sender_title }}</div>
                    </div>
                    <div class="shrink-0 text-right text-[11px] leading-tight text-slate-500 dark:text-slate-400">
                        <div>{{ \Carbon\Carbon::parse($item->publish_at)->translatedFormat('d M Y') }}</div>
                        <div>{{ \Carbon\Carbon::parse($item->publish_at)->translatedFormat('H:i') }} WIB</div>
                    </div>
                </div>

                @if($edited)
                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400"><i class="bi bi-pencil"></i> Diedit {{ \Carbon\Carbon::parse($item->updated_at)->translatedFormat('d M H:i') }}</div>
                @endif

                @if($item->display_until)
                    <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400"><i class="bi bi-clock-history"></i> Tayang s.d. {{ \Carbon\Carbon::parse($item->display_until)->translatedFormat('d M') }}</div>
                @endif

                <!-- Aksi -->
                <div class="mt-3 grid gap-2 {{ $canTrackReceipts ? 'grid-cols-2' : 'grid-cols-1' }}">
                    @if($isRead)
                        <span class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-semibold text-emerald-700 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300">
                            <i class="bi bi-check2-all"></i> Sudah Dibaca
                        </span>
                    @else
                        <form action="{{ route('announcements.read', $item->id) }}" method="POST" class="contents">
                            @csrf
                            <button type="submit" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-brand text-xs font-bold transition active:scale-[.98]">
                                <i class="bi bi-check2"></i> Tandai Terbaca
                            </button>
                        </form>
                    @endif

                    @if($canTrackReceipts)
                        <a href="{{ route('announcements.receipts', $item->id) }}"
                           class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-slate-200 bg-white text-xs font-semibold text-slate-700 transition dark:border-white/10 dark:bg-slate-800 dark:text-slate-200"
                           title="Pantau daftar pegawai yang sudah dan belum membaca">
                            <i class="bi bi-bar-chart-fill text-blue-600 dark:text-blue-400"></i> Keterbacaan
                        </a>
                    @endif
                </div>

                @if($canEdit || $canDelete)
                    <div class="mt-2 grid gap-2 {{ ($canEdit && $canDelete) ? 'grid-cols-2' : 'grid-cols-1' }}">
                        @if($canEdit)
                            <a href="{{ route('announcements.edit', $item->id) }}" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-blue-200 bg-blue-50 text-xs font-bold text-blue-700 transition active:scale-[.98] dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                                <i class="bi bi-pencil-square"></i> Edit
                            </a>
                        @endif
                        @if($canDelete)
                            <form action="{{ route('announcements.destroy', $item->id) }}" method="POST" onsubmit="return confirm('Hapus pengumuman ini? Tindakan tidak dapat dibatalkan dari layar ini.')" class="contents">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl border border-rose-200 bg-rose-50 text-xs font-bold text-rose-700 transition active:scale-[.98] dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                                    <i class="bi bi-trash3"></i> Hapus
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </article>
        @empty
            <div class="text-center py-12 border border-dashed border-slate-300 dark:border-slate-800 rounded-2xl bg-white/40 dark:bg-slate-800/40 p-8 space-y-3">
                <i class="bi bi-inbox text-3xl text-slate-600 dark:text-slate-400"></i>
                <h3 class="text-sm font-bold text-slate-800 dark:text-white">Tidak ada siaran untuk kategori ini</h3>
                <p class="text-xs text-slate-600 dark:text-slate-300">Seluruh pengumuman resmi terbaru akan ditampilkan secara real-time di halaman ini.</p>
            </div>
        @endforelse
    </div>

</div>
@endsection
