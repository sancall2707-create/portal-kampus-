@php
    $inp = 'w-full rounded-xl border border-slate-200 bg-white px-3 py-2.5 text-sm text-slate-900 dark:border-white/10 dark:bg-slate-800 dark:text-white';
    $lbl = 'mb-1 block text-[11px] font-bold uppercase tracking-wide text-slate-500 dark:text-slate-400';
    $v = fn($k, $d = '') => old($k, $row->$k ?? $d);
    $placeholder = ['tempat' => 'mis. Aula SMA, Gua Maria', 'kendaraan' => 'mis. Toyota Hiace B 1234 XX', 'fasilitas' => 'mis. Proyektor, Sound system'][$tab];
@endphp
<div>
    <label class="{{ $lbl }}">Nama</label>
    <input type="text" name="name" value="{{ $v('name') }}" required maxlength="150" placeholder="{{ $placeholder }}" class="{{ $inp }}">
</div>

@if($tab === 'fasilitas')
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="{{ $lbl }}">Stok</label>
            <input type="number" name="total_stock" min="0" value="{{ $v('total_stock', 1) }}" required class="{{ $inp }}">
        </div>
        <div>
            <label class="{{ $lbl }}">Skala</label>
            <select name="unit_scope" class="{{ $inp }}">
                <option value="campus" @selected($v('unit_scope', 'campus') === 'campus')>campus</option>
                @foreach($units as $u)
                    <option value="{{ $u->code }}" @selected($v('unit_scope') === $u->code)>{{ $u->code }}</option>
                @endforeach
            </select>
        </div>
    </div>
    @if($row)
        <label class="flex items-center gap-2 text-xs font-semibold text-slate-700 dark:text-slate-200">
            <input type="checkbox" name="is_active" value="1" @checked($row->is_active)> Aktif
        </label>
    @endif
@else
    <div class="grid grid-cols-2 gap-3">
        <div>
            <label class="{{ $lbl }}">Kategori</label>
            <select name="category_id" required class="{{ $inp }}">
                @foreach($categories as $c)
                    <option value="{{ $c->id }}" @selected((int) $v('category_id') === $c->id)>{{ $c->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">{{ $tab === 'kendaraan' ? 'Jumlah kursi' : 'Kapasitas' }}</label>
            <input type="number" name="capacity" min="1" value="{{ $v('capacity') }}" class="{{ $inp }}">
        </div>
        <div>
            <label class="{{ $lbl }}">Skala</label>
            <select name="scope" class="{{ $inp }}">
                <option value="campus" @selected($v('scope', 'campus') === 'campus')>Kampus</option>
                <option value="unit" @selected($v('scope') === 'unit')>Unit</option>
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Unit (bila skala Unit)</label>
            <select name="unit_id" class="{{ $inp }}">
                <option value="">—</option>
                @foreach($units as $u)
                    <option value="{{ $u->id }}" @selected((int) $v('unit_id') === $u->id)>{{ $u->code }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Dapat dipinjam</label>
            <select name="visibility" class="{{ $inp }}">
                <option value="internal" @selected($v('visibility', 'internal') === 'internal')>Internal saja</option>
                <option value="public" @selected($v('visibility') === 'public')>Umum</option>
            </select>
        </div>
        <div>
            <label class="{{ $lbl }}">Status</label>
            <select name="status" class="{{ $inp }}">
                <option value="active" @selected($v('status', 'active') === 'active')>Aktif</option>
                <option value="maintenance" @selected($v('status') === 'maintenance')>Perawatan</option>
                <option value="inactive" @selected($v('status') === 'inactive')>Nonaktif</option>
            </select>
        </div>
    </div>
    <div>
        <label class="{{ $lbl }}">Catatan perawatan</label>
        <input type="text" name="maintenance_note" maxlength="255" value="{{ $v('maintenance_note') }}" class="{{ $inp }}">
    </div>
    <div>
        <label class="{{ $lbl }}">Deskripsi</label>
        <textarea name="description" rows="2" maxlength="1000" class="{{ $inp }}">{{ $v('description') }}</textarea>
    </div>
    <div>
        <label class="{{ $lbl }}">Tata tertib peminjaman</label>
        <textarea name="rules_text" rows="2" maxlength="2000" class="{{ $inp }}">{{ $v('rules_text') }}</textarea>
    </div>
@endif
