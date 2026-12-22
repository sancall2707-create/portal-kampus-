@extends('layouts.app')

@section('title', $message->subject . ' — SIAP PL Deltamas')

@section('content')
<div class="w-full max-w-3xl px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header Actions -->
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('messages.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 transition dark:border-white/10 dark:bg-slate-800 dark:text-slate-300">
            <i class="bi bi-arrow-left"></i>
            <span>Kotak Pesan</span>
        </a>

        <form action="{{ route('messages.destroy', $message->id) }}" method="POST" onsubmit="return confirm('Hapus pesan ini dari riwayat Anda?');">
            @csrf
            @method('DELETE')
            <button type="submit" class="inline-flex h-9 items-center gap-1.5 rounded-full border border-rose-200 bg-rose-50 px-3.5 text-xs font-semibold text-rose-700 transition dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <i class="bi bi-trash3"></i>
                <span>Hapus Pesan</span>
            </button>
        </form>
    </div>

    <!-- Main Message Card -->
    <div class="bg-white dark:bg-slate-800/60 border border-slate-200 dark:border-white/10 rounded-2xl p-4 sm:p-6 space-y-5 shadow-card">
        
        <!-- Header Memo -->
        <div class="border-b border-slate-100 dark:border-white/5 pb-4 space-y-3">
            <div class="flex flex-col gap-1.5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">
                        <i class="bi bi-lock-fill"></i>
                        <span>{{ ucfirst($message->category) }}</span>
                    </span>
                    @if($batchRecipients && $batchRecipients->count() > 1)
                        <span class="rounded-full border border-purple-200 bg-purple-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/15 dark:text-purple-300">
                            {{ $batchRecipients->count() }} Penerima
                        </span>
                    @endif
                </div>
                
                <span class="text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $message->created_at->translatedFormat('l, d F Y · H:i') }} WIB
                </span>
            </div>

            <h1 class="font-display text-xl sm:text-3xl text-slate-900 dark:text-white leading-snug">
                {{ $message->subject }}
            </h1>
            @if($message->edited_at)
                <span class="text-[11px] italic text-slate-500 dark:text-slate-400">Diedit {{ $message->edited_at->translatedFormat('d M Y, H:i') }} WIB</span>
            @endif
        </div>

        <!-- Sender & Recipient Box -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-slate-50 dark:bg-slate-900/60 p-4 rounded-2xl border border-slate-200 dark:border-white/10 text-xs">
            <div class="space-y-1">
                <span class="text-slate-600 dark:text-slate-400 uppercase tracking-wider text-[10px] font-bold block">Pengirim</span>
                <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $message->sender->name }}</div>
                <div class="text-[11px] text-slate-600 dark:text-slate-300 font-mono">{{ $message->sender->nip ?? '-' }} · {{ $message->sender->job_title ?? 'Pegawai' }}</div>
            </div>

            <div class="space-y-1 border-t border-slate-200 pt-4 dark:border-white/10 sm:border-l sm:border-t-0 sm:pt-0 sm:pl-4">
                <span class="text-slate-600 dark:text-slate-400 uppercase tracking-wider text-[10px] font-bold block">Penerima</span>
                @if($user->id === $message->sender_id && $batchRecipients && $batchRecipients->count() > 1)
                    <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $batchRecipients->count() }} Pegawai Kampus</div>
                    <div class="text-[11px] text-slate-600 dark:text-slate-300 font-mono">Dikirim serentak (Salinan Privat Terpisah)</div>
                @else
                    <div class="font-bold text-slate-900 dark:text-white text-sm">{{ $message->recipient->name }}</div>
                    <div class="text-[11px] text-slate-600 dark:text-slate-300 font-mono">{{ $message->recipient->nip ?? '-' }} · {{ $message->recipient->job_title ?? 'Pegawai' }}</div>
                @endif
            </div>
        </div>

        <!-- Message Body -->
        <div class="space-y-2">
            <span class="text-xs uppercase font-bold text-slate-600 dark:text-slate-400 tracking-wider">Isi Pesan</span>
            <div class="p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-white/10 text-[15px] leading-relaxed text-slate-800 dark:text-slate-100 whitespace-pre-line font-sans">
                {{ $message->body }}
            </div>
        </div>

        @if($user->id === $message->sender_id)
            <details class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-slate-900/60">
                <summary class="cursor-pointer text-xs font-bold uppercase tracking-wider text-blue-700 dark:text-blue-300"><i class="bi bi-pencil-square mr-1"></i>Edit Pesan</summary>
                <form action="{{ route('messages.update', $message->id) }}" method="POST" class="mt-3 space-y-3">
                    @csrf
                    @method('PUT')
                    <input type="text" name="subject" maxlength="200" required value="{{ old('subject', $message->subject) }}" class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-white/10 dark:bg-slate-800 dark:text-white">
                    <textarea name="body" rows="6" maxlength="5000" required class="w-full rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm dark:border-white/10 dark:bg-slate-800 dark:text-white">{{ old('body', $message->body) }}</textarea>
                    @if($batchRecipients && $batchRecipients->count() > 1)
                        <p class="text-[11px] text-slate-500">Perubahan berlaku untuk semua {{ $batchRecipients->count() }} penerima.</p>
                    @endif
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-xl bg-brand px-4 text-sm font-bold">Simpan Perubahan</button>
                </form>
            </details>
        @endif

        <!-- Panel Status Tugas (khusus penerima instruksi) -->
        @if($user->id === $message->recipient_id && $message->isTask())
            @php
                $steps = [
                    ['key' => 'accepted',    'label' => 'Diterima',   'icon' => 'bi-hand-thumbs-up-fill', 'at' => $message->accepted_at],
                    ['key' => 'in_progress', 'label' => 'Dikerjakan', 'icon' => 'bi-gear-fill',           'at' => $message->started_at],
                    ['key' => 'done',        'label' => 'Selesai',    'icon' => 'bi-check-circle-fill',   'at' => $message->completed_at],
                ];
                $order = ['accepted' => 1, 'in_progress' => 2, 'done' => 3];
                $currentIdx = $order[$message->task_status] ?? 0;
                $nextMap = [
                    ''            => ['accepted',    'Terima Tugas',   'bi-hand-thumbs-up-fill'],
                    'accepted'    => ['in_progress', 'Kerjakan Tugas', 'bi-play-fill'],
                    'in_progress' => ['done',        'Tugas Selesai',  'bi-check2-circle'],
                ];
                $next = $nextMap[(string) $message->task_status] ?? null;
            @endphp
            <div class="rounded-2xl border border-blue-200 bg-blue-50/60 p-4 space-y-4 dark:border-blue-500/30 dark:bg-blue-950/20">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs uppercase font-bold tracking-wider text-blue-800 dark:text-blue-300"><i class="bi bi-list-task mr-1"></i>Status Tugas</span>
                    <span class="rounded-full bg-white px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:bg-slate-800 dark:text-blue-300">{{ $message->taskLabel() }}</span>
                </div>

                <ol class="grid grid-cols-3 gap-2">
                    @foreach($steps as $i => $st)
                        @php $reached = $currentIdx >= $i + 1; @endphp
                        <li class="rounded-xl border p-2.5 text-center {{ $reached ? 'border-emerald-300 bg-emerald-50 dark:border-emerald-500/40 dark:bg-emerald-500/10' : 'border-slate-200 bg-white dark:border-white/10 dark:bg-slate-800/60' }}">
                            <i class="bi {{ $st['icon'] }} text-lg {{ $reached ? 'text-emerald-600 dark:text-emerald-400' : 'text-slate-300 dark:text-slate-600' }}"></i>
                            <div class="mt-1 text-[11px] font-bold {{ $reached ? 'text-emerald-800 dark:text-emerald-300' : 'text-slate-500 dark:text-slate-400' }}">{{ $st['label'] }}</div>
                            <div class="text-[10px] font-mono text-slate-500 dark:text-slate-400">{{ $st['at'] ? $st['at']->format('d/m H:i') : '-' }}</div>
                        </li>
                    @endforeach
                </ol>

                @if($next)
                    <form action="{{ route('messages.task-status', $message->id) }}" method="POST">
                        @csrf
                        <input type="hidden" name="status" value="{{ $next[0] }}">
                        <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand text-sm font-bold transition active:scale-[.99]">
                            <i class="bi {{ $next[2] }}"></i><span>{{ $next[1] }}</span>
                        </button>
                    </form>
                @else
                    <div class="text-center text-xs font-semibold text-emerald-700 dark:text-emerald-400"><i class="bi bi-patch-check-fill mr-1"></i>Tugas telah diselesaikan.</div>
                @endif
            </div>
        @endif

        <!-- Recipient's Own Read Acknowledgement Status -->
        @if($user->id === $message->recipient_id)
            <div class="pt-3 border-t border-slate-100 dark:border-white/5 flex flex-col gap-2 sm:flex-row sm:items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-300">
                <div class="flex items-center gap-1.5 font-mono">
                    <i class="bi bi-shield-check text-emerald-500 text-base"></i>
                    <span>Terkonfirmasi: Pesan ini dapat dibaca oleh Anda, {{ $message->sender->name }}, dan Koordinator</span>
                </div>
                @if($message->isRead())
                    <div class="text-emerald-600 dark:text-emerald-400 font-mono text-[11px] flex items-center gap-1">
                        <i class="bi bi-check2-all text-sm font-bold"></i>
                        <span>Telah dibaca: {{ $message->read_at->translatedFormat('d M Y, H:i') }} WIB</span>
                    </div>
                @endif
            </div>
        @endif
    </div>

    <!-- Sender Tracking Panel (Hanya Tampil untuk Pengirim jika dikirim ke multi-penerima) -->
    @if($batchRecipients && $user->id === $message->sender_id)
        <div class="rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-slate-800/60 p-4 sm:p-5 space-y-4 shadow-card">
            <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 dark:border-white/5 pb-3">
                <h3 class="text-xs uppercase font-bold text-slate-700 dark:text-slate-300 tracking-wider flex items-center gap-1.5">
                    <i class="bi bi-people-fill text-blue-600 dark:text-blue-400"></i>
                    <span>Status Keterbacaan Penerima ({{ $batchRecipients->whereNotNull('read_at')->count() }} / {{ $batchRecipients->count() }} Dibaca)</span>
                </h3>
                <span class="text-[11px] font-mono font-bold text-emerald-600 dark:text-emerald-400">
                    {{ round(($batchRecipients->whereNotNull('read_at')->count() / max($batchRecipients->count(), 1)) * 100) }}% Selesai
                </span>
            </div>

            <div class="max-h-72 overflow-y-auto space-y-1.5 pr-1 text-xs">
                @foreach($batchRecipients as $br)
                    <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-900 dark:text-white truncate">{{ $br->recipient->name }}</div>
                            <div class="text-[10px] text-slate-600 dark:text-slate-300 font-mono truncate">
                                {{ $br->recipient->nip ?? '-' }} · {{ $br->recipient->job_title ?? 'Pegawai' }}
                            </div>
                        </div>

                        <div class="text-right shrink-0 space-y-1">
                            @if($br->isTask())
                                @php $tc = ['accepted'=>'bg-blue-100 text-blue-800 dark:bg-blue-500/20 dark:text-blue-300','in_progress'=>'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300','done'=>'bg-emerald-600 text-white'][$br->task_status] ?? 'bg-slate-200 text-slate-600 dark:bg-slate-800 dark:text-slate-400'; @endphp
                                <div><span class="inline-flex rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $tc }}">{{ $br->taskLabel() }}</span></div>
                            @endif
                            @if($br->read_at)
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 dark:bg-emerald-500/20 text-emerald-800 dark:text-emerald-300 font-mono">
                                    <i class="bi bi-check2-all"></i>
                                    <span>{{ $br->read_at->format('d/m H:i') }}</span>
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-mono">
                                    <i class="bi bi-clock"></i>
                                    <span>Belum Dibuka</span>
                                </span>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- One-Way Policy Notice -->
    <div class="p-4 rounded-2xl bg-slate-100 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 text-center text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
        <i class="bi bi-info-circle mr-1 text-blue-500"></i>
        <span>Sistem ini menerapkan prinsip <strong>One-Way Official Dispatch</strong> (komunikasi satu arah tanpa ruang balas-membalas) guna menjaga wibawa instruksi kedinasan.</span>
    </div>

</div>
@endsection
