@extends('layouts.app')

@section('title', 'Kelola Tempat, Fasilitas & Kendaraan — SIAP PL Deltamas')

@section('content')
@php
    $inp = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 dark:border-white/10 dark:bg-slate-800 dark:text-white';
    $lbl = 'mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400';
    $statusLbl = ['active' => 'Aktif', 'maintenance' => 'Perawatan', 'inactive' => 'Nonaktif'];
    $statusCls = ['active' => 'bg-emerald-50 text-emerald-700 border-emerald-200', 'maintenance' => 'bg-amber-50 text-amber-700 border-amber-200', 'inactive' => 'bg-slate-100 text-slate-600 border-slate-200'];
    $isItem = $tab === 'fasilitas';
    $noun = $tabs[$tab]['label'];
@endphp
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">
    <div class="space-y-1.5">
        <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Kelola Tempat, Fasilitas &amp; Kendaraan</h2>
        <p class="text-[13px] text-slate-600 dark:text-slate-300 max-w-xl">Data induk yang muncul di katalog dan form peminjaman.</p>
    </div>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3 text-xs text-rose-700">
            <ul class="list-disc pl-4">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <div class="grid grid-cols-3 gap-1 rounded-2xl bg-slate-100 p-1 text-xs dark:bg-slate-800/70">
        @foreach($tabs as $key => $t)
            <a href="{{ route('facility-admin.index', ['tab' => $key]) }}"
               class="inline-flex h-10 items-center justify-center gap-1.5 rounded-xl font-bold transition {{ $tab === $key ? 'bg-white text-blue-700 shadow-sm dark:bg-slate-700 dark:text-white' : 'text-slate-500 dark:text-slate-400' }}">
                <i class="bi {{ $t['icon'] }}"></i><span>{{ $t['label'] }} ({{ $counts[$key] }})</span>
            </a>
        @endforeach
    </div>

    {{-- Tambah --}}
    <details class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60">
        <summary class="cursor-pointer text-sm font-bold text-blue-700 dark:text-blue-300"><i class="bi bi-plus-circle-fill"></i> Tambah {{ $noun }}</summary>
        <form method="POST" action="{{ route('facility-admin.store') }}" class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="tab" value="{{ $tab }}">
            @include('facility-admin.fields', ['row' => null, 'prefix' => 'new'])
            <button class="h-11 w-full rounded-xl bg-brand text-sm font-bold shadow-brand">Simpan</button>
        </form>
    </details>

    {{-- Daftar --}}
    @if($rows->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-xs font-semibold text-slate-600 dark:border-slate-800 dark:text-slate-400">Belum ada data {{ strtolower($noun) }}.</div>
    @else
        <div class="space-y-3">
            @foreach($rows as $r)
                @php $st = $isItem ? ($r->is_active ? 'active' : 'inactive') : $r->status; @endphp
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60">
                    <div class="flex items-start gap-2">
                        <div class="min-w-0 flex-1">
                            <h3 class="text-[15px] font-bold text-slate-900 dark:text-white">{{ $r->name }}</h3>
                            <p class="text-[12px] text-slate-500 dark:text-slate-400">
                                @if($isItem)
                                    Stok {{ $r->total_stock }} · {{ $r->unit_scope }}
                                @else
                                    {{ $r->category_name }} · {{ $r->scope === 'campus' ? 'Kampus' : 'Unit '.$r->unit_code }}
                                    @if($r->capacity) · {{ $r->capacity }} {{ $tab === 'kendaraan' ? 'kursi' : 'orang' }} @endif
                                    · {{ $r->visibility === 'public' ? 'Umum' : 'Internal' }}
                                @endif
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase {{ $statusCls[$st] }}">{{ $statusLbl[$st] }}</span>
                    </div>

                    <details class="mt-3 border-t border-slate-100 pt-3 dark:border-white/5">
                        <summary class="cursor-pointer text-xs font-semibold text-slate-600 dark:text-slate-300"><i class="bi bi-pencil-square"></i> Ubah</summary>
                        <form method="POST" action="{{ route('facility-admin.update', $r->id) }}" class="mt-3 space-y-3">
                            @csrf @method('PUT')
                            <input type="hidden" name="tab" value="{{ $tab }}">
                            @include('facility-admin.fields', ['row' => $r, 'prefix' => 'e'.$r->id])
                            <button class="h-10 w-full rounded-xl bg-brand text-xs font-bold">Simpan perubahan</button>
                        </form>
                        <form method="POST" action="{{ route('facility-admin.destroy', $r->id) }}" class="mt-2" onsubmit="return confirm('{{ $isItem ? 'Nonaktifkan' : 'Hapus' }} {{ addslashes($r->name) }}?')">
                            @csrf @method('DELETE')
                            <input type="hidden" name="tab" value="{{ $tab }}">
                            <button class="h-10 w-full rounded-xl border border-rose-200 bg-rose-50 text-xs font-bold text-rose-700">{{ $isItem ? 'Nonaktifkan' : 'Hapus' }}</button>
                        </form>
                    </details>
                </article>
            @endforeach
        </div>
    @endif
</div>
@endsection
