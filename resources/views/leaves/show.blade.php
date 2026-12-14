@extends('layouts.app')

@section('title', 'Detail Perizinan — SIAP PL Deltamas')

@section('content')
@php
    $statusMap = [
        'approved' => ['label' => 'Disetujui Resmi', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'pending_unit' => ['label' => 'Menunggu Kepala Sekolah', 'class' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300'],
        'pending_coordinator' => ['label' => 'Menunggu Koordinator', 'class' => 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/15 dark:text-purple-300'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300'],
    ];
    $st = $statusMap[$leave->status] ?? null;
    $label = 'mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300';
    $field = 'w-full h-11 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-900 dark:text-white';
    $card = 'rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5';
    $caption = 'text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400';
@endphp
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="space-y-2">
        <a href="{{ route('leaves.index') }}" class="inline-flex h-9 items-center gap-1.5 text-xs font-semibold text-slate-600 transition hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Daftar Izin</span>
        </a>
        @if($st)
            <div>
                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $st['class'] }}">{{ $st['label'] }}</span>
            </div>
        @endif
    </div>


    <!-- Card 1: Informasi Permohonan -->
    <section class="{{ $card }} space-y-4">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Permohonan Izin Pegawai</span>
            <h1 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">{{ $leave->applicant_name }}</h1>
            <p class="text-xs text-slate-600 dark:text-slate-300">Kode Akun {{ $leave->applicant_nip ?? '-' }} · Unit {{ $leave->unit_code }} ({{ $leave->applicant_title }})</p>
        </div>

        <div class="grid grid-cols-2 gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-white/10 dark:bg-slate-900/60">
            <div>
                <div class="{{ $caption }}">Diajukan</div>
                <div class="mt-0.5 font-semibold text-slate-900 dark:text-white">{{ \Carbon\Carbon::parse($leave->submitted_at)->translatedFormat('d M Y, H:i') }} WIB</div>
            </div>
            <div>
                <div class="{{ $caption }}">Durasi</div>
                <div class="mt-0.5 font-bold text-blue-600 dark:text-blue-400">{{ $leave->total_days }} hari kerja</div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1">
                <div class="{{ $caption }}">Jenis Izin</div>
                <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $leave->leave_type_name }}</div>
            </div>
            <div class="space-y-1">
                <div class="{{ $caption }}">Rentang Tanggal</div>
                <div class="text-sm font-bold text-slate-900 dark:text-white">
                    {{ \Carbon\Carbon::parse($leave->start_date)->translatedFormat('d M Y') }} s.d. {{ \Carbon\Carbon::parse($leave->end_date)->translatedFormat('d M Y') }}
                </div>
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="{{ $caption }}">Alasan Ketidakhadiran</div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm leading-relaxed text-slate-800 dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200">{{ $leave->reason }}</div>
        </div>

        @if($leave->substitute_plan)
            <div class="space-y-1.5">
                <div class="{{ $caption }}">Rencana KBM / Titipan Tugas Guru Inval</div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm leading-relaxed text-slate-800 dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200">{{ $leave->substitute_plan }}</div>
            </div>
        @endif

        @if($attachment)
            <div class="space-y-1.5">
                <div class="{{ $caption }}">Lampiran Berkas Pendukung</div>
                <a href="{{ route('leaves.attachment', $leave->id) }}" target="_blank" class="inline-flex min-h-[2.75rem] max-w-full items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-blue-600 transition dark:border-white/10 dark:bg-slate-800 dark:text-blue-300">
                    <i class="bi bi-paperclip shrink-0 text-sm"></i>
                    <span class="min-w-0 truncate">{{ $attachment->original_name }}</span>
                    <i class="bi bi-box-arrow-up-right shrink-0 text-[10px] text-slate-500 dark:text-slate-400"></i>
                </a>
            </div>
        @endif
    </section>

    <!-- Card 2: Guru Pengganti (LV-05) -->
    @if($substitute)
        <section class="{{ $card }} space-y-3">
            <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-slate-900 dark:text-white">
                <i class="bi bi-person-lines-fill text-blue-600 dark:text-blue-400"></i>
                <span>Guru Pengganti (Inval)</span>
            </h3>

            <div class="space-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5 dark:border-white/10 dark:bg-slate-900/60">
                <div class="leading-tight">
                    <div class="text-[11px] text-slate-500 dark:text-slate-400">Guru yang ditugaskan</div>
                    <div class="mt-0.5 text-sm font-bold text-slate-900 dark:text-white">{{ $substitute->substitute_name }}</div>
                    @if($substitute->class_subject_info)
                        <div class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-300">{{ $substitute->class_subject_info }}</div>
                    @endif
                </div>

                @if($substitute->status === 'acknowledged')
                    <span class="inline-flex h-10 w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-200 bg-emerald-50 text-xs font-semibold text-emerald-700 dark:border-emerald-500/25 dark:bg-emerald-500/10 dark:text-emerald-300">
                        <i class="bi bi-check-circle-fill"></i> Tugas Telah Dikonfirmasi
                    </span>
                @elseif($user->id === $substitute->substitute_user_id)
                    <form action="{{ route('leaves.acknowledge_substitute', $substitute->id) }}" method="POST">
                        @csrf
                        <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-1.5 rounded-xl bg-brand text-xs font-bold transition active:scale-[.98]">
                            <i class="bi bi-check-lg"></i>
                            <span>Konfirmasi Terima Tugas Inval</span>
                        </button>
                    </form>
                @else
                    <span class="inline-flex h-10 w-full items-center justify-center rounded-xl border border-amber-200 bg-amber-50 text-xs font-semibold text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        Menunggu Konfirmasi Guru
                    </span>
                @endif
            </div>
        </section>
    @endif

    <!-- Card 3: Alur Persetujuan Berjenjang -->
    <section class="{{ $card }} space-y-3">
        <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-slate-900 dark:text-white">
            <i class="bi bi-diagram-3-fill text-purple-600 dark:text-purple-400"></i>
            <span>Alur Persetujuan Berjenjang</span>
        </h3>

        <div class="space-y-2.5">
            @foreach($approvals as $ap)
                <div class="flex items-start gap-3 rounded-xl border p-3.5 {{ $ap->status === 'approved' ? 'bg-emerald-50/60 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-500/30' : ($ap->status === 'rejected' ? 'bg-rose-50/60 dark:bg-rose-950/20 border-rose-200 dark:border-rose-500/30' : 'bg-slate-50 dark:bg-slate-900/60 border-slate-200 dark:border-white/10') }}">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-bold {{ $ap->status === 'approved' ? 'bg-emerald-600 text-white' : ($ap->status === 'rejected' ? 'bg-rose-600 text-white' : 'bg-slate-300 text-slate-700 dark:bg-slate-700 dark:text-slate-300') }}">
                        {{ $ap->step_order }}
                    </span>
                    <div class="min-w-0 flex-1 leading-snug">
                        <div class="flex items-start justify-between gap-2">
                            <div class="text-[13px] font-bold text-slate-900 dark:text-white">
                                {{ $ap->step_role === 'unit_head' ? 'Validasi Kepala Sekolah Unit' : 'Pengesahan Akhir Koordinator' }}
                            </div>
                            @if($ap->status === 'approved')
                                <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-100 px-2 py-0.5 text-[10px] font-bold uppercase text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/20 dark:text-emerald-300">Disetujui</span>
                            @elseif($ap->status === 'rejected')
                                <span class="shrink-0 rounded-full border border-rose-200 bg-rose-100 px-2 py-0.5 text-[10px] font-bold uppercase text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/20 dark:text-rose-300">Ditolak</span>
                            @else
                                <span class="shrink-0 rounded-full border border-amber-200 bg-amber-100 px-2 py-0.5 text-[10px] font-bold uppercase text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/20 dark:text-amber-300">Menunggu</span>
                            @endif
                        </div>
                        <div class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-300">
                            @if($ap->approver_name)
                                Oleh <strong class="text-slate-800 dark:text-slate-100">{{ $ap->approver_name }}</strong>
                                @if($ap->delegation_reason)
                                    <span class="text-purple-600 dark:text-purple-400">(via Plt: {{ $ap->delegation_reason }})</span>
                                @endif
                            @else
                                Menunggu tindakan pejabat berwenang
                            @endif
                        </div>
                        @if($ap->note)
                            <div class="mt-1 text-[11px] italic text-slate-600 dark:text-slate-300">Catatan: "{{ $ap->note }}"</div>
                        @endif
                        @if($ap->approver_id === $user->id && $ap->status !== 'pending')
                            <details class="mt-1">
                                <summary class="cursor-pointer text-[11px] font-semibold text-blue-700 dark:text-blue-300"><i class="bi bi-pencil-square mr-1"></i>Edit catatan</summary>
                                <form action="{{ route('leaves.approval_note', $ap->id) }}" method="POST" class="mt-2 flex gap-2">
                                    @csrf
                                    @method('PUT')
                                    <input type="text" name="note" maxlength="500" value="{{ $ap->note }}" class="min-w-0 flex-1 rounded-xl border border-slate-200 bg-white px-3 py-2 text-xs dark:border-white/10 dark:bg-slate-800 dark:text-white">
                                    <button type="submit" class="rounded-xl bg-brand px-3 text-xs font-bold">Simpan</button>
                                </form>
                            </details>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Form tindakan (hanya bagi yang berwenang) -->
    @if($canApproveUnitHead)
        <section class="rounded-2xl border border-blue-200 bg-blue-50/60 p-4 dark:border-blue-500/30 dark:bg-blue-950/20 sm:p-5 space-y-4">
            <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-blue-700 dark:text-blue-300">
                <i class="bi bi-pen-fill"></i>
                <span>Validasi Kepala Sekolah (Langkah 1)</span>
            </h3>

            <form action="{{ route('leaves.approve_unit', $leave->id) }}" method="POST" class="space-y-4">
                @csrf

                @if($availableTeachers->isNotEmpty())
                    <div>
                        <label for="substitute_user_id" class="{{ $label }}">Tunjuk Guru Pengganti (Inval)</label>
                        <select name="substitute_user_id" id="substitute_user_id" class="{{ $field }}">
                            <option value="">-- Tanpa Guru Pengganti / Tidak Perlu Inval --</option>
                            @foreach($availableTeachers as $t)
                                <option value="{{ $t->id }}">{{ $t->name }} ({{ $t->job_title }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                        <div>
                            <label for="class_subject_info" class="{{ $label }}">Kelas & Mapel Inval</label>
                            <input type="text" name="class_subject_info" id="class_subject_info" placeholder="Contoh: Kelas 3A, Jam ke 1-3" class="{{ $field }}">
                        </div>
                        <div>
                            <label for="instructions" class="{{ $label }}">Instruksi Tambahan</label>
                            <input type="text" name="instructions" id="instructions" placeholder="Contoh: Awasi pengerjaan LKS hal 24" class="{{ $field }}">
                        </div>
                    </div>
                @endif

                <div>
                    <label for="note" class="{{ $label }}">Catatan Kepala Sekolah (Opsional)</label>
                    <input type="text" name="note" id="note" placeholder="Catatan rekomendasi..." class="{{ $field }}">
                </div>

                <div class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-[1fr_auto]">
                    <button type="submit" name="decision" value="approve" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl btn-primary px-4 text-xs font-bold text-white transition hover:btn-primary active:scale-[.98]">
                        <i class="bi bi-check-lg"></i>
                        <span>Validasi & Teruskan ke Koordinator</span>
                    </button>
                    <button type="submit" name="decision" value="reject" class="inline-flex h-11 items-center justify-center rounded-xl border border-rose-300 bg-rose-50 px-5 text-xs font-bold text-rose-700 transition dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-300">
                        Tolak Izin
                    </button>
                </div>
            </form>
        </section>
    @endif

    @if($canApproveCoordinator)
        <section class="rounded-2xl border border-purple-200 bg-purple-50/60 p-4 dark:border-purple-500/30 dark:bg-purple-950/20 sm:p-5 space-y-4">
            <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-purple-700 dark:text-purple-300">
                <i class="bi bi-check2-circle"></i>
                <span>Pengesahan Akhir Koordinator</span>
            </h3>

            <form action="{{ route('leaves.approve_coordinator', $leave->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="coord_note" class="{{ $label }}">Catatan Koordinator (Opsional)</label>
                    <input type="text" name="note" id="coord_note" placeholder="Catatan pengesahan akhir..." class="{{ $field }}">
                </div>

                <div class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-[1fr_auto]">
                    <button type="submit" name="decision" value="approve" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl btn-primary px-4 text-xs font-bold text-white transition hover:btn-primary active:scale-[.98]">
                        <i class="bi bi-check2-all"></i>
                        <span>Mengesahkan Resmi Izin</span>
                    </button>
                    <button type="submit" name="decision" value="reject" class="inline-flex h-11 items-center justify-center rounded-xl border border-rose-300 bg-rose-50 px-5 text-xs font-bold text-rose-700 transition dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-300">
                        Tolak
                    </button>
                </div>
            </form>
        </section>
    @endif

</div>
@endsection
