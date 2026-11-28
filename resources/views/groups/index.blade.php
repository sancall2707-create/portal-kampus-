@extends('layouts.app')

@section('title', 'Grup & Kepanitiaan — SIAP PL Deltamas')

@section('content')
<div class="w-full space-y-5 px-4 pb-8 pt-5 sm:px-6 sm:pt-8 lg:px-8">

    {{-- Header --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0 space-y-1.5">
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="inline-flex items-center gap-1.5 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[11px] font-semibold text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                    <span class="h-1.5 w-1.5 rounded-full bg-blue-500"></span>
                    {{ $groups->count() }} Grup
                </span>
                @if($pendingCount > 0 && $user->hasPermissionTo('group.approve'))
                    <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300">
                        <i class="bi bi-hourglass-split text-[10px]"></i> {{ $pendingCount }} menunggu validasi
                    </span>
                @endif
            </div>
            <h2 class="font-display text-2xl leading-tight text-slate-900 dark:text-white sm:text-3xl">Grup &amp; Kepanitiaan</h2>
            <p class="max-w-xl text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
                Pengajuan kepanitiaan melalui persetujuan Kepala Unit, lalu dikelola oleh pengaju sebagai pengelola grup.
            </p>
        </div>

        @if($user->hasPermissionTo('group.request'))
            <button type="button" onclick="openModal('modalGroup')"
                class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98] sm:w-auto">
                <i class="bi bi-people-fill"></i>
                <span>Ajukan Grup Baru</span>
            </button>
        @endif
    </div>

    {{-- Notifikasi --}}
    @if(session('success'))
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 text-xs text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('success') }}</span>
        </div>
    @endif
    @if(session('error'))
        <div class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif
    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            <p class="mb-1 flex items-center gap-2 font-bold"><i class="bi bi-exclamation-triangle-fill"></i> Periksa kembali data pengajuan:</p>
            <ul class="ml-5 list-disc space-y-0.5">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
    @endif

    {{-- Filter status: satu baris, geser horizontal --}}
    @php
        $filters = [
            'all'      => 'Semua',
            'pending'  => 'Menunggu',
            'active'   => 'Aktif',
            'rejected' => 'Ditolak',
        ];
    @endphp
    <div class="-mx-4 overflow-x-auto no-scrollbar fade-x sm:mx-0">
        <div class="flex w-max items-center gap-2 px-4 text-xs sm:px-0">
            @foreach($filters as $key => $label)
                <a href="{{ route('groups.index', ['status' => $key]) }}"
                   class="inline-flex h-9 items-center whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $statusFilter === $key ? 'border-transparent bg-brand text-white shadow-brand' : 'border-slate-200 bg-white text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    {{-- Daftar grup --}}
    <div class="grid gap-3.5 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($groups as $g)
            @php
                $statusMap = [
                    'pending'  => ['Menunggu', 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30', 'bi-hourglass-split'],
                    'active'   => ['Aktif', 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30', 'bi-check-circle-fill'],
                    'rejected' => ['Ditolak', 'bg-rose-50 text-rose-800 border-rose-300 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30', 'bi-x-circle-fill'],
                    'archived' => ['Diarsipkan', 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-white/10 dark:text-slate-300 dark:border-white/15', 'bi-archive-fill'],
                ];
                [$sLabel, $sCls, $sIcon] = $statusMap[$g->status] ?? $statusMap['archived'];
                $myRole = $myMemberships[$g->id] ?? null;
                $catLabels = [
                    'kepanitiaan'  => 'Kepanitiaan',
                    'bidang_kerja' => 'Bidang Kerja',
                    'proyek'       => 'Proyek',
                    'lainnya'      => 'Lainnya',
                ];
            @endphp
            <article class="flex flex-col rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60">
                {{-- Tag --}}
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $sCls }}">
                        <i class="bi {{ $sIcon }}"></i> {{ $sLabel }}
                    </span>
                    @if($myRole === 'admin')
                        <span class="inline-flex items-center gap-1 rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">
                            <i class="bi bi-person-gear"></i> Pengelola
                        </span>
                    @elseif($myRole === 'member')
                        <span class="inline-flex items-center gap-1 rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                            <i class="bi bi-person-check"></i> Anggota
                        </span>
                    @endif
                </div>

                {{-- Judul --}}
                <h3 class="mt-3 break-words text-[15px] font-bold leading-snug text-slate-900 dark:text-white">{{ $g->name }}</h3>
                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                    {{ $catLabels[$g->category] ?? ucfirst($g->category) }}
                    &middot; {{ $g->unit_code ? 'Unit '.$g->unit_code : 'Skala Kampus' }}
                </p>

                @if($g->description)
                    <p class="mt-2.5 line-clamp-2 text-[13px] leading-relaxed text-slate-700 dark:text-slate-300">{{ $g->description }}</p>
                @endif

                @if($g->status === 'rejected' && $g->reject_reason)
                    <p class="mt-3 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-[11px] text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                        <span class="font-bold">Alasan:</span> {{ $g->reject_reason }}
                    </p>
                @endif

                {{-- Pengaju + anggota --}}
                <div class="mt-4 flex items-center gap-3 border-t border-slate-100 pt-3 dark:border-white/5">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold">{{ strtoupper(mb_substr($g->requester_name, 0, 1)) }}</span>
                    <div class="min-w-0 flex-1 leading-tight">
                        <div class="truncate text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $g->requester_name }}</div>
                        <div class="truncate text-[11px] text-slate-500 dark:text-slate-400">Pengaju</div>
                    </div>
                    <div class="shrink-0 text-right text-[11px] leading-tight text-slate-500 dark:text-slate-400">
                        <div class="text-[13px] font-bold text-slate-800 dark:text-slate-100">{{ $g->member_count }}</div>
                        <div>anggota</div>
                    </div>
                </div>

                {{-- Aksi --}}
                <a href="{{ route('groups.show', $g->id) }}"
                   class="mt-3 inline-flex h-10 items-center justify-center gap-1.5 rounded-xl bg-brand text-xs font-bold transition active:scale-[.98]">
                    <i class="bi bi-box-arrow-in-right"></i>
                    <span>{{ $g->status === 'pending' && $user->hasPermissionTo('group.approve') ? 'Validasi' : 'Buka Grup' }}</span>
                </a>
            </article>
        @empty
            <div class="col-span-full rounded-2xl border border-dashed border-slate-300 bg-white/40 p-10 text-center dark:border-white/10 dark:bg-slate-800/40">
                <i class="bi bi-people text-3xl text-slate-400"></i>
                <p class="mt-2 text-xs font-semibold text-slate-700 dark:text-slate-300">Belum ada grup kepanitiaan.</p>
                <p class="mt-1 text-[11px] text-slate-600 dark:text-slate-400">Ajukan pembentukan grup untuk memulai koordinasi kepanitiaan.</p>
            </div>
        @endforelse
    </div>
</div>

{{-- Modal Pengajuan Grup Baru --}}
@if($user->hasPermissionTo('group.request'))
<div id="modalGroup" class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-950/70 backdrop-blur-sm sm:items-center sm:p-4">
    <div class="max-h-[92vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-t-3xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/15 dark:bg-slate-900 sm:rounded-3xl sm:p-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
            <h3 class="font-display text-sm font-bold text-slate-900 dark:text-white">Ajukan Pembentukan Grup</h3>
            <button type="button" onclick="closeModal('modalGroup')"
                class="grid h-9 w-9 place-items-center rounded-full text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-white">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <form action="{{ route('groups.store') }}" method="POST" class="space-y-3.5 text-xs">
            @csrf
            <div>
                <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Nama Kepanitiaan / Grup</label>
                <input type="text" name="name" required maxlength="120" value="{{ old('name') }}"
                    placeholder="Contoh: Panitia Natal Kampus 2026"
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white dark:placeholder-slate-500">
            </div>

            <div class="grid gap-3.5 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Kategori</label>
                    <select name="category" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white">
                        <option value="kepanitiaan">Kepanitiaan Acara</option>
                        <option value="bidang_kerja">Bidang Kerja</option>
                        <option value="proyek">Proyek</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Cakupan</label>
                    <select name="scope" id="scopeSelect" onchange="toggleUnitField(this.value)" required
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white">
                        <option value="unit">Skala Unit Sekolah</option>
                        <option value="campus">Skala Kampus (Lintas Unit)</option>
                    </select>
                </div>
            </div>

            <div id="unitFieldContainer">
                <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Unit Sekolah</label>
                <select name="unit_id"
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white">
                    @foreach($units as $u)
                        <option value="{{ $u->id }}">Unit {{ $u->code }} ({{ $u->name }})</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Deskripsi / Tujuan Grup</label>
                <textarea name="description" rows="3" maxlength="500"
                    placeholder="Jelaskan singkat tujuan pembentukan grup kepanitiaan ini."
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm leading-relaxed text-slate-900 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white dark:placeholder-slate-500">{{ old('description') }}</textarea>
            </div>

            <p class="flex items-start gap-1.5 rounded-lg border border-blue-200 bg-blue-50 px-2.5 py-2 text-[11px] text-blue-800 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300">
                <i class="bi bi-info-circle-fill mt-0.5"></i>
                <span>Pengajuan dikirim ke Kepala Unit untuk divalidasi. Anda otomatis menjadi pengelola grup bila disetujui.</span>
            </p>

            <div class="grid grid-cols-2 gap-2 pt-2 sm:flex sm:justify-end">
                <button type="button" onclick="closeModal('modalGroup')"
                    class="inline-flex h-11 items-center justify-center rounded-xl bg-slate-100 px-5 font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">Batal</button>
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-brand px-5 font-bold transition active:scale-[.98]">Kirim Pengajuan</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openModal(id) { const m = document.getElementById(id); if (m) { m.classList.remove('hidden'); m.classList.add('flex'); } }
    function closeModal(id) { const m = document.getElementById(id); if (m) { m.classList.add('hidden'); m.classList.remove('flex'); } }

    function toggleUnitField(scope) {
        const cont = document.getElementById('unitFieldContainer');
        if (scope === 'campus') {
            cont.classList.add('hidden');
        } else {
            cont.classList.remove('hidden');
        }
    }
</script>
@endif
@endsection
