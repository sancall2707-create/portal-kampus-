@extends('layouts.app')

@section('title', 'Ajukan Perizinan — SIAP PL Deltamas')

@section('content')
@php
    $label = 'mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300';
    $field = 'w-full h-11 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-950/80 dark:text-white';
    $area = 'w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-3 text-sm leading-relaxed text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-950/80 dark:text-white dark:placeholder-slate-500';
@endphp
<div class="w-full max-w-2xl px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="space-y-1.5">
        <a href="{{ route('leaves.index') }}" class="inline-flex h-9 items-center gap-1.5 text-xs font-semibold text-slate-600 transition hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Izin</span>
        </a>
        <h1 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Pengajuan Izin / Sakit / Cuti</h1>
        <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">Diproses berjenjang secara digital dan otomatis terekam ke rekap kehadiran kampus.</p>
    </div>

    <!-- Alert Errors -->
    @if ($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <i class="bi bi-exclamation-triangle-fill text-rose-600 dark:text-rose-400"></i>
                <span>Pengajuan Gagal</span>
            </div>
            @foreach ($errors->all() as $err)
                <p>- {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <!-- Form (LV-01 s.d. LV-03) -->
    <form action="{{ route('leaves.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-6">
        @csrf

        <!-- Jenis Izin & Unit -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="leave_type_id" class="{{ $label }}">Jenis Ketidakhadiran</label>
                <select name="leave_type_id" id="leave_type_id" required class="{{ $field }}">
                    @foreach($leaveTypes as $lt)
                        <option value="{{ $lt->id }}" {{ old('leave_type_id') == $lt->id ? 'selected' : '' }}>
                            {{ $lt->name }} {{ $lt->requires_attachment ? '(Wajib Bukti Dokter)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="unit_id" class="{{ $label }}">Unit Kerja</label>
                <select name="unit_id" id="unit_id" required class="{{ $field }}">
                    @foreach($userUnits as $u)
                        <option value="{{ $u->id }}" {{ old('unit_id') == $u->id ? 'selected' : '' }}>
                            Unit {{ $u->code }} ({{ $u->name }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <!-- Rentang Waktu -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="start_date" class="{{ $label }}">Tanggal Mulai</label>
                <input type="date" name="start_date" id="start_date" value="{{ old('start_date', now()->toDateString()) }}" required class="{{ $field }}">
            </div>
            <div>
                <label for="end_date" class="{{ $label }}">Tanggal Selesai</label>
                <input type="date" name="end_date" id="end_date" value="{{ old('end_date', now()->toDateString()) }}" required class="{{ $field }}">
            </div>
        </div>

        <!-- Alasan Izin -->
        <div>
            <label for="reason" class="{{ $label }}">Alasan Ketidakhadiran</label>
            <textarea name="reason" id="reason" rows="3" required placeholder="Jelaskan keperluan atau kondisi sakit secara jelas..." class="{{ $area }}">{{ old('reason') }}</textarea>
        </div>

        <!-- Rencana KBM / Titipan Tugas (LV-03) -->
        <div>
            <div class="mb-1.5 flex flex-wrap items-center justify-between gap-x-3">
                <label for="substitute_plan" class="text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300">Rencana KBM / Titipan Tugas</label>
                <span class="text-[11px] text-slate-500 dark:text-slate-400">Khusus tenaga pendidik</span>
            </div>
            <textarea name="substitute_plan" id="substitute_plan" rows="3" placeholder="Rincian materi, tugas siswa, atau instruksi kerja untuk guru inval..." class="{{ $area }}">{{ old('substitute_plan') }}</textarea>
        </div>

        <!-- Unggah Bukti (LV-02) -->
        <div>
            <span class="{{ $label }}">Bukti Pendukung (Surat Dokter / Undangan Dinas)</span>
            <label for="attachment" class="block cursor-pointer rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-4 text-center transition hover:border-blue-500 dark:border-white/15 dark:bg-slate-900/40">
                <i class="bi bi-cloud-arrow-up text-2xl text-slate-500 dark:text-slate-400"></i>
                <span class="mt-1 block text-xs font-semibold text-blue-600 dark:text-blue-400">Pilih berkas dari perangkat</span>
                <input id="attachment" name="attachment" type="file" accept=".jpg,.jpeg,.png,.pdf" class="sr-only" onchange="showFileName(this)">
                <span id="fileNameDisplay" class="mt-1 block break-all text-[11px] text-slate-500 dark:text-slate-400">Format: PDF, PNG, JPG (Maks. 5 MB)</span>
            </label>
        </div>

        <!-- Submit -->
        <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand text-sm font-bold shadow-brand transition active:scale-[.98]">
            <i class="bi bi-send-fill"></i>
            <span>Kirim Pengajuan Izin</span>
        </button>
    </form>

</div>

<script nonce="{{ $cspNonce ?? '' }}">
    function showFileName(input) {
        const display = document.getElementById('fileNameDisplay');
        if (input.files && input.files[0]) {
            display.innerText = 'Berkas dipilih: ' + input.files[0].name;
            display.classList.add('text-emerald-500', 'font-bold');
        }
    }
</script>
@endsection
