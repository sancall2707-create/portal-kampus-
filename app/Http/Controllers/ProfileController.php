<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Profil milik sendiri. Kode Akun, peran, unit, dan tanggal lahir dikelola pimpinan.
 */
class ProfileController extends Controller
{
    private function blockWhileImpersonating()
    {
        abort_if(session()->has('impersonator_id'), 403, 'Profil tidak dapat diubah saat mode simulasi akun.');
    }

    public function edit()
    {
        $user = Auth::user()->load('units');

        return view('profile.edit', compact('user'));
    }

    public function update(Request $request)
    {
        $this->blockWhileImpersonating();
        $user = Auth::user();

        $validated = $request->validate([
            'name'     => ['required', 'string', 'max:150'],
            'email'    => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone_wa' => ['nullable', 'string', 'max:25'],
            'photo'    => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ], [
            'email.unique' => 'Email tersebut sudah dipakai akun lain.',
            'photo.image'  => 'Berkas harus berupa gambar.',
            'photo.mimes'  => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max'    => 'Ukuran foto maksimal 3 MB.',
        ]);

        $data = [
            'name'     => $validated['name'],
            'email'    => $validated['email'] ?? null,
            'phone_wa' => $validated['phone_wa'] ?? null,
        ];

        if ($request->hasFile('photo')) {
            $old = $user->photo_path;
            $data['photo_path'] = $request->file('photo')->store('avatars', 'local');
            if ($old) {
                Storage::disk('local')->delete($old);
            }
        }

        $user->update($data);

        return redirect()->route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    public function removePhoto()
    {
        $this->blockWhileImpersonating();
        $user = Auth::user();

        if ($user->photo_path) {
            Storage::disk('local')->delete($user->photo_path);
            $user->update(['photo_path' => null]);
        }

        return redirect()->route('profile.edit')->with('success', 'Foto profil dihapus.');
    }

    public function updatePassword(Request $request)
    {
        $this->blockWhileImpersonating();
        $user = Auth::user();

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'new_password'     => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'new_password.min'       => 'Kata sandi baru minimal 8 karakter.',
            'new_password.confirmed' => 'Konfirmasi kata sandi tidak sama.',
        ]);

        if (! Hash::check($validated['current_password'], $user->password)) {
            return back()->withErrors(['current_password' => 'Kata sandi saat ini salah.']);
        }

        $user->update(['password' => $validated['new_password']]);

        DB::table('activity_log')->insert([
            'log_name'     => 'profile',
            'description'  => "Ganti kata sandi sendiri {$user->nip}",
            'subject_type' => User::class,
            'subject_id'   => $user->id,
            'event'        => 'password_changed_self',
            'causer_type'  => User::class,
            'causer_id'    => $user->id,
            'properties'   => json_encode(['nip' => $user->nip]),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);

        return redirect()->route('profile.edit')->with('success_password', 'Kata sandi berhasil diganti.');
    }

    /** Foto profil disajikan lewat controller (disk privat), hanya untuk pengguna login. */
    public function photo($id)
    {
        $user = User::select('id', 'photo_path')->findOrFail($id);
        abort_unless($user->photo_path && Storage::disk('local')->exists($user->photo_path), 404);

        return Storage::disk('local')->response($user->photo_path, null, [
            'Cache-Control' => 'private, max-age=86400',
        ]);
    }
}
