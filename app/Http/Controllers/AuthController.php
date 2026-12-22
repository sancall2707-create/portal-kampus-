<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman login utama.
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    /**
     * Proses autentikasi login staf (Kode Akun / Email).
     */
    public function login(Request $request)
    {
        // Hanya 'login' yang di-trim; password tidak pernah diubah.
        $request->merge(['login' => is_string($request->input('login')) ? trim($request->input('login')) : $request->input('login')]);

        $credentials = $request->validate([
            'login'    => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'login.required'    => 'Kode Akun atau email wajib diisi.',
            'login.max'         => 'Kode Akun atau email maksimal 255 karakter.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.max'      => 'Kata sandi maksimal 255 karakter.',
        ]);

        $loginInput = $credentials['login'];
        $password   = $credentials['password'];
        $remember   = $request->boolean('remember');

        // --- Pembatasan percobaan login ---
        $throttleKey = Str::transliterate(Str::lower($loginInput).'|'.$request->ip());
        $ipKey       = 'login-ip-fail|'.$request->ip();
        $lockKey     = 'login-ip-lock|'.$request->ip();

        if (Cache::has($lockKey)) {
            return $this->loginBlocked($request, $loginInput, 'Akun terkunci sementara karena terlalu banyak percobaan gagal.', max(1, (int) (Cache::get($lockKey) - time())));
        }
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            return $this->loginBlocked($request, $loginInput, 'Terlalu banyak percobaan login. Coba lagi dalam 1 menit.', RateLimiter::availableIn($throttleKey));
        }

        // Cari berdasarkan Kode Akun (huruf besar) atau Email
        $user = User::where('nip', strtoupper($loginInput))
            ->orWhere('email', strtolower($loginInput))
            ->first();

        $ip = $request->ip();
        $ua = substr($request->userAgent() ?? '', 0, 255);

        if (!$user || !password_verify($password, $user->password)) {
            RateLimiter::hit($throttleKey, 60);
            // Lockout progresif: 10 kegagalan / 15 menit per IP => blokir IP 15 menit
            $ipFails = RateLimiter::hit($ipKey, 900);
            if ($ipFails >= 10) {
                Cache::put($lockKey, time() + 900, 900);
            }
            $this->securityLog($request, $loginInput, 'gagal');

            // Catat kegagalan login ke login_logs
            DB::table('login_logs')->insert([
                'user_id'      => $user?->id,
                'identifier'   => $loginInput,
                'method'       => 'nip',
                'success'      => false,
                'ip_address'   => $ip,
                'user_agent'   => $ua,
                'logged_in_at' => now(),
            ]);

            return back()->withInput($request->only('login', 'remember'))
                ->withErrors(['login' => 'Kode Akun atau kata sandi tidak cocok.']);
        }

        if ($user->status !== 'active') {
            return back()->withInput($request->only('login'))
                ->withErrors(['login' => 'Akun Anda sedang dinonaktifkan atau ditangguhkan. Hubungi Koordinator Kampus.']);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($ipKey);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        // Update login_logs & last_login_at
        $now = now();
        $user->update(['last_login_at' => $now]);

        DB::table('login_logs')->insert([
            'user_id'      => $user->id,
            'identifier'   => $user->nip ?? $user->email,
            'method'       => 'nip',
            'success'      => true,
            'ip_address'   => $ip,
            'user_agent'   => $ua,
            'logged_in_at' => $now,
        ]);

        return redirect()->route('greeting.show');
    }

    /**
     * Respons 429 untuk login yang diblokir (HTML: redirect back, JSON: 429 + Retry-After).
     */
    private function loginBlocked(Request $request, string $loginInput, string $message, int $retryAfter)
    {
        $this->securityLog($request, $loginInput, 'diblokir');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 429, ['Retry-After' => $retryAfter]);
        }

        // Status 429 tidak bisa dipakai pada redirect; render ulang halaman login dengan pesan error.
        $request->flash();

        return response()->view('auth.login', ['errors' => (new \Illuminate\Support\ViewErrorBag)->put('default', new \Illuminate\Support\MessageBag(['login' => $message]))], 429)
            ->header('Retry-After', $retryAfter);
    }

    /**
     * Catat ke channel 'security'. Password tidak pernah dicatat.
     */
    private function securityLog(Request $request, string $identifier, string $status): void
    {
        Log::channel('security')->warning('login', [
            'timestamp'  => now()->toIso8601String(),
            'ip'         => $request->ip(),
            'user_agent' => substr($request->userAgent() ?? '', 0, 255),
            'identifier' => substr($identifier, 0, 255),
            'status'     => $status,
        ]);
    }

    /**
     * Dashboard sementara sesuai peran dan unit.
     */
    public function dashboard()
    {
        $user = Auth::user();
        $user->load('units');
        $primaryUnit = $user->units->first();
        $userUnitIds = $user->units->pluck('id')->toArray();
        $now = now();

        // Feed pengumuman terbaru sesuai cakupan unit & hak akses pengguna
        $announcementQuery = DB::table('announcements')
            ->join('users', 'users.id', '=', 'announcements.sender_id')
            ->leftJoin('units', 'units.id', '=', 'announcements.unit_id')
            ->select(
                'announcements.id',
                'announcements.body',
                'announcements.scope',
                'announcements.category',
                'announcements.is_urgent',
                'announcements.publish_at',
                'users.name as sender_name',
                'units.code as unit_code'
            )
            ->where('announcements.status', 'published')
            ->where('announcements.publish_at', '<=', $now)
            ->where(function ($q) use ($now) {
                $q->whereNull('announcements.display_until')
                  ->orWhere('announcements.display_until', '>=', $now);
            })
            ->whereNull('announcements.deleted_at');

        if (! $user->hasRole('koordinator')) {
            $announcementQuery->where(function ($q) use ($userUnitIds) {
                $q->where('announcements.scope', 'campus')
                  ->orWhereIn('announcements.unit_id', $userUnitIds);
            });
        }

        $latestAnnouncements = $announcementQuery
            ->orderByDesc('announcements.is_urgent')
            ->orderByDesc('announcements.publish_at')
            ->limit(4)
            ->get();

        $readAnnouncementIds = DB::table('announcement_recipients')
            ->where('user_id', $user->id)
            ->whereNotNull('read_at')
            ->pluck('announcement_id')
            ->toArray();

        // Feed agenda terdekat
        $agendaQuery = DB::table('agendas')
            ->leftJoin('units', 'units.id', '=', 'agendas.unit_id')
            ->leftJoin('facilities', 'facilities.id', '=', 'agendas.facility_id')
            ->select(
                'agendas.id',
                'agendas.title',
                'agendas.category',
                'agendas.start_at',
                'agendas.end_at',
                'agendas.location_text',
                'units.code as unit_code',
                'facilities.name as facility_name'
            )
            ->whereNull('agendas.deleted_at')
            ->where('agendas.end_at', '>=', $now);

        if (! $user->hasRole('koordinator')) {
            $agendaQuery->where(function ($q) use ($userUnitIds, $user) {
                $q->where('agendas.category', 'campus')
                  ->orWhereIn('agendas.unit_id', $userUnitIds)
                  ->orWhere('agendas.created_by', $user->id);
            });
        }

        $upcomingAgendas = $agendaQuery->orderBy('agendas.start_at')->limit(4)->get();

        // Ringkasan angka untuk kartu statistik beranda
        $stats = [
            'unread_announcements' => DB::table('announcement_recipients')
                ->where('user_id', $user->id)
                ->whereNull('read_at')
                ->count(),
            'unread_messages' => DB::table('private_messages')
                ->where('recipient_id', $user->id)
                ->whereNull('read_at')
                ->whereNull('deleted_by_recipient_at')
                ->count(),
            'pending_leaves' => (function () use ($user, $userUnitIds) {
                $q = DB::table('leave_requests')->whereNull('deleted_at');
                if ($user->hasRole('koordinator')) {
                    // Izin yang menunggu persetujuan koordinator
                    $q->where('status', 'pending_coordinator');
                } elseif ($user->hasRole('kepala_sekolah')) {
                    // Izin guru/staf di unitnya yang menunggu persetujuan kepsek
                    $q->where('status', 'pending_unit')
                      ->whereIn('unit_id', $userUnitIds)
                      ->where('user_id', '!=', $user->id);
                } else {
                    $q->where('user_id', $user->id)
                      ->whereIn('status', ['pending_unit', 'pending_coordinator']);
                }
                return $q->count();
            })(),
            'active_bookings' => DB::table('facility_bookings')
                ->where('requester_id', $user->id)
                ->whereIn('status', ['pending_screening', 'pending_unit', 'pending_coordinator', 'approved'])
                ->whereNull('deleted_at')
                ->count(),
        ];

        // Ketidakhadiran hari ini se-kampus (hanya koordinator & kepala sekolah)
        $campusAbsent = collect();
        $campusWide = $user->hasAnyRole(['koordinator', 'kepala_sekolah']);
        {
            $today = now()->toDateString();
            $campusAbsentQuery = DB::table('leave_requests')
                ->join('users', 'users.id', '=', 'leave_requests.user_id')
                ->join('units', 'units.id', '=', 'leave_requests.unit_id')
                ->join('leave_types', 'leave_types.id', '=', 'leave_requests.leave_type_id')
                ->where('leave_requests.status', 'approved')
                ->where('leave_requests.start_date', '<=', $today)
                ->where('leave_requests.end_date', '>=', $today)
                ->whereNull('leave_requests.deleted_at')
                ->orderBy('units.sort_order')
                ->select('users.name', 'units.code as unit_code', 'leave_types.name as leave_name');
            if (! $campusWide) {
                $campusAbsentQuery->whereIn('leave_requests.unit_id', $user->units()->pluck('units.id')->all());
            }
            $campusAbsent = $campusAbsentQuery->get();
        }

        // Ulang tahun hari ini: terlihat oleh seluruh pegawai aktif
        $birthdayQuery = \App\Models\User::query()
            ->where('status', 'active')
            ->where('user_type', 'staff')
            ->whereNotNull('birth_date')
            ->where(function ($q) use ($now) {
                $q->where(fn ($w) => $w->whereMonth('birth_date', $now->month)->whereDay('birth_date', $now->day));
                // 29 Februari dirayakan 28 Februari pada tahun non-kabisat
                if ($now->month === 2 && $now->day === 28 && ! $now->isLeapYear()) {
                    $q->orWhere(fn ($w) => $w->whereMonth('birth_date', 2)->whereDay('birth_date', 29));
                }
            });
        $birthdayToday = $birthdayQuery->with('units')->orderBy('name')->get(['id', 'name', 'birth_date', 'job_title', 'photo_path', 'updated_at']);

        return view('dashboard.index', compact(
            'user',
            'birthdayToday',
            'campusAbsent',
            'campusWide',
            'primaryUnit',
            'latestAnnouncements',
            'readAnnouncementIds',
            'upcomingAgendas',
            'stats'
        ));
    }

    /**
     * Logout pengguna.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
