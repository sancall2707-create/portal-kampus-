@extends('layouts.app')

@section('title', 'Edit Pengumuman — SIAP PL Deltamas')

@section('content')
@php
    $dayOptions = [1 => '1 Hari (24 Jam)', 3 => '3 Hari', 7 => '7 Hari (1 Pekan)', 14 => '14 Hari (2 Pekan)', 30 => '30 Hari (1 Bulan)'];
    $selDays = old('display_days', $currentDays);
@endphp
<div class="w-full max-w-2xl px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <div class="space-y-1.5">
        <a href="{{ route('announcements.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 transition dark:border-white/10 dark:bg-slate-800 dark:text-slate-300 mb-3">
            <i class="bi bi-arrow-left"></i>
            <span>Batal & Kembali ke Papan Siaran</span>
        </a>
        <h1 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Edit Pengumuman</h1>
        <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
            Target: <strong>{{ $announcement->scope === 'campus' ? 'Seluruh Kampus' : 'Unit '.($unit->code ?? '-') }}</strong>. Target penerima tidak dapat diubah; buat siaran baru bila perlu target lain.
        </p>
    </div>

    @if ($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <i class="bi bi-exclamation-triangle-fill text-rose-600 dark:text-rose-400"></i>
                <span>Perubahan Gagal Disimpan</span>
            </div>
            @foreach ($errors->all() as $err)
                <p>- {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('announcements.update', $announcement->id) }}" method="POST" class="bg-white dark:bg-slate-800/60 border border-slate-200 dark:border-white/10 rounded-2xl p-4 sm:p-6 space-y-5 shadow-card">
        @csrf
        @method('PUT')

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="category" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Kategori Pesan</label>
                <select name="category" id="category" class="w-full h-11 px-4 bg-slate-50 dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    <option value="new" {{ old('category', $announcement->category) === 'new' ? 'selected' : '' }}>Pesan Baru</option>
                    <option value="reminder" {{ old('category', $announcement->category) === 'reminder' ? 'selected' : '' }}>Reminder (Pengingat)</option>
                </select>
            </div>

            <div>
                <label for="display_days" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider mb-1.5">Durasi Penayangan</label>
                <select name="display_days" id="display_days" class="w-full h-11 px-4 bg-slate-50 dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 rounded-xl text-sm text-slate-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-blue-500">
                    @if($selDays && !isset($dayOptions[(int) $selDays]))
                        <option value="{{ (int) $selDays }}" selected>{{ (int) $selDays }} Hari</option>
                    @endif
                    @foreach($dayOptions as $val => $label)
                        <option value="{{ $val }}" {{ (int) $selDays === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="text-[11px] text-slate-600 dark:text-slate-400 mt-1">Dihitung dari waktu tayang awal.</p>
            </div>
        </div>

        <div>
            <div class="flex items-center justify-between mb-1.5">
                <label for="body" class="block text-xs font-bold text-slate-700 dark:text-slate-300 uppercase tracking-wider">Isi Pengumuman</label>
                <span class="text-[11px] font-mono text-slate-600 dark:text-slate-300"><span id="charCount">0</span> / {{ $maxChars }} Karakter</span>
            </div>
            <textarea name="body" id="body" rows="4" maxlength="{{ $maxChars }}" required oninput="updateCharCount(this.value)"
                class="w-full px-4 py-3 bg-slate-50 dark:bg-slate-950/80 border border-slate-300 dark:border-slate-700 rounded-2xl text-sm text-slate-900 dark:text-white placeholder-slate-400 dark:placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-500 transition leading-relaxed">{{ old('body', $announcement->body) }}</textarea>
        </div>

        <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-white/10 flex items-center justify-between gap-3">
            <div>
                <div class="text-xs font-bold text-slate-900 dark:text-white">Tandai Sebagai Pesan PENTING (Urgent)</div>
                <div class="text-[11px] text-slate-600 dark:text-slate-300">Sorotan merah dan diprioritaskan di daftar teratas.</div>
            </div>
            <label class="relative inline-flex items-center cursor-pointer shrink-0">
                <input type="checkbox" name="is_urgent" value="1" {{ old('is_urgent', $announcement->is_urgent) ? 'checked' : '' }} class="sr-only peer">
                <div class="w-11 h-6 bg-slate-300 dark:bg-slate-700 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-rose-600"></div>
            </label>
        </div>

        <div class="pt-2">
            <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand text-sm font-bold shadow-brand transition active:scale-[.98]">
                <i class="bi bi-check2-circle"></i>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    function updateCharCount(text) {
        document.getElementById('charCount').innerText = text.length;
    }
    window.addEventListener('load', function () {
        const el = document.getElementById('body');
        if (el) updateCharCount(el.value);
    });
</script>
@endsection
