@extends('layouts.app')

@section('title', 'Detail Reservasi — SIAP PL Deltamas')

@section('content')
@php
    $statusMap = [
        'approved' => ['label' => 'Disetujui Sah', 'class' => 'border-emerald-200 bg-emerald-50 text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300'],
        'pending_screening' => ['label' => 'Screening TU', 'class' => 'border-cyan-200 bg-cyan-50 text-cyan-800 dark:border-cyan-500/30 dark:bg-cyan-500/15 dark:text-cyan-300'],
        'pending_unit' => ['label' => 'Menunggu Kepsek (Tier 1)', 'class' => 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300'],
        'pending_coordinator' => ['label' => 'Menunggu Koordinator (Tier 2)', 'class' => 'border-purple-200 bg-purple-50 text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/15 dark:text-purple-300'],
        'rejected' => ['label' => 'Ditolak', 'class' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300'],
    ];
    $st = $statusMap[$booking->status] ?? null;
    $label = 'mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300';
    $field = 'w-full h-11 rounded-xl border border-slate-300 bg-white px-3.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-900 dark:text-white';
    $card = 'rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5';
    $caption = 'text-[11px] font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400';
    $panelBox = 'rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm leading-relaxed text-slate-800 dark:border-white/10 dark:bg-slate-900/60 dark:text-slate-200';
    $rejectBtn = 'inline-flex h-11 items-center justify-center rounded-xl border border-rose-300 bg-rose-50 px-5 text-xs font-bold text-rose-700 transition dark:border-rose-500/40 dark:bg-rose-500/10 dark:text-rose-300';
@endphp
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="space-y-2">
        <a href="{{ route('facilities.index') }}" class="inline-flex h-9 items-center gap-1.5 text-xs font-semibold text-slate-600 transition hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Fasilitas</span>
        </a>
        @if($st)
            <div>
                <span class="inline-flex items-center rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $st['class'] }}">{{ $st['label'] }}</span>
            </div>
        @endif
    </div>

    <!-- Success Alert -->
    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-xs flex items-center gap-2">
            <i class="bi bi-check-circle-fill text-emerald-600 dark:text-emerald-400"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Alert Errors -->
    @if ($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs space-y-1">
            @foreach ($errors->all() as $err)
                <p>- {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <!-- Card 1: E-Ticket (jika disetujui) -->
    @if($booking->status === 'approved')
        <section class="space-y-4 rounded-2xl border-2 border-emerald-400 bg-gradient-to-br from-emerald-950/50 via-slate-900 to-slate-900 p-4 shadow-xl dark:border-emerald-500/60 sm:p-5">
            <div class="flex items-start justify-between gap-4">
                <div class="min-w-0 space-y-1.5">
                    <span class="inline-block rounded-full bg-emerald-500 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-950">E-Ticket Sah</span>
                    <h2 class="font-display text-xl leading-tight text-white sm:text-2xl">Izin Reservasi Disahkan</h2>
                    <p class="text-xs leading-relaxed text-slate-300">Tunjukkan QR ini kepada Satpam di gerbang kampus.</p>
                </div>
                <div class="shrink-0 rounded-xl bg-white p-2 shadow-md">
                    <div class="flex h-20 w-20 flex-col items-center justify-center rounded-lg bg-slate-900 p-1.5 text-white sm:h-24 sm:w-24">
                        <i class="bi bi-qr-code text-3xl text-emerald-400 sm:text-4xl"></i>
                        <span class="mt-0.5 text-[10px] text-slate-300">{{ substr($booking->booking_code, 0, 8) }}</span>
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-3 border-t border-emerald-500/30 pt-3 text-xs text-slate-300 sm:grid-cols-4">
                <div>Kode<strong class="block break-all text-sm text-white">{{ $booking->booking_code }}</strong></div>
                <div>No. Surat<strong class="block break-all text-xs text-emerald-400">{{ $booking->letter_number ?? '-' }}</strong></div>
                <div>Tanggal<strong class="block text-white">{{ \Carbon\Carbon::parse($booking->start_at)->translatedFormat('d M Y') }}</strong></div>
                <div>Jam<strong class="block text-white">{{ \Carbon\Carbon::parse($booking->start_at)->format('H:i') }} - {{ \Carbon\Carbon::parse($booking->end_at)->format('H:i') }} WIB</strong></div>
            </div>

            <a href="{{ route('facilities.letter', $booking->id) }}" target="_blank" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-emerald-500 px-5 text-xs font-extrabold text-slate-950 shadow-lg transition hover:bg-emerald-400 active:scale-[.98] sm:w-auto">
                <i class="bi bi-file-earmark-pdf-fill text-sm"></i>
                <span>Buka & Cetak E-Surat Izin</span>
            </a>
        </section>
    @endif

    <!-- Card 2: Detail Permohonan -->
    <section class="{{ $card }} space-y-4">
        <div class="space-y-1">
            <span class="text-[11px] font-bold uppercase tracking-wider text-blue-600 dark:text-blue-400">Detail Permohonan Fasilitas</span>
            <h1 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">{{ $booking->facility_name }}</h1>
            <p class="text-xs text-slate-600 dark:text-slate-300">Kategori {{ $booking->category_name }} · Kode {{ $booking->booking_code }}</p>
            @if($booking->letter_number)
                <p class="text-xs text-emerald-600 dark:text-emerald-400">No. Surat: {{ $booking->letter_number }}</p>
            @endif
        </div>

        <div class="grid grid-cols-2 gap-x-3 gap-y-3 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-white/10 dark:bg-slate-900/60">
            <div><div class="{{ $caption }}">Pemohon</div><div class="mt-0.5 font-bold text-slate-900 dark:text-white">{{ $booking->requester_name }}</div></div>
            <div><div class="{{ $caption }}">PIC Lapangan</div><div class="mt-0.5 font-bold text-slate-900 dark:text-white">{{ $booking->pic_name ?? '-' }}</div></div>
            <div><div class="{{ $caption }}">WhatsApp PIC</div><div class="mt-0.5 font-bold text-emerald-600 dark:text-emerald-400">{{ $booking->pic_phone ?? '-' }}</div></div>
            <div><div class="{{ $caption }}">Instansi</div><div class="mt-0.5 text-slate-700 dark:text-slate-300">{{ $booking->organization_name ?? 'Internal Sekolah' }}</div></div>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="space-y-1">
                <div class="{{ $caption }}">Jadwal Penggunaan</div>
                <div class="text-sm font-bold text-slate-900 dark:text-white">
                    {{ \Carbon\Carbon::parse($booking->start_at)->translatedFormat('d M Y, H:i') }} s.d. {{ \Carbon\Carbon::parse($booking->end_at)->translatedFormat('H:i') }} WIB
                </div>
            </div>
            <div class="space-y-1">
                <div class="{{ $caption }}">Estimasi Peserta</div>
                <div class="text-sm font-bold text-slate-900 dark:text-white">{{ $booking->participants ? "{$booking->participants} Orang" : '- (Tidak diisi)' }}</div>
            </div>
        </div>

        @if(strtolower($booking->category_name) === 'kendaraan')
            <div class="grid grid-cols-1 gap-3 rounded-xl border border-blue-200 bg-blue-50/60 p-3.5 text-xs dark:border-blue-900/40 dark:bg-blue-950/20 sm:grid-cols-2">
                <div>
                    <span class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Tujuan Perjalanan Dinas</span>
                    <strong class="text-slate-900 dark:text-white">{{ $booking->destination ?? 'Dalam Kota' }}</strong>
                </div>
                <div>
                    <span class="block text-[11px] font-semibold text-slate-600 dark:text-slate-300">Kebutuhan Supir</span>
                    <strong class="text-blue-600 dark:text-blue-400">{{ $booking->driver_needed ? 'Perlu Disediakan Supir Resmi' : 'Mengemudi Mandiri' }}</strong>
                    @if($booking->driver_name)
                        <div class="mt-0.5 font-bold text-emerald-600 dark:text-emerald-400">Alokasi Supir: {{ $booking->driver_name }}</div>
                    @endif
                </div>
            </div>
        @endif

        <div class="space-y-1.5">
            <div class="{{ $caption }}">Nama Acara / Tujuan Kegiatan</div>
            <div class="{{ $panelBox }}">
                <div class="mb-1 font-bold">{{ $booking->event_name ?? $booking->facility_name }}</div>
                <div>{{ $booking->purpose }}</div>
            </div>
        </div>

        @if($items->isNotEmpty())
            <div class="space-y-1.5">
                <div class="{{ $caption }}">Peralatan Sarpras Tambahan</div>
                <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                    @foreach($items as $it)
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3 text-xs dark:border-white/10 dark:bg-slate-900">
                            <span class="flex min-w-0 items-center gap-2 font-medium text-slate-800 dark:text-slate-200">
                                <i class="bi bi-box-seam shrink-0 text-blue-500"></i>
                                <span class="truncate">{{ $it->name }}</span>
                            </span>
                            <span class="shrink-0 rounded-full bg-blue-100 px-2.5 py-0.5 text-[11px] font-bold text-blue-700 dark:bg-blue-500/20 dark:text-blue-300">{{ $it->quantity }} unit</span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if($attachment)
            <div class="space-y-1.5">
                <div class="{{ $caption }}">Berkas Permohonan Resmi</div>
                <a href="{{ asset('storage/' . $attachment->path) }}" target="_blank" class="inline-flex min-h-[2.75rem] max-w-full items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 text-xs font-semibold text-blue-600 transition dark:border-white/10 dark:bg-slate-800 dark:text-blue-300">
                    <i class="bi bi-file-earmark-pdf shrink-0 text-sm"></i>
                    <span class="min-w-0 truncate">{{ $attachment->original_name }}</span>
                    <i class="bi bi-box-arrow-up-right shrink-0 text-[10px] text-slate-500 dark:text-slate-400"></i>
                </a>
            </div>
        @endif
    </section>

    <!-- Card 3: Alur Persetujuan -->
    <section class="{{ $card }} space-y-3">
        <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-slate-900 dark:text-white">
            <i class="bi bi-diagram-3-fill text-purple-600 dark:text-purple-400"></i>
            <span>Alur Persetujuan Bertingkat</span>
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
                                @if($ap->step_role === 'tu_screening')
                                    Screening Dokumen (Tata Usaha)
                                @elseif($ap->step_role === 'unit_head')
                                    Tier 1: Validasi Kepala Sekolah
                                @else
                                    Tier 2: Pengesahan Koordinator Sarpras
                                @endif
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
                            @else
                                Menunggu tindakan verifikasi
                            @endif
                        </div>
                        @if($ap->note)
                            <div class="mt-1 text-[11px] italic text-slate-600 dark:text-slate-300">Catatan: "{{ $ap->note }}"</div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <!-- Form tindakan sesuai hak akses -->
    @if($canScreenTU)
        <section class="space-y-4 rounded-2xl border border-cyan-200 bg-cyan-50/60 p-4 dark:border-cyan-500/30 dark:bg-cyan-950/20 sm:p-5">
            <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-cyan-700 dark:text-cyan-300">
                <i class="bi bi-file-earmark-check-fill"></i>
                <span>Screening Dokumen Pemohon Eksternal (TU)</span>
            </h3>

            <form action="{{ route('facilities.action_screening', $booking->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="tu_note" class="{{ $label }}">Catatan Screening TU</label>
                    <input type="text" name="note" id="tu_note" placeholder="Catatan verifikasi (wajib diisi jika ditolak)..." class="{{ $field }}">
                </div>
                <div class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-[1fr_auto]">
                    <button type="submit" name="decision" value="pass" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-cyan-600 px-4 text-xs font-bold text-white transition hover:bg-cyan-500 active:scale-[.98]">
                        <i class="bi bi-check-lg"></i>
                        <span>Loloskan & Teruskan ke Pimpinan</span>
                    </button>
                    <button type="submit" name="decision" value="return" class="{{ $rejectBtn }}">Kembalikan / Tolak</button>
                </div>
            </form>
        </section>
    @endif

    @if($canApproveUnit)
        <section class="space-y-4 rounded-2xl border border-amber-200 bg-amber-50/60 p-4 dark:border-amber-500/30 dark:bg-amber-950/20 sm:p-5">
            <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-amber-700 dark:text-amber-300">
                <i class="bi bi-pen-fill"></i>
                <span>Validasi Tier 1: Kepala Sekolah</span>
            </h3>

            <form action="{{ route('facilities.action_approve_unit', $booking->id) }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label for="unit_note" class="{{ $label }}">Catatan Kepala Sekolah (wajib jika menolak)</label>
                    <input type="text" name="note" id="unit_note" placeholder="Catatan persetujuan / alasan penolakan..." class="{{ $field }}">
                </div>
                <div class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-[1fr_auto]">
                    <button type="submit" name="decision" value="approve" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-4 text-xs font-bold text-white transition hover:bg-emerald-500 active:scale-[.98]">
                        <i class="bi bi-check-lg"></i>
                        <span>Validasi & Teruskan ke Koordinator</span>
                    </button>
                    <button type="submit" name="decision" value="reject" class="{{ $rejectBtn }}">Tolak</button>
                </div>
            </form>
        </section>
    @endif

    @if($canApproveCoordinator)
        <section class="space-y-4 rounded-2xl border border-purple-200 bg-purple-50/60 p-4 dark:border-purple-500/30 dark:bg-purple-950/20 sm:p-5">
            <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-purple-700 dark:text-purple-300">
                <i class="bi bi-check2-circle"></i>
                <span>Otorisasi Final Tier 2: Koordinator Sarpras</span>
            </h3>

            <form action="{{ route('facilities.action_approve_coordinator', $booking->id) }}" method="POST" class="space-y-4">
                @csrf

                @if(strtolower($booking->category_name) === 'kendaraan' && $booking->driver_needed)
                    <div>
                        <label for="driver_name" class="{{ $label }}">Penetapan Nama Supir Resmi</label>
                        <input type="text" name="driver_name" id="driver_name" value="{{ old('driver_name', 'Pak Sukardi (Driver PL Deltamas)') }}" placeholder="Contoh: Pak Sukardi" class="{{ $field }}">
                    </div>
                @endif

                <div>
                    <label for="coord_note" class="{{ $label }}">Catatan Pengesahan (wajib jika menolak)</label>
                    <input type="text" name="note" id="coord_note" placeholder="Catatan pengesahan / alasan penolakan..." class="{{ $field }}">
                </div>

                <div class="grid grid-cols-1 gap-2 pt-1 sm:grid-cols-[1fr_auto]">
                    <button type="submit" name="decision" value="approve" class="inline-flex h-11 items-center justify-center gap-1.5 rounded-xl bg-purple-600 px-4 text-xs font-bold text-white transition hover:bg-purple-500 active:scale-[.98]">
                        <i class="bi bi-qr-code"></i>
                        <span>Sahkan & Terbitkan E-Surat Izin</span>
                    </button>
                    <button type="submit" name="decision" value="reject" class="{{ $rejectBtn }}">Tolak</button>
                </div>
            </form>
        </section>
    @endif

</div>
@endsection
