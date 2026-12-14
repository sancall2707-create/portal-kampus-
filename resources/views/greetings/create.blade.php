@extends('layouts.app')

@section('title', 'Buat Sapaan — SIAP PL Deltamas')

@section('content')
@php
    $in = 'w-full rounded-xl border border-slate-300 bg-slate-50 px-4 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-950/80 dark:text-white';
    $lb = 'mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300';
@endphp
<div class="w-full max-w-2xl space-y-5 px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8">
    @if(auth()->user()->hasRole('koordinator'))
        <div class="grid grid-cols-2 gap-1 rounded-xl border border-slate-200 bg-slate-100 p-1 text-center text-xs font-bold dark:border-white/10 dark:bg-slate-900/60">
            <a href="{{ route('announcements.create') }}" class="rounded-lg py-2 text-slate-600 dark:text-slate-300">Pengumuman</a>
            <span class="rounded-lg bg-white py-2 text-blue-700 shadow-sm dark:bg-slate-700 dark:text-white">Sapaan Koordinator</span>
        </div>
    @endif

    <div class="space-y-1.5">
        <a href="{{ route('greeting.show') }}" class="mb-3 inline-flex h-9 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300"><i class="bi bi-arrow-left"></i><span>Kembali</span></a>
        <h1 class="font-display text-2xl leading-tight text-slate-900 dark:text-white sm:text-3xl">Sapaan Koordinator</h1>
        <p class="max-w-xl text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">Tampil pertama kali di layar semua pegawai setiap aplikasi dibuka. Sapaan baru menggantikan yang lama.</p>
    </div>

    @if ($errors->any())
        <div class="space-y-1 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            @foreach ($errors->all() as $err)<p>- {{ $err }}</p>@endforeach
        </div>
    @endif

    <form action="{{ route('greeting.store') }}" method="POST" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-6">
        @csrf
        <div>
            <label for="title" class="{{ $lb }}">Judul</label>
            <input id="title" name="title" value="{{ old('title') }}" required maxlength="150" class="{{ $in }} h-11" placeholder="Shalom, selamat pagi semuanya">
        </div>
        <div>
            <label for="message" class="{{ $lb }}">Isi Sapaan</label>
            <textarea id="message" name="message" rows="6" required maxlength="1500" class="{{ $in }} py-3 leading-relaxed">{{ old('message') }}</textarea>
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="display_days" class="{{ $lb }}">Lama Tayang</label>
                <select id="display_days" name="display_days" class="{{ $in }} h-11">
                    @foreach([1 => '1 hari', 3 => '3 hari', 7 => '7 hari', 14 => '14 hari', 30 => '30 hari'] as $d => $l)
                        <option value="{{ $d }}" @selected(old('display_days', 1) == $d)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="cta_label" class="{{ $lb }}">Label Tombol</label>
                <input id="cta_label" name="cta_label" value="{{ old('cta_label') }}" maxlength="50" class="{{ $in }} h-11" placeholder="Masuk Beranda">
            </div>
        </div>

        <div class="space-y-3">
            <p class="{{ $lb }} mb-0">Info Penting (maks. 3, opsional)</p>
            @for($i = 0; $i < 3; $i++)
                <div class="space-y-2 rounded-xl border border-slate-200 p-3 dark:border-white/10">
                    <input name="highlights[{{ $i }}][title]" value="{{ old("highlights.$i.title") }}" maxlength="150" class="{{ $in }} h-10" placeholder="Judul info">
                    <input name="highlights[{{ $i }}][detail]" value="{{ old("highlights.$i.detail") }}" maxlength="255" class="{{ $in }} h-10" placeholder="Rincian singkat">
                    <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-300">
                        <input type="checkbox" name="highlights[{{ $i }}][is_urgent]" value="1" @checked(old("highlights.$i.is_urgent")) class="h-4 w-4 rounded border-slate-300 text-rose-600"> Tandai penting
                    </label>
                </div>
            @endfor
        </div>

        <button type="submit" class="bg-brand shadow-brand inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl text-sm font-bold transition active:scale-[.98]">
            <i class="bi bi-send-fill"></i><span>Tayangkan Sapaan</span>
        </button>
    </form>
</div>
@endsection
