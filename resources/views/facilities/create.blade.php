@extends('layouts.app')

@section('title', 'Ajukan Peminjaman Fasilitas — SIAP PL Deltamas')

@section('content')
@php
    $label = 'mb-1.5 block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300';
    $field = 'w-full h-11 rounded-xl border border-slate-300 bg-slate-50 px-3.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-950/80 dark:text-white';
    $area = 'w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-3 text-sm leading-relaxed text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-950/80 dark:text-white dark:placeholder-slate-500';
@endphp
<div class="w-full max-w-3xl px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="space-y-1.5">
        <a href="{{ route('facilities.index') }}" class="inline-flex h-9 items-center gap-1.5 text-xs font-semibold text-slate-600 transition hover:text-slate-900 dark:text-slate-300 dark:hover:text-white">
            <i class="bi bi-arrow-left"></i>
            <span>Kembali ke Fasilitas</span>
        </a>
        <h1 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Peminjaman Fasilitas</h1>
        <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">Pengajuan divalidasi otomatis terhadap bentrok jadwal, dengan jeda 2 jam antar peminjaman.</p>
    </div>

    <!-- Alert Validation Errors -->
    @if ($errors->any())
        <div class="p-3.5 rounded-xl bg-rose-50 dark:bg-rose-500/10 border border-rose-200 dark:border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs space-y-1">
            <div class="font-bold flex items-center gap-1.5">
                <i class="bi bi-exclamation-triangle-fill text-rose-600 dark:text-rose-400"></i>
                <span>Pengajuan Gagal / Bentrok Jadwal</span>
            </div>
            @foreach ($errors->all() as $err)
                <p>- {{ $err }}</p>
            @endforeach
        </div>
    @endif

    <form action="{{ route('facilities.store') }}" method="POST" enctype="multipart/form-data" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-6">
        @csrf

        <!-- 1. Pilih Fasilitas -->
        <div>
            <label for="facility_id" class="{{ $label }}">Fasilitas / Kendaraan / Ruangan <span class="text-rose-500">*</span></label>
            <select name="facility_id" id="facility_id" required onchange="handleFacilityChange(this)" class="{{ $field }}">
                <option value="">-- Pilih Fasilitas Kampus --</option>
                @foreach($facilities as $f)
                    <option value="{{ $f->id }}" data-category="{{ strtolower($f->category_name) }}" data-capacity="{{ $f->capacity }}" {{ (old('facility_id', $selectedFacilityId) == $f->id) ? 'selected' : '' }}>
                        [{{ strtoupper($f->category_name) }}] {{ $f->name }} (Kapasitas: {{ $f->capacity ? "~{$f->capacity} orang" : '-' }})
                    </option>
                @endforeach
            </select>
        </div>

        <!-- 2. Khusus kendaraan -->
        <div id="vehicleSection" class="hidden space-y-4 rounded-xl border border-blue-200 bg-blue-50/70 p-4 dark:border-blue-900/50 dark:bg-blue-950/30">
            <div class="flex items-center gap-1.5 text-xs font-bold text-blue-900 dark:text-blue-300">
                <i class="bi bi-truck-front-fill"></i>
                <span>Informasi Kendaraan Dinas</span>
            </div>
            <div>
                <label for="destination" class="{{ $label }}">Tujuan Perjalanan Dinas / Alamat</label>
                <input type="text" name="destination" id="destination" value="{{ old('destination') }}" placeholder="Contoh: Kantor Yayasan PL Semarang / Paroki Cikarang" class="{{ $field }} !bg-white dark:!bg-slate-900">
            </div>
            <label for="driver_needed" class="flex min-h-[2.75rem] cursor-pointer items-start gap-3 text-xs font-medium leading-snug text-slate-700 dark:text-slate-300">
                <input type="checkbox" name="driver_needed" id="driver_needed" value="1" {{ old('driver_needed') ? 'checked' : '' }} class="mt-0.5 h-5 w-5 shrink-0 rounded border-slate-300 text-blue-600 dark:border-slate-700">
                <span>Butuh supir resmi kampus (dialokasikan Koordinator Sarpras)</span>
            </label>
        </div>

        <!-- 3. Nama Acara -->
        <div id="roomSection">
            <label for="event_name" class="{{ $label }}">Nama Acara / Kegiatan</label>
            <input type="text" name="event_name" id="event_name" value="{{ old('event_name') }}" placeholder="Contoh: Rapat Pleno Yayasan / Retret Siswa" class="{{ $field }}">
        </div>

        <!-- 4. PIC -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="pic_name" class="{{ $label }}">Penanggung Jawab (PIC) <span class="text-rose-500">*</span></label>
                <input type="text" name="pic_name" id="pic_name" value="{{ old('pic_name', $user->name) }}" required placeholder="Nama lengkap PIC" class="{{ $field }}">
            </div>
            <div>
                <label for="pic_phone" class="{{ $label }}">WhatsApp PIC <span class="text-rose-500">*</span></label>
                <input type="text" name="pic_phone" id="pic_phone" value="{{ old('pic_phone', $user->phone_wa) }}" required placeholder="08xxxxxxxxxx" inputmode="tel" class="{{ $field }}">
            </div>
        </div>

        <!-- 5. Waktu -->
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="start_at" class="{{ $label }}">Waktu Mulai <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="start_at" id="start_at" value="{{ old('start_at') }}" required class="{{ $field }}">
            </div>
            <div>
                <label for="end_at" class="{{ $label }}">Waktu Selesai <span class="text-rose-500">*</span></label>
                <input type="datetime-local" name="end_at" id="end_at" value="{{ old('end_at') }}" required class="{{ $field }}">
            </div>
        </div>

        <!-- 6. Peserta -->
        <div>
            <label for="participants" class="{{ $label }}">Estimasi Jumlah Peserta (Orang)</label>
            <input type="number" name="participants" id="participants" value="{{ old('participants') }}" placeholder="Contoh: 80" inputmode="numeric" min="1" oninput="checkCapacity()" class="{{ $field }}">
            <p id="capacityWarn" class="mt-1.5 hidden rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300"></p>
            @error('participants')<p class="mt-1.5 rounded-lg border border-rose-200 bg-rose-50 px-3 py-2 text-xs font-semibold text-rose-700">{{ $message }}</p>@enderror
        </div>

        <!-- 7. Tujuan -->
        <div>
            <label for="purpose" class="{{ $label }}">Tujuan Kegiatan & Rincian <span class="text-rose-500">*</span></label>
            <textarea name="purpose" id="purpose" rows="3" required placeholder="Jelaskan jenis kegiatan, susunan kepanitiaan, atau keperluan peminjaman..." class="{{ $area }}">{{ old('purpose') }}</textarea>
        </div>

        <!-- 8. Peralatan Sarpras -->
        <div class="space-y-3 border-t border-slate-100 pt-5 dark:border-white/10">
            <div>
                <h3 class="flex items-center gap-1.5 text-[13px] font-bold text-slate-900 dark:text-white">
                    <i class="bi bi-box-seam-fill text-blue-600 dark:text-blue-400"></i>
                    <span>Peralatan Sarpras Tambahan</span>
                </h3>
                <p class="mt-0.5 text-[11px] text-slate-600 dark:text-slate-300">Centang dan tentukan jumlah barang yang diperlukan.</p>
            </div>

            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
                @foreach($availableItems as $item)
                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3 dark:border-white/10 dark:bg-slate-900/60">
                        <label for="item_check_{{ $item->id }}" class="flex min-h-[2.5rem] min-w-0 flex-1 cursor-pointer items-center gap-3">
                            <input type="checkbox" id="item_check_{{ $item->id }}" onchange="toggleItemQty({{ $item->id }})" class="h-5 w-5 shrink-0 rounded border-slate-300 text-blue-600 dark:border-slate-700">
                            <span class="min-w-0 leading-tight">
                                <span class="block truncate text-xs font-semibold text-slate-800 dark:text-slate-200">{{ $item->name }}</span>
                                <span class="block text-[10px] text-slate-500 dark:text-slate-400">Tersedia {{ $item->total_stock }} unit</span>
                            </span>
                        </label>
                        <input type="number" name="items[{{ $item->id }}]" id="item_qty_{{ $item->id }}" min="1" max="{{ $item->total_stock }}" placeholder="Qty" inputmode="numeric" disabled
                               class="h-10 w-16 shrink-0 rounded-lg border border-slate-300 bg-white px-2 text-center text-xs text-slate-900 disabled:opacity-40 dark:border-white/10 dark:bg-slate-950 dark:text-white">
                    </div>
                @endforeach
            </div>
        </div>

        <!-- 9. Surat permohonan -->
        <div class="border-t border-slate-100 pt-5 dark:border-white/10">
            <span class="{{ $label }}">Surat Permohonan Resmi (Wajib untuk Pihak Eksternal)</span>
            <label for="surat_file" class="block cursor-pointer rounded-xl border-2 border-dashed border-slate-300 bg-slate-50 p-4 text-center transition hover:border-blue-500 dark:border-white/15 dark:bg-slate-900/40">
                <i class="bi bi-file-earmark-pdf text-2xl text-slate-500 dark:text-slate-400"></i>
                <span class="mt-1 block text-xs font-semibold text-blue-600 dark:text-blue-400">Pilih berkas surat permohonan</span>
                <input id="surat_file" name="surat_file" type="file" accept=".pdf,.jpg,.png" class="sr-only" onchange="showFileName(this)">
                <span id="fileNameDisplay" class="mt-1 block break-all text-[11px] text-slate-500 dark:text-slate-400">Format: PDF, PNG, JPG (Maks. 5 MB)</span>
            </label>
        </div>

        <!-- Submit -->
        <button type="submit" class="inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl bg-brand text-sm font-bold shadow-brand transition active:scale-[.98]">
            <i class="bi bi-calendar-check-fill"></i>
            <span>Kirim Permohonan Reservasi</span>
        </button>
    </form>

</div>

<script nonce="{{ $cspNonce ?? '' }}">
    function checkCapacity() {
        const sel = document.getElementById('facility_id');
        const inp = document.getElementById('participants');
        const warn = document.getElementById('capacityWarn');
        const btn = document.querySelector('form button[type=submit]');
        const opt = sel && sel.options[sel.selectedIndex];
        const cap = opt ? parseInt(opt.getAttribute('data-capacity') || '0', 10) : 0;
        const n = parseInt(inp.value || '0', 10);
        const over = cap > 0 && n > cap;
        warn.classList.toggle('hidden', !over);
        if (over) warn.textContent = 'Tidak bisa mengajukan: peserta (' + n + ') melebihi kapasitas ' + cap + ' orang. Kurangi peserta atau pilih fasilitas lain.';
        if (btn) { btn.disabled = over; btn.classList.toggle('opacity-50', over); }
    }

    function handleFacilityChange(select) {
        checkCapacity();
        const selected = select.options[select.selectedIndex];
        const category = selected ? selected.getAttribute('data-category') : '';
        const vSec = document.getElementById('vehicleSection');
        if (category === 'kendaraan') {
            vSec.classList.remove('hidden');
        } else {
            vSec.classList.add('hidden');
        }
    }

    function toggleItemQty(id) {
        const chk = document.getElementById('item_check_' + id);
        const qty = document.getElementById('item_qty_' + id);
        if (chk && qty) {
            qty.disabled = !chk.checked;
            if (chk.checked) {
                if (!qty.value) qty.value = 1;
                qty.focus();
            } else {
                qty.value = '';
            }
        }
    }

    function showFileName(input) {
        const display = document.getElementById('fileNameDisplay');
        if (input.files && input.files[0]) {
            display.innerText = 'Surat dipilih: ' + input.files[0].name;
            display.classList.add('text-emerald-500', 'font-bold');
        }
    }

    // Trigger on load for pre-selected option
    document.addEventListener('DOMContentLoaded', () => {
        const sel = document.getElementById('facility_id');
        if (sel) handleFacilityChange(sel);
        checkCapacity();
    });
</script>
@endsection
