@extends('layouts.app')

@section('title', 'Profil Saya')

@php
    $inp = 'w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white dark:placeholder-slate-500';
    $lbl = 'mb-1 block text-xs font-bold text-slate-700 dark:text-slate-300';
    $card = 'rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60';
    $ro = 'w-full rounded-xl border border-slate-200 bg-slate-100 px-3.5 py-2.5 text-sm text-slate-600 dark:border-white/10 dark:bg-slate-900 dark:text-slate-400';
@endphp

@section('content')
<div class="mx-auto w-full max-w-2xl space-y-5 px-4 pb-8 pt-5 sm:px-6 sm:pt-8">

    <h2 class="font-display text-2xl leading-tight text-slate-900 dark:text-white sm:text-3xl">Profil Saya</h2>

    @if(session('success'))
        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('success') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            <ul class="ml-5 list-disc space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    <form action="{{ route('profile.update') }}" method="POST" enctype="multipart/form-data" class="{{ $card }} space-y-4 p-4 sm:p-5">
        @csrf
        <div class="flex items-center gap-4">
            @include('partials.avatar', ['u' => $user, 'size' => 'h-20 w-20 text-2xl'])
            <div class="min-w-0 flex-1">
                <label class="{{ $lbl }}">Foto Profil (JPG/PNG/WEBP, maks. 3 MB)</label>
                <input type="file" name="photo" accept="image/jpeg,image/png,image/webp"
                    class="block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-bold file:text-blue-700 dark:text-slate-300 dark:file:bg-blue-500/10 dark:file:text-blue-300">
            </div>
        </div>

        <div><label class="{{ $lbl }}">Nama Lengkap</label><input name="name" required maxlength="150" value="{{ old('name', $user->name) }}" class="{{ $inp }}"></div>
        <div class="grid gap-3.5 sm:grid-cols-2">
            <div><label class="{{ $lbl }}">Email</label><input type="email" name="email" maxlength="150" value="{{ old('email', $user->email) }}" class="{{ $inp }}"></div>
            <div><label class="{{ $lbl }}">No. WhatsApp</label><input name="phone_wa" maxlength="25" value="{{ old('phone_wa', $user->phone_wa) }}" class="{{ $inp }}"></div>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2">
            <div><label class="{{ $lbl }}">Kode Akun</label><input disabled value="{{ $user->nip }}" class="{{ $ro }} font-mono"></div>
            <div><label class="{{ $lbl }}">Unit</label><input disabled value="{{ $user->units->pluck('code')->implode(' & ') ?: '-' }}" class="{{ $ro }}"></div>
            <div><label class="{{ $lbl }}">Peran</label><input disabled value="{{ ucfirst(str_replace('_', ' ', $user->getRoleNames()->first() ?? '-')) }}" class="{{ $ro }}"></div>
            <div><label class="{{ $lbl }}">Tanggal Lahir</label><input disabled value="{{ $user->birth_date?->translatedFormat('j F Y') ?? '-' }}" class="{{ $ro }}"></div>
        </div>
        <p class="text-[11px] text-slate-500 dark:text-slate-400">Kode Akun, unit, peran, dan tanggal lahir diubah oleh kepala sekolah atau koordinator.</p>

        <button class="h-11 w-full rounded-xl bg-brand px-5 text-sm font-bold shadow-brand active:scale-[.98] sm:w-auto">Simpan Profil</button>
    </form>

    @if($user->photo_path)
        <form action="{{ route('profile.photo.remove') }}" method="POST" onsubmit="return confirm('Hapus foto profil?')">
            @csrf
            <button class="text-xs font-bold text-rose-600 dark:text-rose-400"><i class="bi bi-trash"></i> Hapus foto profil</button>
        </form>
    @endif

    <form action="{{ route('profile.password') }}" method="POST" class="{{ $card }} space-y-3.5 p-4 sm:p-5">
        @csrf
        <h3 class="text-sm font-bold text-slate-900 dark:text-white"><i class="bi bi-key-fill"></i> Ganti Kata Sandi</h3>
        @if(session('success_password'))
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">{{ session('success_password') }}</div>
        @endif
        <div><label class="{{ $lbl }}">Kata Sandi Saat Ini</label><input type="password" name="current_password" required autocomplete="current-password" class="{{ $inp }}"></div>
        <div class="grid gap-3.5 sm:grid-cols-2">
            <div><label class="{{ $lbl }}">Kata Sandi Baru (min. 8)</label><input type="password" name="new_password" required minlength="8" autocomplete="new-password" class="{{ $inp }}"></div>
            <div><label class="{{ $lbl }}">Ulangi Kata Sandi Baru</label><input type="password" name="new_password_confirmation" required minlength="8" autocomplete="new-password" class="{{ $inp }}"></div>
        </div>
        <button class="h-11 w-full rounded-xl border border-amber-300 bg-amber-50 px-5 text-sm font-bold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 sm:w-auto">Ganti Kata Sandi</button>
    </form>
</div>
@endsection
