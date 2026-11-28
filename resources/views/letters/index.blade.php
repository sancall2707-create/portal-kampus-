@extends('layouts.app')

@section('title', 'Tata Persuratan & Arsip — SIAP PL Deltamas')

@section('content')
@php
    $tabs = [
        'all' => ['label' => 'Semua', 'on' => 'bg-brand border-transparent text-white shadow-brand'],
        'out' => ['label' => 'Surat Keluar', 'on' => 'bg-emerald-600 border-transparent text-white'],
        'in' => ['label' => 'Surat Masuk', 'on' => 'bg-amber-600 border-transparent text-white'],
    ];
    $klass = [
        'penting' => 'border-amber-200 bg-amber-50 text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300',
        'rahasia' => 'border-rose-200 bg-rose-50 text-rose-700 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300',
    ];
    $klassDefault = 'border-slate-200 bg-slate-50 text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300';
    $label = 'mb-1 block text-[11px] font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300';
    $field = 'w-full h-11 rounded-xl border border-slate-300 bg-slate-50 px-3 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-500 dark:border-white/10 dark:bg-slate-950 dark:text-white';
@endphp
<div class="w-full px-4 pt-5 pb-8 sm:px-6 sm:pt-8 lg:px-8 space-y-5">

    <!-- Header -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-1.5 min-w-0">
            <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                {{ $letters->count() }} Surat
            </span>
            <h2 class="font-display text-2xl sm:text-3xl text-slate-900 dark:text-white leading-tight">Persuratan & Arsip Digital</h2>
            <p class="text-[13px] leading-relaxed text-slate-600 dark:text-slate-300 max-w-xl">
                Agenda surat masuk/keluar, penomoran otomatis, dan arsip digital kampus.
            </p>
        </div>

        @if($user->hasRole(['tata_usaha', 'koordinator']))
            <button type="button" onclick="document.getElementById('modalLetter').classList.remove('hidden')" class="inline-flex h-11 w-full sm:w-auto items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98]">
                <i class="bi bi-file-earmark-plus"></i>
                <span>Registrasi Surat Baru</span>
            </button>
        @endif
    </div>

    <!-- Success Alert -->
    @if(session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-500/10 border border-emerald-200 dark:border-emerald-500/30 text-emerald-800 dark:text-emerald-300 text-xs flex items-center gap-2">
            <i class="bi bi-check-circle-fill text-emerald-600 dark:text-emerald-400"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif

    <!-- Filter: satu baris, geser horizontal -->
    <div class="-mx-4 sm:mx-0 overflow-x-auto no-scrollbar fade-x">
        <div class="flex w-max items-center gap-2 px-4 sm:px-0 text-xs">
            @foreach($tabs as $key => $tab)
                <a href="{{ route('letters.index', ['direction' => $key]) }}"
                   class="inline-flex h-9 items-center whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $direction === $key ? $tab['on'] : 'bg-white dark:bg-slate-800 border-slate-200 dark:border-white/10 text-slate-600 dark:text-slate-300' }}">
                    {{ $tab['label'] }}
                </a>
            @endforeach
        </div>
    </div>

    @if($letters->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white/40 p-10 text-center text-slate-600 dark:border-slate-800 dark:bg-slate-800/40 dark:text-slate-400">
            <i class="bi bi-folder-x text-3xl"></i>
            <div class="mt-2 text-xs font-semibold">Belum ada arsip surat yang terdaftar.</div>
        </div>
    @else
        <!-- Kartu (ponsel) -->
        <div class="space-y-3.5 md:hidden">
            @foreach($letters as $let)
                <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60">
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if($let->direction === 'out')
                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Keluar</span>
                        @else
                            <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Masuk</span>
                        @endif
                        <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $klass[$let->classification] ?? $klassDefault }}">{{ $let->classification }}</span>
                        <span class="ml-auto text-[11px] text-slate-500 dark:text-slate-400">{{ \Carbon\Carbon::parse($let->letter_date)->translatedFormat('d M Y') }}</span>
                    </div>

                    <div class="mt-2.5 break-all text-[12px] font-bold text-blue-700 dark:text-blue-300">{{ $let->letter_number }}</div>
                    <h3 class="mt-1 text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $let->subject }}</h3>

                    <div class="mt-3 flex items-center gap-3 border-t border-slate-100 pt-3 text-[11px] dark:border-white/5">
                        <div class="min-w-0 flex-1 leading-tight">
                            <div class="truncate text-slate-500 dark:text-slate-400">Pihak</div>
                            <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $let->party_name }}</div>
                        </div>
                        <div class="shrink-0 text-right leading-tight text-slate-500 dark:text-slate-400">
                            <div>Unit {{ $let->unit_code }}</div>
                            <div>{{ $let->category_name }}</div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <!-- Tabel (desktop / tablet) -->
        <div class="hidden md:block overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:border-white/10 dark:bg-slate-800/80 dark:text-slate-300">
                    <tr>
                        <th class="py-3 px-4">Nomor Surat</th>
                        <th class="py-3 px-4">Tanggal</th>
                        <th class="py-3 px-4">Arah / Kategori</th>
                        <th class="py-3 px-4">Perihal & Pihak</th>
                        <th class="py-3 px-4">Unit</th>
                        <th class="py-3 px-4">Klasifikasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/5 dark:text-slate-300">
                    @foreach($letters as $let)
                        <tr class="transition hover:bg-slate-50 dark:hover:bg-slate-800/60">
                            <td class="py-3 px-4 font-bold text-blue-700 dark:text-blue-300">{{ $let->letter_number }}</td>
                            <td class="py-3 px-4 whitespace-nowrap text-slate-600 dark:text-slate-300">{{ \Carbon\Carbon::parse($let->letter_date)->translatedFormat('d M Y') }}</td>
                            <td class="py-3 px-4">
                                @if($let->direction === 'out')
                                    <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[10px] font-bold uppercase text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">Keluar</span>
                                @else
                                    <span class="rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-[10px] font-bold uppercase text-amber-700 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">Masuk</span>
                                @endif
                                <div class="mt-1 text-[11px] text-slate-600 dark:text-slate-300">{{ $let->category_name }}</div>
                            </td>
                            <td class="py-3 px-4">
                                <div class="font-bold text-slate-900 dark:text-white">{{ $let->subject }}</div>
                                <div class="text-[11px] text-slate-600 dark:text-slate-300">Pihak: {{ $let->party_name }}</div>
                            </td>
                            <td class="py-3 px-4 whitespace-nowrap">Unit {{ $let->unit_code }}</td>
                            <td class="py-3 px-4">
                                <span class="rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase {{ $klass[$let->classification] ?? $klassDefault }}">{{ $let->classification }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

</div>

<!-- Modal Registrasi Surat Baru (bottom-sheet di ponsel) -->
<div id="modalLetter" class="fixed inset-0 z-50 flex hidden items-end justify-center bg-slate-950/70 p-0 backdrop-blur-sm sm:items-center sm:p-4">
    <div class="max-h-[92vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-t-3xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/10 dark:bg-slate-900 sm:rounded-3xl sm:p-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Registrasi Surat Masuk / Keluar</h3>
            <button type="button" onclick="document.getElementById('modalLetter').classList.add('hidden')" aria-label="Tutup" class="grid h-10 w-10 place-items-center rounded-full text-slate-600 hover:bg-slate-100 dark:text-slate-400 dark:hover:bg-slate-800"><i class="bi bi-x-lg"></i></button>
        </div>
        <form action="{{ route('letters.store') }}" method="POST" enctype="multipart/form-data" class="space-y-3 text-xs">
            @csrf
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Arah Surat</label>
                    <select name="direction" id="directionSelect" onchange="toggleDirection(this.value)" class="{{ $field }}">
                        <option value="out">Surat Keluar (Auto Nomor)</option>
                        <option value="in">Surat Masuk (Eksternal)</option>
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Unit Pengelola</label>
                    <select name="unit_id" required class="{{ $field }}">
                        @foreach($units as $u)
                            <option value="{{ $u->id }}">Unit {{ $u->code }} ({{ $u->name }})</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Kategori Surat</label>
                    <select name="category_id" required class="{{ $field }}">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }} ({{ $cat->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="{{ $label }}">Tanggal Surat</label>
                    <input type="date" name="letter_date" value="{{ now()->toDateString() }}" required class="{{ $field }}">
                </div>
            </div>

            <div id="extNumberContainer" class="hidden">
                <label class="{{ $label }}">Nomor Asli Surat Masuk</label>
                <input type="text" name="external_letter_number" placeholder="Contoh: 045/YPL/IX/2026" class="{{ $field }}">
            </div>

            <div>
                <label class="{{ $label }}">Perihal / Hal Surat</label>
                <input type="text" name="subject" required placeholder="Contoh: Undangan Rapat Koordinasi Awal Tahun Ajaran" class="{{ $field }}">
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div>
                    <label class="{{ $label }}">Tujuan / Pengirim</label>
                    <input type="text" name="party_name" required placeholder="Contoh: Dinas Pendidikan" class="{{ $field }}">
                </div>
                <div>
                    <label class="{{ $label }}">Klasifikasi</label>
                    <select name="classification" class="{{ $field }}">
                        <option value="biasa">Biasa / Umum</option>
                        <option value="penting">Penting</option>
                        <option value="rahasia">Rahasia</option>
                    </select>
                </div>
            </div>

            <div>
                <label class="{{ $label }}">Unggah Berkas PDF (Opsional)</label>
                <input type="file" name="letter_file" accept=".pdf,.jpg,.png" class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3 py-2.5 text-slate-600 dark:border-white/10 dark:bg-slate-950 dark:text-slate-400">
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 sm:flex sm:justify-end">
                <button type="button" onclick="document.getElementById('modalLetter').classList.add('hidden')" class="inline-flex h-11 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 px-5 font-semibold text-slate-700 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300">Batal</button>
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-brand px-5 font-bold">Simpan Register</button>
            </div>
        </form>
    </div>
</div>

<script>
    function toggleDirection(val) {
        const cont = document.getElementById('extNumberContainer');
        if (val === 'in') {
            cont.classList.remove('hidden');
        } else {
            cont.classList.add('hidden');
        }
    }
</script>
@endsection
