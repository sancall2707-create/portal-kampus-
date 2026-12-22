@php
    $adminTabs = [
        'dashboard'   => ['route' => 'admin.dashboard',   'icon' => 'bi-speedometer2',   'label' => 'Ringkasan'],
        'users'       => ['route' => 'admin.users',       'icon' => 'bi-people-fill',    'label' => 'Akun Pegawai'],
        'delegations' => ['route' => 'admin.delegations', 'icon' => 'bi-person-fill-up', 'label' => 'Delegasi Wewenang'],
        'audit'       => ['route' => 'admin.audit',       'icon' => 'bi-shield-check',   'label' => 'Jejak Audit'],
        'master'      => ['route' => 'admin.master',      'icon' => 'bi-diagram-3-fill', 'label' => 'Data Induk'],
    ];
@endphp

{{-- Satu baris, geser horizontal; tepi ke tepi di layar kecil --}}
<nav class="-mx-4 overflow-x-auto no-scrollbar fade-x sm:mx-0" id="adminTabsScroll" aria-label="Navigasi panel koordinator">
    <div class="flex w-max items-center gap-2 px-4 text-xs sm:px-0">
        @foreach($adminTabs as $key => $tab)
            <a href="{{ route($tab['route']) }}"
               class="inline-flex h-9 items-center gap-2 whitespace-nowrap rounded-full border px-4 font-semibold transition {{ $active === $key ? 'is-active border-transparent bg-brand text-white shadow-brand' : 'border-slate-200 bg-white text-slate-600 dark:border-white/10 dark:bg-slate-800 dark:text-slate-300' }}">
                <i class="bi {{ $tab['icon'] }}"></i>
                <span>{{ $tab['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
<script nonce="{{ $cspNonce ?? '' }}">
    document.querySelector('#adminTabsScroll .is-active')?.scrollIntoView({inline: 'center', block: 'nearest'});
</script>
