<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Akun pegawai per unit, dikelola kepala sekolah untuk unitnya sendiri.
 */
class UnitAccountController extends Controller
{
    /** Peran yang boleh dibuat kepala sekolah => [kategori staf, posisi di unit]. */
    private const ROLE_MAP = [
        'guru'             => ['guru', 'guru'],
        'tata_usaha'       => ['tata_usaha', 'tata_usaha'],
        'satpam_pelaksana' => ['satpam', 'satpam'],
    ];

    private function ownUnitIds(): array
    {
        $user = Auth::user();
        abort_unless($user && $user->hasRole('kepala_sekolah'), 403, 'Hanya kepala sekolah yang dapat mengelola akun unit.');

        $ids = $user->units()->pluck('units.id')->all();
        abort_if(empty($ids), 403, 'Akun Anda belum ditempatkan pada unit.');

        return $ids;
    }

    /** Akun yang boleh diurus: aktif di unit sendiri, bukan pimpinan. */
    private function manageableQuery(array $unitIds)
    {
        return User::query()
            ->whereHas('placements', fn ($q) => $q->whereIn('unit_id', $unitIds)->whereNull('end_date'))
            ->whereDoesntHave('roles', fn ($q) => $q->whereIn('name', ['kepala_sekolah', 'koordinator']))
            ->where('id', '!=', Auth::id());
    }

    public function index(Request $request)
    {
        $unitIds = $this->ownUnitIds();
        $search = trim((string) $request->get('q', ''));

        $users = $this->manageableQuery($unitIds)
            ->with(['roles', 'units'])
            ->when($search !== '', fn ($q) => $q->where(function ($w) use ($search) {
                $w->where('name', 'like', "%{$search}%")->orWhere('nip', 'like', "%{$search}%");
            }))
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $units = DB::table('units')->whereIn('id', $unitIds)->orderBy('sort_order')->get();

        return view('unit-accounts.index', [
            'users'  => $users,
            'units'  => $units,
            'search' => $search,
            'roles'  => array_keys(self::ROLE_MAP),
        ]);
    }

    public function store(Request $request)
    {
        $unitIds = $this->ownUnitIds();

        $validated = $request->validate([
            'nip'       => ['required', 'string', 'max:30', 'unique:users,nip'],
            'name'      => ['required', 'string', 'max:150'],
            'email'     => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password'  => ['required', 'string', 'min:8'],
            'role'      => ['required', 'in:' . implode(',', array_keys(self::ROLE_MAP))],
            'unit_id'   => ['required', 'in:' . implode(',', $unitIds)],
            'job_title' => ['nullable', 'string', 'max:120'],
            'phone_wa'  => ['nullable', 'string', 'max:25'],
            'birth_date' => ['required', 'date', 'before:today', 'after:1930-01-01'],
        ], [
            'birth_date.required' => 'Tanggal lahir wajib diisi.',
            'birth_date.before'   => 'Tanggal lahir harus sebelum hari ini.',
            'nip.unique'     => 'Kode Akun tersebut sudah terdaftar pada akun lain.',
            'email.unique'   => 'Email tersebut sudah dipakai akun lain.',
            'password.min'   => 'Kata sandi minimal 8 karakter.',
            'unit_id.in'     => 'Unit di luar wewenang Anda.',
            'role.in'        => 'Peran tidak diizinkan.',
        ]);

        [$category, $position] = self::ROLE_MAP[$validated['role']];

        DB::transaction(function () use ($validated, $category, $position) {
            $user = User::create([
                'user_type'      => 'staff',
                'nip'            => $validated['nip'],
                'name'           => $validated['name'],
                'email'          => $validated['email'] ?? null,
                'password'       => $validated['password'],
                'job_title'      => $validated['job_title'] ?? null,
                'staff_category' => $category,
                'phone_wa'       => $validated['phone_wa'] ?? null,
                'birth_date'     => $validated['birth_date'],
                'status'         => 'active',
            ]);

            $user->assignRole($validated['role']);

            DB::table('user_units')->insert([
                'user_id'    => $user->id,
                'unit_id'    => $validated['unit_id'],
                'position'   => $position,
                'is_primary' => true,
                'start_date' => now()->toDateString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->log('account_created_by_head', "Kepala sekolah membuat akun {$user->nip}", $user->id, ['nip' => $user->nip]);
        });

        return redirect()->route('unit-accounts.index')
            ->with('success', "Akun {$validated['name']} ({$validated['nip']}) berhasil dibuat.");
    }

    public function updateBirthDate(Request $request, $id)
    {
        $unitIds = $this->ownUnitIds();

        $validated = $request->validate([
            'birth_date' => ['required', 'date', 'before:today', 'after:1930-01-01'],
        ], ['birth_date.required' => 'Tanggal lahir wajib diisi.']);

        $target = $this->manageableQuery($unitIds)->findOrFail($id);
        $target->update(['birth_date' => $validated['birth_date']]);

        $this->log('birth_date_updated_by_head', "Kepala sekolah memperbarui tanggal lahir akun {$target->nip}", $target->id, ['nip' => $target->nip]);

        return redirect()->route('unit-accounts.index')
            ->with('success', "Tanggal lahir {$target->name} diperbarui.");
    }

    public function resetPassword(Request $request, $id)
    {
        $unitIds = $this->ownUnitIds();

        $validated = $request->validate([
            'new_password' => ['required', 'string', 'min:8'],
        ], [
            'new_password.min' => 'Kata sandi baru minimal 8 karakter.',
        ]);

        $target = $this->manageableQuery($unitIds)->findOrFail($id);
        $target->update(['password' => $validated['new_password']]);

        $this->log('password_reset_by_head', "Kepala sekolah reset kata sandi akun {$target->nip}", $target->id, ['nip' => $target->nip]);

        return redirect()->route('unit-accounts.index')
            ->with('success', "Kata sandi {$target->name} berhasil diperbarui.");
    }

    private function log(string $event, string $description, int $subjectId, array $props): void
    {
        DB::table('activity_log')->insert([
            'log_name'     => 'unit',
            'description'  => $description,
            'subject_type' => User::class,
            'subject_id'   => $subjectId,
            'event'        => $event,
            'causer_type'  => User::class,
            'causer_id'    => Auth::id(),
            'properties'   => json_encode($props),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }
}
