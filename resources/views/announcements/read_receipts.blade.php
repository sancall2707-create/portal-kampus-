@extends('layouts.app')

@section('title', 'Laporan Keterbacaan — SIAP PL Deltamas')

@section('content')
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <a href="{{ route('announcements.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 transition dark:border-white/10 dark:bg-slate-800 dark:text-slate-300">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali ke Papan Siaran</span>
    </a>

    <!-- Ringkasan siaran -->
    <article class="rounded-2xl border {{ $announcement->is_urgent ? 'border-rose-300 dark:border-rose-500/40 bg-rose-50/60 dark:bg-rose-950/20' : 'border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60' }} p-4 sm:p-5 shadow-card">
        <div class="flex flex-wrap items-center gap-1.5">
            @if($announcement->scope === 'campus')
                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">Kampus</span>
            @else
                <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">Unit {{ $announcement->unit_code }}</span>
            @endif

            @if($announcement->is_urgent)
                <span class="rounded-full border border-rose-300 bg-rose-100 px-2.5 py-1 text-[10px] font-extrabold uppercase tracking-wide text-rose-700 dark:border-rose-500/40 dark:bg-rose-500/25 dark:text-rose-200">Penting</span>
            @endif
        </div>

        <p class="mt-3 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100 font-medium">{{ $announcement->body }}</p>

        <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold">{{ strtoupper(substr($announcement->sender_name, 0, 1)) }}</span>
            <div class="min-w-0 flex-1 leading-tight">
                <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $announcement->sender_name }}</div>
                <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $announcement->sender_title }}</div>
            </div>
            <div class="shrink-0 text-right text-[11px] leading-tight text-slate-500 dark:text-slate-400">
                <div>{{ \Carbon\Carbon::parse($announcement->publish_at)->translatedFormat('d M Y') }}</div>
                <div>{{ \Carbon\Carbon::parse($announcement->publish_at)->translatedFormat('H:i') }} WIB</div>
            </div>
        </div>
    </article>

    <!-- Metrics Cards (COM-02) -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60 p-3.5 space-y-1 shadow-card">
            <div class="text-[10px] uppercase tracking-wide text-slate-600 dark:text-slate-300 font-semibold">Total Target</div>
            <div class="text-xl font-bold text-slate-900 dark:text-white font-mono">{{ $totalRecipients }} <span class="text-xs text-slate-600 dark:text-slate-400">Pegawai</span></div>
        </div>
        <div class="rounded-2xl border border-emerald-200 dark:border-emerald-500/30 bg-emerald-50 dark:bg-emerald-500/10 p-3.5 space-y-1">
            <div class="text-[10px] uppercase tracking-wide text-emerald-700 dark:text-emerald-400 font-semibold">Sudah Membaca</div>
            <div class="text-xl font-bold text-emerald-800 dark:text-emerald-300 font-mono">{{ $readCount }} <span class="text-xs text-emerald-600 dark:text-emerald-400">Pegawai</span></div>
        </div>
        <div class="rounded-2xl border border-amber-200 dark:border-amber-500/30 bg-amber-50 dark:bg-amber-500/10 p-3.5 space-y-1">
            <div class="text-[10px] uppercase tracking-wide text-amber-700 dark:text-amber-400 font-semibold">Belum Membaca</div>
            <div class="text-xl font-bold text-amber-800 dark:text-amber-300 font-mono">{{ $unreadCount }} <span class="text-xs text-amber-600 dark:text-amber-400">Pegawai</span></div>
        </div>
        <div class="rounded-2xl border border-blue-200 dark:border-blue-500/30 bg-blue-50 dark:bg-blue-500/10 p-3.5 space-y-1">
            <div class="text-[10px] uppercase tracking-wide text-blue-700 dark:text-blue-400 font-semibold">Rasio Keterbacaan</div>
            <div class="text-xl font-bold text-blue-800 dark:text-blue-300 font-mono">{{ $readPercentage }}%</div>
        </div>
    </div>

    <!-- Progress Bar -->
    <div class="w-full bg-slate-200 dark:bg-slate-700 rounded-full h-2 overflow-hidden">
        <div class="bg-brand h-2 rounded-full transition-all duration-500" style="width: {{ $readPercentage }}%"></div>
    </div>

    <!-- Detailed Recipients Table -->
    <div class="space-y-3">
        <h3 class="font-display text-base text-slate-900 dark:text-white">
            Status Baca Per Pegawai
        </h3>

        <!-- Ponsel: kartu -->
        <ul class="space-y-2 sm:hidden">
            @foreach($recipients as $idx => $rec)
                <li class="flex items-center gap-3 rounded-2xl border {{ $rec->read_at ? 'border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60' : 'border-amber-200 dark:border-amber-500/30 bg-amber-50/50 dark:bg-amber-950/10' }} p-3 shadow-card">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold">{{ strtoupper(substr($rec->name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1 leading-tight">
                        <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $rec->name }}</div>
                        <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">{{ $rec->nip ?? '-' }} · {{ $rec->units_list ?? 'Kampus' }}</div>
                    </div>
                    <div class="shrink-0 text-right leading-tight">
                        @if($rec->read_at)
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-300"><i class="bi bi-check2-all"></i> Dibaca</span>
                            <div class="mt-0.5 text-[10px] text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::parse($rec->read_at)->translatedFormat('d M, H:i') }}</div>
                        @else
                            <span class="inline-flex items-center gap-1 text-[10px] font-bold uppercase text-amber-700 dark:text-amber-300"><i class="bi bi-clock"></i> Belum</span>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>

        <!-- Layar lebar: tabel -->
        <div class="hidden sm:block overflow-x-auto rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60 shadow-card">
            <table class="w-full text-left text-xs border-collapse">
                <thead class="bg-slate-50 dark:bg-slate-800/80 text-slate-700 dark:text-slate-300 uppercase tracking-wider text-[11px] border-b border-slate-200 dark:border-slate-700 font-semibold">
                    <tr>
                        <th class="py-3 px-4">No</th>
                        <th class="py-3 px-4">Kode Akun</th>
                        <th class="py-3 px-4">Nama Pegawai & Jabatan</th>
                        <th class="py-3 px-4">Unit Penempatan</th>
                        <th class="py-3 px-4">Status Keterbacaan</th>
                        <th class="py-3 px-4">Waktu Dibaca</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                    @foreach($recipients as $idx => $rec)
                        <tr class="hover:bg-slate-50 dark:hover:bg-slate-800/60 transition {{ $rec->read_at ? '' : 'bg-amber-50/40 dark:bg-amber-950/10' }}">
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-400">{{ $idx + 1 }}</td>
                            <td class="py-3 px-4 font-mono font-bold text-slate-900 dark:text-white">{{ $rec->nip ?? '-' }}</td>
                            <td class="py-3 px-4">
                                <div class="font-medium text-slate-900 dark:text-white">{{ $rec->name }}</div>
                                <div class="text-[11px] text-slate-600 dark:text-slate-300">{{ $rec->job_title ?? 'Staf' }}</div>
                            </td>
                            <td class="py-3 px-4 font-mono text-slate-600 dark:text-slate-300">
                                {{ $rec->units_list ?? 'Kampus' }}
                            </td>
                            <td class="py-3 px-4">
                                @if($rec->read_at)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] uppercase font-bold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">
                                        <i class="bi bi-check2"></i>
                                        <span>Sudah Dibaca</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded text-[10px] uppercase font-bold bg-amber-100 dark:bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-500/30">
                                        <i class="bi bi-clock"></i>
                                        <span>Belum Dibaca</span>
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-4 font-mono text-xs {{ $rec->read_at ? 'text-slate-700 dark:text-slate-300' : 'text-slate-600 dark:text-slate-400' }}">
                                @if($rec->read_at)
                                    {{ \Carbon\Carbon::parse($rec->read_at)->translatedFormat('d M Y, H:i:s') }} WIB
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

</div>
@endsection
