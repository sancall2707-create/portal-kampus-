@extends('layouts.app')

@section('title', 'Akun Unit')

@php
    $inp = 'w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white dark:placeholder-slate-500';
    $lbl = 'mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300';
    $card = 'rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60';
@endphp

@section('content')
<div class="w-full space-y-5 px-4 pb-8 pt-5 sm:px-6 sm:pt-8 lg:px-8">

    <a href="{{ route('dashboard') }}" class="inline-flex h-9 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 transition dark:border-white/10 dark:bg-slate-800 dark:text-slate-300">
        <i class="bi bi-arrow-left"></i>
        <span>Kembali ke Menu Utama</span>
    </a>

    <div class="space-y-1.5">
        <h2 class="font-display text-2xl leading-tight text-slate-900 dark:text-white sm:text-3xl">Akun Unit</h2>
        <p class="max-w-xl text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
            Buat akun pegawai untuk unit {{ $units->pluck('code')->implode(' & ') }} dan perbarui kata sandi bila ada yang lupa.
        </p>
    </div>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            <ul class="ml-5 list-disc space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Buat akun --}}
    <details class="{{ $card }} p-4" @if($errors->has('nip') || $errors->has('name') || $errors->has('password') || $errors->has('role') || $errors->has('unit_id')) open @endif>
        <summary class="cursor-pointer text-sm font-bold text-slate-900 dark:text-white"><i class="bi bi-person-plus-fill"></i> Buat Akun Baru</summary>
        <form action="{{ route('unit-accounts.store') }}" method="POST" class="mt-4 grid grid-cols-1 gap-3.5 sm:grid-cols-2">
            @csrf
            <div><label class="{{ $lbl }}">Kode Akun</label><input name="nip" value="{{ old('nip') }}" required class="{{ $inp }}"></div>
            <div><label class="{{ $lbl }}">Nama Lengkap</label><input name="name" value="{{ old('name') }}" required class="{{ $inp }}"></div>
            <div><label class="{{ $lbl }}">Tanggal Lahir (untuk ucapan ulang tahun)</label><input type="date" name="birth_date" value="{{ old('birth_date') }}" required max="{{ now()->subDay()->format('Y-m-d') }}" class="{{ $inp }}"></div>
            <div><label class="{{ $lbl }}">Email (opsional)</label><input type="email" name="email" value="{{ old('email') }}" class="{{ $inp }}"></div>
            <div><label class="{{ $lbl }}">No. WhatsApp (opsional)</label><input name="phone_wa" value="{{ old('phone_wa') }}" class="{{ $inp }}"></div>
            <div>
                <label class="{{ $lbl }}">Peran</label>
                <select name="role" required class="{{ $inp }}">
                    @foreach($roles as $r)
                        <option value="{{ $r }}" @selected(old('role') === $r)>{{ ucfirst(str_replace('_', ' ', $r)) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="{{ $lbl }}">Unit</label>
                <select name="unit_id" required class="{{ $inp }}">
                    @foreach($units as $u)
                        <option value="{{ $u->id }}" @selected((int) old('unit_id') === $u->id)>{{ $u->code }}</option>
                    @endforeach
                </select>
            </div>
            <div><label class="{{ $lbl }}">Jabatan (opsional)</label><input name="job_title" value="{{ old('job_title') }}" class="{{ $inp }}"></div>
            <div><label class="{{ $lbl }}">Kata Sandi Awal (min. 8)</label><input type="text" name="password" required minlength="8" autocomplete="off" class="{{ $inp }}"></div>
            <div class="sm:col-span-2">
                <button class="h-11 w-full rounded-xl bg-brand px-5 text-sm font-bold shadow-brand active:scale-[.98] sm:w-auto">Simpan Akun</button>
            </div>
        </form>
    </details>

    {{-- Daftar --}}
    <form method="GET" class="flex gap-2">
        <input name="q" value="{{ $search }}" placeholder="Cari nama atau Kode Akun" class="{{ $inp }}">
        <button class="rounded-xl bg-slate-900 px-4 text-sm font-bold text-white dark:bg-white/10">Cari</button>
    </form>

    <div class="space-y-3">
        @forelse($users as $u)
            <div class="{{ $card }} p-4">
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ $u->name }}</p>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            {{ $u->nip }} · {{ ucfirst(str_replace('_', ' ', $u->roles->pluck('name')->first())) }} · {{ $u->units->pluck('code')->implode(' & ') }}
                            @if($u->status !== 'active') · <span class="text-rose-600">nonaktif</span> @endif
                        </p>
                    </div>
                </div>
                <form action="{{ route('unit-accounts.birth_date', $u->id) }}" method="POST" class="mt-3 flex items-end gap-2">
                    @csrf
                    <div class="flex-1">
                        <label class="{{ $lbl }}">Tanggal Lahir @if(! $u->birth_date)<span class="text-rose-600">(belum diisi)</span>@endif</label>
                        <input type="date" name="birth_date" required value="{{ $u->birth_date?->format('Y-m-d') }}" max="{{ now()->subDay()->format('Y-m-d') }}" class="{{ $inp }}">
                    </div>
                    <button class="h-[42px] shrink-0 rounded-xl border border-blue-300 bg-blue-50 px-4 text-xs font-bold text-blue-800 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">Simpan</button>
                </form>
                <form action="{{ route('unit-accounts.reset_password', $u->id) }}" method="POST" class="mt-3 flex gap-2"
                    onsubmit="return confirm('Perbarui kata sandi {{ e($u->name) }}?')">
                    @csrf
                    <input type="text" name="new_password" required minlength="8" autocomplete="off" placeholder="Kata sandi baru (min. 8)" class="{{ $inp }}">
                    <button class="shrink-0 rounded-xl border border-amber-300 bg-amber-50 px-4 text-xs font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">Reset</button>
                </form>
            </div>
        @empty
            <p class="text-center text-sm text-slate-500">Belum ada akun lain di unit Anda.</p>
        @endforelse
    </div>

    {{ $users->links() }}
</div>
@endsection
