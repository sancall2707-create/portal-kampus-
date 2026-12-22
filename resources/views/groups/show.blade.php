@extends('layouts.app')

@section('title', $group->name.' — Grup & Kepanitiaan')

@section('content')
<div class="w-full space-y-5 px-4 pb-8 pt-5 sm:px-6 sm:pt-8 lg:px-8">

    {{-- Navigasi balik --}}
    <a href="{{ route('groups.index') }}" class="inline-flex h-9 items-center gap-1.5 rounded-full border border-slate-200 bg-white px-3.5 text-xs font-semibold text-slate-600 transition dark:border-white/10 dark:bg-slate-800 dark:text-slate-300">
        <i class="bi bi-chevron-left text-[10px]"></i>
        <span>Daftar Grup</span>
    </a>

    @if($errors->any())
        <div class="rounded-xl border border-rose-200 bg-rose-50 p-3.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
            <ul class="ml-5 list-disc space-y-0.5">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
        </div>
    @endif

    {{-- Identitas grup --}}
    @php
        $statusMap = [
            'pending'  => ['Menunggu Persetujuan', 'bg-amber-100 text-amber-800 border-amber-300 dark:bg-amber-500/15 dark:text-amber-300 dark:border-amber-500/30', 'bi-hourglass-split'],
            'active'   => ['Aktif', 'bg-emerald-100 text-emerald-800 border-emerald-300 dark:bg-emerald-500/15 dark:text-emerald-300 dark:border-emerald-500/30', 'bi-check-circle-fill'],
            'rejected' => ['Ditolak', 'bg-rose-100 text-rose-800 border-rose-300 dark:bg-rose-500/15 dark:text-rose-300 dark:border-rose-500/30', 'bi-x-circle-fill'],
            'archived' => ['Diarsipkan', 'bg-slate-100 text-slate-700 border-slate-300 dark:bg-white/10 dark:text-slate-300 dark:border-white/15', 'bi-archive-fill'],
        ];
        [$sLabel, $sCls, $sIcon] = $statusMap[$group->status] ?? $statusMap['archived'];
        $catLabels = ['kepanitiaan' => 'Kepanitiaan Acara', 'bidang_kerja' => 'Bidang Kerja', 'proyek' => 'Proyek', 'lainnya' => 'Lainnya'];
    @endphp

    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5">
        <div class="flex flex-wrap items-center gap-1.5">
            <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide {{ $sCls }}">
                <i class="bi {{ $sIcon }}"></i>{{ $sLabel }}
            </span>
            <span class="rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">
                {{ $catLabels[$group->category] ?? ucfirst($group->category) }}
            </span>
        </div>

        <h2 class="mt-3 break-words font-display text-2xl leading-tight text-slate-900 dark:text-white sm:text-3xl">{{ $group->name }}</h2>
        <p class="mt-1 text-[13px] text-slate-600 dark:text-slate-300">
            {{ $group->unit_code ? 'Unit '.$group->unit_code.' — '.$group->unit_name : 'Skala Kampus (Lintas Unit)' }}
        </p>

        @if($group->description)
            <p class="mt-4 border-t border-slate-100 pt-4 text-[14px] leading-relaxed text-slate-700 dark:border-white/5 dark:text-slate-300">{{ $group->description }}</p>
        @endif

        <dl class="mt-4 grid grid-cols-2 gap-2.5 border-t border-slate-100 pt-4 text-xs dark:border-white/5 sm:grid-cols-4">
            <div class="rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/5">
                <dt class="label-caps">Pengaju</dt>
                <dd class="mt-1 break-words font-semibold text-slate-900 dark:text-white">{{ $group->requester_name }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/5">
                <dt class="label-caps">Diajukan</dt>
                <dd class="mt-1 font-mono text-slate-700 dark:text-slate-300">{{ \Carbon\Carbon::parse($group->created_at)->translatedFormat('d M Y') }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/5">
                <dt class="label-caps">Validator</dt>
                <dd class="mt-1 break-words font-semibold text-slate-900 dark:text-white">{{ $group->reviewer_name ?? '—' }}</dd>
            </div>
            <div class="rounded-xl bg-slate-50 px-3 py-2.5 dark:bg-white/5">
                <dt class="label-caps">Anggota</dt>
                <dd class="mt-1 font-mono font-semibold text-slate-900 dark:text-white">{{ $members->count() }} orang</dd>
            </div>
        </dl>

        @if($group->status === 'rejected' && $group->reject_reason)
            <p class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2.5 text-xs text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300">
                <span class="font-bold">Alasan penolakan:</span> {{ $group->reject_reason }}
            </p>
        @endif
    </section>

    {{-- Panel validasi untuk Kepala Unit / Koordinator --}}
    @if($canReview)
        <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5">
            <h3 class="label-caps">Validasi Pengajuan Grup</h3>
            <p class="mt-2 text-[13px] leading-relaxed text-slate-600 dark:text-slate-300">
                Setujui agar grup aktif dan pengaju dapat mengelola anggota, atau tolak dengan alasan yang jelas.
            </p>

            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                <form action="{{ route('groups.review', $group->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="decision" value="approve">
                    <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl btn-primary px-4 text-sm font-bold text-white transition hover:btn-primary active:scale-[.98]">
                        <i class="bi bi-check2-circle"></i>
                        <span>Setujui Pembentukan Grup</span>
                    </button>
                </form>

                <form action="{{ route('groups.review', $group->id) }}" method="POST" class="space-y-2">
                    @csrf
                    <input type="hidden" name="decision" value="reject">
                    <input type="text" name="reject_reason" required maxlength="300"
                        placeholder="Alasan penolakan (wajib)"
                        class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-rose-600 dark:border-white/15 dark:bg-slate-950 dark:text-white dark:placeholder-slate-500">
                    <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-rose-700 px-4 text-sm font-bold text-white transition hover:bg-rose-600 active:scale-[.98]">
                        <i class="bi bi-x-circle"></i>
                        <span>Tolak Pengajuan</span>
                    </button>
                </form>
            </div>
        </section>
    @endif

    {{-- Pesan grup: hanya pengaju + maks. penunjukan yang boleh kirim --}}
    @if($group->status === 'active')
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-card dark:border-white/10 dark:bg-slate-800/60 sm:p-5">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-display text-base text-slate-900 dark:text-white">Pesan Grup</h3>
            @if($isOwner)
                <span class="font-mono text-[11px] text-slate-600 dark:text-slate-400">Pengirim ditunjuk: {{ $posterCount }}/{{ $maxPosters }}</span>
            @endif
        </div>

        @if($canPost)
            <form action="{{ route('groups.post_message', $group->id) }}" method="POST" class="mt-3 space-y-2">
                @csrf
                <textarea name="body" rows="3" required maxlength="2000" placeholder="Tulis pesan untuk seluruh anggota grup"
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-900 dark:text-white">{{ old('body') }}</textarea>
                <button type="submit" class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold transition active:scale-[.98] sm:w-auto">
                    <i class="bi bi-send-fill"></i><span>Kirim Pesan</span>
                </button>
            </form>
        @else
            <p class="mt-2 text-[12px] text-slate-600 dark:text-slate-400">Hanya pengaju grup dan pengirim yang ditunjuk yang dapat mengirim pesan.</p>
        @endif

        <div class="mt-4 space-y-2">
            @forelse($messages as $msg)
                @php
                    $canEditMsg = $canPost && (int) $msg->sender_id === (int) $user->id;
                    $canDelMsg = $canPost;
                @endphp
                <div class="rounded-xl border border-lime-400 border-l-4 border-l-lime-600 bg-lime-200 px-3.5 py-3 shadow-sm dark:border-lime-400/60 dark:border-l-lime-400 dark:bg-lime-400/30">
                    <div class="flex items-center justify-between gap-2 text-[11px] text-lime-900 dark:text-lime-100">
                        <span class="font-semibold text-lime-950 dark:text-lime-100">{{ $msg->sender_name }}</span>
                        <span class="font-mono">{{ $msg->edited_at ? 'diedit · ' : '' }}{{ \Carbon\Carbon::parse($msg->created_at)->translatedFormat('d M Y H:i') }}</span>
                    </div>
                    <p id="msgText{{ $msg->id }}" class="mt-1 whitespace-pre-line break-words text-[13px] leading-relaxed text-slate-900 dark:text-white">{{ $msg->body }}</p>

                    @if($canEditMsg)
                        <form id="msgEdit{{ $msg->id }}" action="{{ route('groups.update_message', [$group->id, $msg->id]) }}" method="POST" class="mt-2 hidden space-y-2">
                            @csrf @method('PUT')
                            <textarea name="body" rows="3" required maxlength="2000"
                                class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-[13px] text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-900 dark:text-white">{{ $msg->body }}</textarea>
                            <div class="flex justify-end gap-2">
                                <button type="button" onclick="toggleEditMsg({{ $msg->id }})" class="h-8 rounded-full bg-slate-200 px-3 text-[11px] font-bold text-slate-700">Batal</button>
                                <button type="submit" class="h-8 rounded-full bg-brand px-3 text-[11px] font-bold">Simpan</button>
                            </div>
                        </form>
                    @endif

                    @if($canEditMsg || $canDelMsg)
                        <div class="mt-2 flex gap-3 text-[11px] font-semibold">
                            @if($canEditMsg)
                                <button type="button" onclick="toggleEditMsg({{ $msg->id }})" class="text-blue-800 dark:text-blue-200"><i class="bi bi-pencil"></i> Edit</button>
                            @endif
                            @if($canDelMsg)
                                <form action="{{ route('groups.delete_message', [$group->id, $msg->id]) }}" method="POST" onsubmit="return confirm('Hapus pesan ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-rose-800 dark:text-rose-200"><i class="bi bi-trash"></i> Hapus</button>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>
            @empty
                <p class="py-4 text-center text-xs text-slate-600 dark:text-slate-400">Belum ada pesan.</p>
            @endforelse
        </div>
        <script nonce="{{ $cspNonce ?? '' }}">
            function toggleEditMsg(id) {
                var f = document.getElementById('msgEdit' + id), t = document.getElementById('msgText' + id);
                if (!f || !t) return;
                f.classList.toggle('hidden'); t.classList.toggle('hidden');
            }
        </script>
    </section>
    @endif

    {{-- Daftar anggota --}}
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-card dark:border-white/10 dark:bg-slate-800/60">
        <header class="flex flex-col gap-3 border-b border-slate-100 px-4 py-4 dark:border-white/10 sm:flex-row sm:items-center sm:justify-between sm:px-5">
            <div>
                <h3 class="font-display text-base text-slate-900 dark:text-white">Anggota Grup</h3>
                <p class="mt-0.5 text-[12px] text-slate-600 dark:text-slate-400">Pengelola dapat menambah atau mengeluarkan anggota.</p>
            </div>
            @if($canManage && $candidates->isNotEmpty())
                <button type="button" onclick="openModal('modalMember')"
                    class="inline-flex h-11 w-full shrink-0 items-center justify-center gap-2 rounded-xl bg-brand px-5 text-sm font-bold shadow-brand transition active:scale-[.98] sm:h-10 sm:w-auto">
                    <i class="bi bi-person-plus-fill"></i>
                    <span>Tambah Anggota</span>
                </button>
            @endif
        </header>

        {{-- Kartu anggota di mobile --}}
        <div class="divide-y divide-slate-100 dark:divide-white/10 sm:hidden">
            @forelse($members as $m)
                <div class="flex items-start gap-3 p-4">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand text-xs font-bold uppercase">
                        {{ mb_substr($m->name, 0, 2) }}
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="break-words text-sm font-semibold text-slate-900 dark:text-white">{{ $m->name }}</p>
                        <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $m->nip ?? '—' }} &middot; {{ $m->unit_codes ?? 'Kampus' }}</p>
                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            @if($m->member_role === 'admin' || $m->can_post || (int) $m->user_id === (int) $group->requested_by)
                                <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">
                                    <i class="bi bi-person-gear"></i> Admin
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                                    Anggota
                                </span>
                            @endif
                            @if($isOwner && $group->status === 'active' && (int) $m->user_id !== (int) $group->requested_by)
                                <form action="{{ route('groups.toggle_poster', [$group->id, $m->membership_id]) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-full border px-3 text-[10px] font-bold {{ $m->can_post ? 'border-amber-300 text-amber-700' : 'border-blue-300 text-blue-700' }}">
                                        <i class="bi bi-chat-dots"></i> {{ $m->can_post ? 'Cabut Kirim Pesan' : 'Tunjuk Kirim Pesan' }}
                                    </button>
                                </form>
                            @endif
                            @if($canManage && (int) $m->user_id !== (int) $group->requested_by)
                                <form action="{{ route('groups.remove_member', [$group->id, $m->membership_id]) }}" method="POST" class="ml-auto"
                                    onsubmit="return confirm('Keluarkan {{ $m->name }} dari grup ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-full border border-rose-300 px-3 text-[10px] font-bold text-rose-700 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                        <i class="bi bi-person-dash"></i> Keluarkan
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <p class="p-8 text-center text-xs text-slate-600 dark:text-slate-400">Belum ada anggota.</p>
            @endforelse
        </div>

        {{-- Tabel anggota di desktop --}}
        <div class="hidden overflow-x-auto sm:block">
            <table class="w-full border-collapse text-left text-xs">
                <thead class="border-b border-slate-200 bg-slate-50 text-[11px] font-semibold uppercase tracking-wider text-slate-700 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">
                    <tr>
                        <th class="px-5 py-3">Nama Pegawai</th>
                        <th class="px-5 py-3">Kode Akun</th>
                        <th class="px-5 py-3">Unit</th>
                        <th class="px-5 py-3">Peran dalam Grup</th>
                        <th class="px-5 py-3">Bergabung</th>
                        @if($canManage)<th class="px-5 py-3 text-right">Aksi</th>@endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-slate-700 dark:divide-white/10 dark:text-slate-300">
                    @forelse($members as $m)
                        <tr class="transition hover:bg-slate-50 dark:hover:bg-white/5">
                            <td class="px-5 py-3">
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $m->name }}</div>
                                <div class="text-[11px] text-slate-600 dark:text-slate-400">{{ $m->job_title ?? 'Pegawai' }}</div>
                            </td>
                            <td class="px-5 py-3 font-mono">{{ $m->nip ?? '—' }}</td>
                            <td class="px-5 py-3 font-mono">{{ $m->unit_codes ?? 'Kampus' }}</td>
                            <td class="px-5 py-3">
                                @if($m->member_role === 'admin' || $m->can_post || (int) $m->user_id === (int) $group->requested_by)
                                    <span class="inline-flex items-center gap-1 whitespace-nowrap rounded-full border border-blue-200 bg-blue-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-blue-700 dark:border-blue-500/30 dark:bg-blue-500/15 dark:text-blue-300">
                                        <i class="bi bi-person-gear"></i> Admin
                                    </span>
                                @else
                                    <span class="inline-flex whitespace-nowrap rounded-full border border-slate-200 bg-slate-50 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-slate-600 dark:border-white/10 dark:bg-white/5 dark:text-slate-300">Anggota</span>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-mono text-[11px]">{{ \Carbon\Carbon::parse($m->joined_at)->translatedFormat('d M Y') }}</td>
                            @if($canManage)
                                <td class="px-5 py-3 text-right">
                                    @if($isOwner && $group->status === 'active' && (int) $m->user_id !== (int) $group->requested_by)
                                <form action="{{ route('groups.toggle_poster', [$group->id, $m->membership_id]) }}" method="POST" class="inline mr-1">
                                    @csrf
                                    <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-full border px-3 text-[10px] font-bold {{ $m->can_post ? 'border-amber-300 text-amber-700' : 'border-blue-300 text-blue-700' }}">
                                        <i class="bi bi-chat-dots"></i> {{ $m->can_post ? 'Cabut Kirim Pesan' : 'Tunjuk Kirim Pesan' }}
                                    </button>
                                </form>
                            @endif
                                    @if((int) $m->user_id !== (int) $group->requested_by)
                                        <form action="{{ route('groups.remove_member', [$group->id, $m->membership_id]) }}" method="POST" class="inline"
                                            onsubmit="return confirm('Keluarkan {{ $m->name }} dari grup ini?')">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="inline-flex h-8 items-center gap-1 rounded-full border border-rose-300 px-3 text-[10px] font-bold text-rose-700 transition hover:bg-rose-50 dark:border-rose-500/30 dark:text-rose-300 dark:hover:bg-rose-500/10">
                                                <i class="bi bi-person-dash"></i> Keluarkan
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[10px] text-slate-600 dark:text-slate-300">Pengaju grup</span>
                                    @endif
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="px-5 py-12 text-center">
                                <i class="bi bi-person-x text-2xl text-slate-400"></i>
                                <p class="mt-2 text-xs font-semibold text-slate-700 dark:text-slate-300">Belum ada anggota terdaftar.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>

{{-- Modal Tambah Anggota --}}
@if($canManage && $candidates->isNotEmpty())
<div id="modalMember" class="fixed inset-0 z-50 hidden items-end justify-center bg-slate-950/70 backdrop-blur-sm sm:items-center sm:p-4">
    <div class="max-h-[92vh] w-full max-w-lg space-y-4 overflow-y-auto rounded-t-3xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-white/15 dark:bg-slate-900 sm:rounded-3xl sm:p-6">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3 dark:border-white/10">
            <h3 class="font-display text-sm font-bold text-slate-900 dark:text-white">Tambah Anggota Grup</h3>
            <button type="button" onclick="closeModal('modalMember')"
                class="grid h-9 w-9 place-items-center rounded-full text-slate-600 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-white/10 dark:hover:text-white">
                <i class="bi bi-x-lg"></i>
            </button>
        </div>

        <form action="{{ route('groups.add_member', $group->id) }}" method="POST" class="space-y-3 text-xs">
            @csrf
            <div>
                <label class="mb-1 block font-bold text-slate-700 dark:text-slate-300">Peran dalam Grup</label>
                <select name="member_role" required
                    class="w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white">
                    <option value="member">Anggota</option>
                    <option value="admin">Pengelola (dapat menambah anggota)</option>
                </select>
            </div>

            <div>
                <div class="mb-1 flex items-center justify-between">
                    <label class="block font-bold text-slate-700 dark:text-slate-300">Pilih Pegawai (maks. 50)</label>
                    <span id="memberCount" class="font-mono text-[11px] text-slate-600 dark:text-slate-400">0 dipilih</span>
                </div>
                <input type="text" id="memberSearch" onkeyup="filterCandidates(this.value)"
                    placeholder="Cari nama atau Kode Akun pegawai"
                    class="mb-2 w-full rounded-xl border border-slate-300 bg-slate-50 px-3.5 py-2.5 text-sm text-slate-900 placeholder-slate-500 focus:outline-none focus:ring-2 focus:ring-blue-600 dark:border-white/15 dark:bg-slate-950 dark:text-white dark:placeholder-slate-500">

                <div class="max-h-56 space-y-1 overflow-y-auto rounded-xl border border-slate-200 p-2 dark:border-white/10">
                    @foreach($candidates as $c)
                        <label class="candidate-row flex cursor-pointer items-center gap-2.5 rounded-lg px-2 py-2 transition hover:bg-slate-50 dark:hover:bg-white/5"
                               data-search="{{ strtolower($c->name.' '.$c->nip) }}">
                            <input type="checkbox" name="user_ids[]" value="{{ $c->id }}" onchange="updateMemberCount()"
                                class="h-4 w-4 shrink-0 rounded border-slate-400 text-blue-700 focus:ring-blue-600">
                            <span class="min-w-0 flex-1">
                                <span class="block truncate font-semibold text-slate-900 dark:text-white">{{ $c->name }}</span>
                                <span class="block truncate font-mono text-[10px] text-slate-600 dark:text-slate-400">
                                    {{ $c->nip ?? '—' }} &middot; {{ $c->unit_codes ?? 'Kampus' }} &middot; {{ $c->job_title ?? 'Pegawai' }}
                                </span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2 pt-2 sm:flex sm:justify-end">
                <button type="button" onclick="closeModal('modalMember')"
                    class="inline-flex h-11 items-center justify-center rounded-xl bg-slate-100 px-5 font-semibold text-slate-700 transition hover:bg-slate-200 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">Batal</button>
                <button type="submit" class="inline-flex h-11 items-center justify-center rounded-xl bg-brand px-5 font-bold transition active:scale-[.98]">Tambahkan</button>
            </div>
        </form>
    </div>
</div>

<script nonce="{{ $cspNonce ?? '' }}">
    function openModal(id) { const m = document.getElementById(id); if (m) { m.classList.remove('hidden'); m.classList.add('flex'); } }
    function closeModal(id) { const m = document.getElementById(id); if (m) { m.classList.add('hidden'); m.classList.remove('flex'); } }

    function updateMemberCount() {
        const n = document.querySelectorAll('input[name="user_ids[]"]:checked').length;
        document.getElementById('memberCount').textContent = n + ' dipilih';
    }

    function filterCandidates(term) {
        const q = term.toLowerCase().trim();
        document.querySelectorAll('.candidate-row').forEach(function (row) {
            const match = row.dataset.search.indexOf(q) !== -1;
            row.classList.toggle('hidden', q !== '' && !match);
        });
    }
</script>
@endif
@endsection
