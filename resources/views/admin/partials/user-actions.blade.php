@php
    // Atribut data dipakai oleh modal dinamis di admin/users.blade.php
    $dataAttrs = 'data-id="'.$u->id.'"'
        .' data-nip="'.e($u->nip).'"'
        .' data-name="'.e($u->name).'"'
        .' data-email="'.e($u->email).'"'
        .' data-role="'.e($u->role_names).'"'
        .' data-units="'.e($u->unit_codes).'"'
        .' data-job="'.e($u->job_title).'"'
        .' data-phone="'.e($u->phone_wa).'"'
        .' data-birth="'.e($u->birth_date).'"'
        .' data-category="'.e($u->staff_category).'"'
        .' data-position="'.e($u->unit_position).'"';
    $actBtn = 'inline-flex h-9 w-full items-center justify-center gap-1.5 whitespace-nowrap rounded-xl border px-3 text-[11px] font-bold transition active:scale-[.98] sm:w-auto';
@endphp

<button type="button" {!! $dataAttrs !!} onclick="openEditUser(this)"
    class="{{ $actBtn }} border-slate-200 bg-white text-slate-700 hover:bg-slate-50 dark:border-white/10 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-white/10"
    title="Ubah data akun">
    <i class="bi bi-pencil-square"></i><span>Ubah</span>
</button>

<button type="button" {!! $dataAttrs !!} onclick="openResetPassword(this)"
    class="{{ $actBtn }} border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/15"
    title="Reset kata sandi">
    <i class="bi bi-key-fill"></i><span>Sandi</span>
</button>

@if($u->status === 'active' && $u->user_type === 'staff')
    <button type="button" {!! $dataAttrs !!} onclick="openImpersonate(this)"
        class="{{ $actBtn }} border-blue-300 bg-blue-50 text-blue-800 hover:bg-blue-100 dark:border-blue-500/30 dark:bg-blue-500/10 dark:text-blue-300 dark:hover:bg-blue-500/15"
        title="Masuk sebagai akun ini">
        <i class="bi bi-person-badge"></i><span>Simulasi</span>
    </button>
@endif

@if(! str_contains((string) $u->role_names, 'koordinator'))
<form action="{{ route('admin.users.toggle_status', $u->id) }}" method="POST" class="contents"
    onsubmit="return confirm('{{ $u->status === 'active' ? 'Nonaktifkan' : 'Aktifkan kembali' }} akun {{ $u->name }}?')">
    @csrf
    <button type="submit"
        class="{{ $actBtn }} {{ $u->status === 'active' ? 'border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100 dark:border-rose-500/30 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/15' : 'border-emerald-300 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300 dark:hover:bg-emerald-500/15' }}"
        title="{{ $u->status === 'active' ? 'Nonaktifkan akun' : 'Aktifkan akun' }}">
        <i class="bi {{ $u->status === 'active' ? 'bi-person-dash-fill' : 'bi-person-check-fill' }}"></i>
        <span>{{ $u->status === 'active' ? 'Nonaktifkan' : 'Aktifkan' }}</span>
    </button>
</form>
@endif
