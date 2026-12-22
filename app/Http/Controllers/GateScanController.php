<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Scan e-tiket reservasi fasilitas oleh satpam & pelaksana.
 */
class GateScanController extends Controller
{
    /** Tiket mulai berlaku sekian jam sebelum acara dimulai. */
    private const EARLY_HOURS = 2;

    private function authorizeScanner(): User
    {
        $user = Auth::user();
        if (! $user->hasRole('satpam_pelaksana')) {
            abort(403, 'Hanya satpam dan pelaksana yang dapat memindai e-tiket.');
        }
        return $user;
    }

    public function index()
    {
        $user = $this->authorizeScanner();

        $recent = DB::table('activity_log')
            ->where('log_name', 'gate_scan')
            ->where('causer_id', $user->id)
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(function ($row) {
                $p = json_decode($row->properties, true) ?: [];
                return (object) [
                    'at'      => Carbon::parse($row->created_at),
                    'code'    => $p['booking_code'] ?? '-',
                    'result'  => $p['result'] ?? '-',
                    'facility' => $p['facility'] ?? '-',
                ];
            });

        return view('gate.scan', compact('recent'));
    }

    public function check(Request $request)
    {
        $user = $this->authorizeScanner();
        $request->validate(['code' => 'required|string|max:200']);

        // QR berisi token; input manual boleh kode booking
        $code = trim($request->input('code'));
        if (preg_match('~/gate/e-tiket/([A-Za-z0-9]+)~', $code, $m)) {
            $code = $m[1];
        }

        $booking = DB::table('facility_bookings')
            ->join('facilities', 'facilities.id', '=', 'facility_bookings.facility_id')
            ->join('users', 'users.id', '=', 'facility_bookings.requester_id')
            ->whereNull('facility_bookings.deleted_at')
            ->where(function ($q) use ($code) {
                $q->where('facility_bookings.eticket_token', $code)
                  ->orWhere('facility_bookings.booking_code', strtoupper($code));
            })
            ->select(
                'facility_bookings.*',
                'facilities.name as facility_name',
                'users.name as requester_name',
                'users.organization_name'
            )
            ->first();

        if (! $booking) {
            $this->log($user, null, null, 'tidak_ditemukan');
            return response()->json([
                'ok' => false, 'state' => 'invalid',
                'title' => 'Tiket tidak dikenal',
                'message' => 'Kode tidak ada di sistem. Jangan izinkan masuk sebelum dicek.',
            ]);
        }

        $now   = now();
        $start = Carbon::parse($booking->start_at);
        $end   = Carbon::parse($booking->end_at);

        $info = [
            'booking_code' => $booking->booking_code,
            'facility'     => $booking->facility_name,
            'requester'    => $booking->requester_name . ($booking->organization_name ? ' (' . $booking->organization_name . ')' : ''),
            'date'         => $start->translatedFormat('l, j F Y'),
            'time'         => $start->format('H:i') . ' - ' . $end->format('H:i') . ' WIB',
            'participants' => $booking->participants,
            'purpose'      => $booking->purpose,
        ];

        if ($booking->status !== 'approved') {
            $label = [
                'cancelled' => 'dibatalkan', 'rejected' => 'ditolak', 'completed' => 'sudah selesai',
            ][$booking->status] ?? 'belum disahkan';
            $this->log($user, $booking, $info, 'ditolak_status');
            return response()->json(['ok' => false, 'state' => 'invalid', 'title' => 'Tiket tidak berlaku',
                'message' => "Peminjaman {$label}. Jangan izinkan masuk."] + ['info' => $info]);
        }

        $opensAt = $start->copy()->subHours(self::EARLY_HOURS);

        if ($now->lt($opensAt)) {
            $this->log($user, $booking, $info, 'belum_waktunya');
            return response()->json(['ok' => false, 'state' => 'early', 'title' => 'Belum waktunya',
                'message' => 'Tiket baru berlaku mulai ' . $opensAt->translatedFormat('j F Y H:i') . ' WIB (2 jam sebelum acara).'] + ['info' => $info]);
        }

        if ($now->gt($end)) {
            $this->log($user, $booking, $info, 'kedaluwarsa');
            return response()->json(['ok' => false, 'state' => 'expired', 'title' => 'Tiket kedaluwarsa',
                'message' => 'Acara sudah selesai pada ' . $end->translatedFormat('j F Y H:i') . ' WIB.'] + ['info' => $info]);
        }

        // Sudah dipindai hari ini?
        $prev = DB::table('activity_log')
            ->where('log_name', 'gate_scan')
            ->where('subject_id', $booking->id)
            ->where('event', 'valid')
            ->whereDate('created_at', $now->toDateString())
            ->orderBy('id')
            ->first();

        $this->log($user, $booking, $info, 'valid');

        $extra = $prev ? ['repeat' => 'Sudah dipindai hari ini pukul ' . Carbon::parse($prev->created_at)->format('H:i') . '.'] : [];
        return response()->json([
            'ok' => true, 'state' => $prev ? 'repeat' : 'valid',
            'title' => 'Tiket sah',
            'message' => $now->lt($start) ? 'Sah, masuk lebih awal (acara mulai ' . $start->format('H:i') . ' WIB). Silakan izinkan masuk.' : 'Dalam jadwal. Silakan izinkan masuk.',
            'info' => $info,
        ] + $extra);
    }

    private function log(User $user, $booking, ?array $info, string $result): void
    {
        DB::table('activity_log')->insert([
            'log_name'     => 'gate_scan',
            'description'  => 'Scan e-tiket ' . ($booking->booking_code ?? '-') . ': ' . $result,
            'subject_type' => 'facility_bookings',
            'subject_id'   => $booking->id ?? null,
            'event'        => $result === 'valid' ? 'valid' : 'rejected',
            'causer_type'  => User::class,
            'causer_id'    => $user->id,
            'properties'   => json_encode([
                'booking_code' => $booking->booking_code ?? null,
                'facility'     => $info['facility'] ?? null,
                'result'       => $result,
            ]),
            'created_at'   => now(),
            'updated_at'   => now(),
        ]);
    }
}
