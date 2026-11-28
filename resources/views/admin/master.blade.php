@extends('layouts.app')

@section('title', 'Data Induk & Pengaturan — Panel Koordinator')

@section('content')
<div class="w-full space-y-5 px-4 pb-8 pt-5 sm:px-6 sm:pt-8 lg:px-8">

    <div class="space-y-1.5">
        <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
            <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span> Pusat Kendali
        </span>
        <h2 class="font-display text-2xl leading-tight text-slate-900 dark:text-white sm:text-3xl">Data Induk &amp; Pengaturan</h2>
        <p class="max-w-2xl text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
            Struktur unit sekolah, tahun ajaran aktif, jenis perizinan, dan parameter sistem kampus.
        </p>
    </div>

    @include('admin.partials.nav', ['active' => 'master'])

    @if(session('success'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            <i class="bi bi-check-circle-fill"></i><span>{{ session('success') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            <ul class="ml-5 list-disc space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Unit sekolah --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60 overflow-hidden">
        <header class="border-b border-slate-100 px-4 py-4 dark:border-white/10 sm:px-5">
            <h3 class="font-display text-lg text-slate-900 dark:text-white">Struktur Unit Sekolah</h3>
            <p class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-400">Jenjang pendidikan di bawah naungan Kampus Pangudi Luhur Deltamas.</p>
        </header>
        <div class="grid grid-cols-1 gap-3 p-4 min-[420px]:grid-cols-2 lg:grid-cols-4">
            @foreach($units as $u)
                <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-white/5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-display text-base font-semibold text-slate-900 dark:text-white">{{ $u->code }}</span>
                        <span class="shrink-0 whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide {{ $u->is_active ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-slate-200 text-slate-700 dark:bg-white/10 dark:text-slate-300' }}">
                            {{ $u->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>
                    <p class="mt-1.5 text-[13px] leading-snug text-slate-700 dark:text-slate-300">{{ $u->name }}</p>
                    <p class="mt-2.5 text-[12px] font-semibold text-blue-700 dark:text-blue-300">{{ $u->staff_count }} pegawai aktif</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Tahun ajaran & semester aktif --}}
    <section class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60 p-4 sm:p-5">
        <h3 class="label-caps">Tahun Ajaran &amp; Semester Aktif</h3>
        <p class="mt-2 text-xs text-slate-600 dark:text-slate-300">
            Periode aktif menentukan konteks seluruh data akademik dan operasional kampus.
        </p>

        <form action="{{ route('admin.master.period') }}" method="POST" class="mt-4 grid gap-3.5 text-xs sm:grid-cols-3">
            @csrf
            <div>
                <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Tahun Ajaran</label>
                <select name="academic_year_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 dark:border-white/15 dark:bg-slate-950 dark:text-white">
                    @foreach($academicYears as $y)
                        <option value="{{ $y->id }}" @selected($y->is_active)>{{ $y->name }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Semester</label>
                <select name="semester_id" required class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 dark:border-white/15 dark:bg-slate-950 dark:text-white">
                    @foreach($semesters as $s)
                        <option value="{{ $s->id }}" @selected($s->is_active)>{{ ucfirst($s->name) }} &mdash; {{ $s->year_name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end">
                <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand px-4 text-sm font-bold shadow-brand transition active:scale-[.98]">
                    <i class="bi bi-calendar-check-fill"></i>
                    <span>Tetapkan Periode</span>
                </button>
            </div>
        </form>

        <div class="mt-4 grid gap-2 border-t border-slate-100 pt-4 text-xs dark:border-white/10 sm:grid-cols-2">
            @foreach($semesters as $s)
                <div class="flex items-start justify-between gap-3 rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/5">
                    <div class="min-w-0">
                        <p class="font-medium text-slate-800 dark:text-slate-200">{{ ucfirst($s->name) }} &mdash; {{ $s->year_name }}</p>
                        <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">
                            {{ \Carbon\Carbon::parse($s->start_date)->format('d/m/y') }} &ndash; {{ \Carbon\Carbon::parse($s->end_date)->format('d/m/y') }}
                        </p>
                    </div>
                    @if($s->is_active)
                        <span class="shrink-0 whitespace-nowrap rounded-full bg-emerald-100 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300">Aktif</span>
                    @endif
                </div>
            @endforeach
        </div>
    </section>

    {{-- Jenis perizinan & pengaturan sistem --}}
    <section class="grid gap-3.5 lg:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60 p-4 sm:p-5">
            <h3 class="label-caps">Jenis Perizinan Terdaftar</h3>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach($leaveTypes as $lt)
                    <li class="flex items-center gap-2 rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/5">
                        <i class="bi bi-file-earmark-check text-blue-600 dark:text-blue-300"></i>
                        <span class="font-medium text-slate-800 dark:text-slate-200">{{ $lt->name }}</span>
                    </li>
                @endforeach
            </ul>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60 p-4 sm:p-5">
            <h3 class="label-caps">Parameter Sistem</h3>
            <p class="mt-2 text-xs text-slate-600 dark:text-slate-300">Batas karakter, ukuran lampiran, dan aturan tampilan.</p>

            <div class="mt-4 space-y-2">
                @foreach($settings as $st)
                    <form action="{{ route('admin.master.setting') }}" method="POST"
                        class="flex flex-col gap-2 rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/5 sm:flex-row sm:items-center">
                        @csrf
                        <input type="hidden" name="setting_key" value="{{ $st->setting_key }}">
                        <div class="min-w-0 flex-1">
                            <p class="break-all font-mono text-[11px] font-semibold text-slate-800 dark:text-slate-200">{{ $st->setting_key }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $st->description ?? $st->setting_group }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text" name="setting_value" value="{{ $st->setting_value }}" required maxlength="500"
                                class="h-10 min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-3 font-mono text-xs text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white sm:w-28 sm:flex-none">
                            <button type="submit" class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-brand transition active:scale-[.98]" title="Simpan">
                                <i class="bi bi-check-lg"></i>
                            </button>
                        </div>
                    </form>
                @endforeach
            </div>
        </article>
    </section>
</div>
@endsection
