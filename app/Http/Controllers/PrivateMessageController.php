<?php

namespace App\Http\Controllers;

use App\Models\PrivateMessage;
use App\Models\Unit;
use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrivateMessageController extends Controller
{
    /**
     * Tampilkan kotak masuk dan pesan terkirim.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $tab = $request->get('tab', 'inbox'); // inbox or sent

        // Kotak Masuk: Pesan khusus untuk user saat ini
        $inboxMessages = PrivateMessage::with('sender')
            ->where('recipient_id', $user->id)
            ->whereNull('deleted_by_recipient_at')
            ->orderByDesc('created_at')
            ->get();

        $unreadCount = PrivateMessage::where('recipient_id', $user->id)
            ->whereNull('read_at')
            ->whereNull('deleted_by_recipient_at')
            ->count();

        // Pesan Terkirim: Dikelompokkan per batch_code agar rapi jika kirim ke banyak orang
        $sentRaw = PrivateMessage::with('recipient')
            ->where('sender_id', $user->id)
            ->whereNull('deleted_by_sender_at')
            ->orderByDesc('created_at')
            ->get();

        $sentBatches = [];
        $grouped = $sentRaw->groupBy(fn ($item) => $item->batch_code ?? ('single_' . $item->id));

        foreach ($grouped as $batchKey => $items) {
            $first = $items->first();
            $total = $items->count();
            $readCount = $items->whereNotNull('read_at')->count();

            $sentBatches[] = (object) [
                'id'              => $first->id,
                'batch_code'      => $first->batch_code,
                'subject'         => $first->subject,
                'body'            => $first->body,
                'category'        => $first->category,
                'created_at'      => $first->created_at,
                'total_recipients'=> $total,
                'read_count'      => $readCount,
                'done_count'      => $items->where('task_status', 'done')->count(),
                'recipients'      => $items->pluck('recipient')->filter(),
                'sample_item'     => $first,
            ];
        }

        // Pemantauan koordinator: seluruh pesan satu arah dari semua pengirim (baca saja)
        $isCoordinator = $user->hasRole('koordinator');
        $allBatches = [];
        if ($isCoordinator && $tab === 'all') {
            $allRaw = PrivateMessage::with(['sender', 'recipient'])->orderByDesc('created_at')->get();
            foreach ($allRaw->groupBy(fn ($item) => $item->batch_code ?? ('single_' . $item->id)) as $items) {
                $first = $items->first();
                $allBatches[] = (object) [
                    'id'              => $first->id,
                    'subject'         => $first->subject,
                    'category'        => $first->category,
                    'created_at'      => $first->created_at,
                    'sender'          => $first->sender,
                    'total_recipients'=> $items->count(),
                    'read_count'      => $items->whereNotNull('read_at')->count(),
                    'recipients'      => $items->pluck('recipient')->filter(),
                ];
            }
        }

        return view('messages.index', compact('inboxMessages', 'sentBatches', 'tab', 'unreadCount', 'user', 'isCoordinator', 'allBatches'));
    }

    /**
     * Form penulisan pesan satu arah pribadi (Dukungan s.d 50 penerima).
     */
    public function create()
    {
        $user = Auth::user();

        // Daftar seluruh pegawai aktif (kecuali diri sendiri)
        $recipients = User::where('id', '!=', $user->id)
            ->where('status', 'active')
            ->with('units')
            ->orderBy('name')
            ->get();

        $units = Unit::where('is_active', true)->orderBy('sort_order')->get();

        return view('messages.create', compact('recipients', 'units', 'user'));
    }

    /**
     * Kirim pesan pribadi satu arah (Maksimal 50 penerima sekaligus).
     */
    public function store(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'recipient_ids'   => ['required', 'array', 'min:1', 'max:50'],
            'recipient_ids.*' => ['required', 'exists:users,id', 'different:' . $user->id],
            'category'        => ['required', 'in:arahan,instruksi,teguran,apresiasi,rahasia,umum'],
            'subject'         => ['required', 'string', 'max:200'],
            'body'            => ['required', 'string', 'max:5000'],
        ], [
            'recipient_ids.required' => 'Pilih minimal 1 orang pegawai penerima pesan.',
            'recipient_ids.min'      => 'Pilih minimal 1 orang pegawai penerima pesan.',
            'recipient_ids.max'      => 'Maksimal pengiriman pesan adalah 50 penerima sekaligus.',
            'subject.required'       => 'Perihal atau judul pesan wajib diisi.',
            'body.required'          => 'Isi pesan tidak boleh kosong.',
        ]);

        $recipientIds = array_values(array_unique($validated['recipient_ids']));
        if (count($recipientIds) > 50) {
            return back()->withInput()->withErrors([
                'recipient_ids' => 'Batas kuota terlampaui: Maksimal 50 penerima sekaligus dalam satu kali kirim.'
            ]);
        }

        $batchCode = 'BMSG' . date('ymd') . strtoupper(Str::random(6));
        $now = now();
        $createdMessages = [];

        DB::transaction(function () use ($user, $recipientIds, $batchCode, $validated, $now, &$createdMessages) {
            foreach ($recipientIds as $recId) {
                $msg = PrivateMessage::create([
                    'sender_id'       => $user->id,
                    'recipient_id'    => $recId,
                    'batch_code'      => $batchCode,
                    'category'        => $validated['category'],
                    'subject'         => $validated['subject'],
                    'body'            => $validated['body'],
                    'is_confidential' => true,
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);
                $createdMessages[] = $msg;
            }
        });

        // Trigger Web Push Notification ke Setiap Smartphone Penerima
        try {
            $pushService = app(WebPushService::class);
            if ($pushService->isConfigured()) {
                $categoryLabel = ucfirst($validated['category']);
                $targetUsers = User::whereIn('id', $recipientIds)->get();

                foreach ($targetUsers as $recUser) {
                    $recMsg = collect($createdMessages)->firstWhere('recipient_id', $recUser->id);
                    $pushService->sendToUser($recUser, [
                        'title' => "Pesan Rahasia ({$categoryLabel})",
                        'body'  => "Dari {$user->name}: {$validated['subject']}",
                        'url'   => route('messages.show', $recMsg ? $recMsg->id : ''),
                    ]);
                }
            }
        } catch (\Throwable $e) {}

        $count = count($recipientIds);
        return redirect()->route('messages.index', ['tab' => 'sent'])
            ->with('success', "Pesan satu arah berhasil dikirimkan secara rahasia ke {$count} pegawai.");
    }

    /**
     * Buka dan baca pesan pribadi.
     */
    public function show($id)
    {
        $user = Auth::user();
        $message = PrivateMessage::with(['sender', 'recipient'])->findOrFail($id);

        // Keamanan Ketat: Pengirim, penerima, atau koordinator (pemantau)
        if ($message->sender_id !== $user->id && $message->recipient_id !== $user->id && !$user->hasRole('koordinator')) {
            abort(403, 'Akses Ditolak: Pesan ini bersifat pribadi dan rahasia antara pengirim dan penerima.');
        }

        // Jika pembuka adalah penerima -> catat waktu baca
        if ($message->recipient_id === $user->id && $message->read_at === null) {
            $message->update(['read_at' => now()]);
        }

        // Jika pembuka adalah pengirim dan pesan ini bagian dari batch kirim massal:
        $batchRecipients = null;
        if ($message->sender_id === $user->id && $message->batch_code) {
            $batchRecipients = PrivateMessage::with('recipient')
                ->where('sender_id', $user->id)
                ->where('batch_code', $message->batch_code)
                ->orderBy('recipient_id')
                ->get();
        }

        return view('messages.show', compact('message', 'batchRecipients', 'user'));
    }

    /**
     * Penerima instruksi memperbarui status tugas: diterima -> dikerjakan -> selesai.
     * Bukan balasan chat; hanya penanda status satu langkah ke depan.
     */
    public function updateTaskStatus(Request $request, $id)
    {
        $user = Auth::user();
        $message = PrivateMessage::with('sender')->findOrFail($id);

        abort_unless($message->recipient_id === $user->id && $message->isTask(), 403);

        $next = PrivateMessage::TASK_FLOW[$message->task_status] ?? null;
        $requested = $request->validate(['status' => ['required', 'in:accepted,in_progress,done']])['status'];

        if ($next === null || $requested !== $next) {
            return back()->withErrors(['status' => 'Urutan status tidak valid.']);
        }

        $column = ['accepted' => 'accepted_at', 'in_progress' => 'started_at', 'done' => 'completed_at'][$next];
        $message->update(['task_status' => $next, $column => now()]);

        try {
            $push = app(WebPushService::class);
            if ($push->isConfigured()) {
                $push->sendToUser($message->sender, [
                    'title' => PrivateMessage::TASK_LABELS[$next],
                    'body'  => "{$user->name}: {$message->subject}",
                    'url'   => route('messages.show', $message->id),
                ]);
            }
        } catch (\Throwable $e) {}

        return back()->with('success', 'Status tugas diperbarui: ' . PrivateMessage::TASK_LABELS[$next] . '.');
    }

    /**
     * Pengirim mengubah isi pesan (berlaku untuk seluruh penerima dalam satu kiriman).
     */
    public function update(Request $request, $id)
    {
        $user = Auth::user();
        $message = PrivateMessage::findOrFail($id);

        abort_unless($message->sender_id === $user->id, 403, 'Hanya pengirim yang dapat mengubah pesan.');

        $data = $request->validate([
            'subject' => ['required', 'string', 'max:200'],
            'body'    => ['required', 'string', 'max:5000'],
        ]);

        $query = PrivateMessage::where('sender_id', $user->id);
        $message->batch_code
            ? $query->where('batch_code', $message->batch_code)
            : $query->where('id', $message->id);
        $query->update($data + ['edited_at' => now()]);

        return redirect()->route('messages.show', $message->id)->with('success', 'Pesan berhasil diperbarui.');
    }

    /**
     * Hapus pesan dari kotak riwayat.
     */
    public function destroy($id)
    {
        $user = Auth::user();
        $message = PrivateMessage::findOrFail($id);

        if ($message->recipient_id === $user->id) {
            $message->update(['deleted_by_recipient_at' => now()]);
        } elseif ($message->sender_id === $user->id) {
            // Jika sender menghapus batch
            if ($message->batch_code) {
                PrivateMessage::where('sender_id', $user->id)
                    ->where('batch_code', $message->batch_code)
                    ->update(['deleted_by_sender_at' => now()]);
            } else {
                $message->update(['deleted_by_sender_at' => now()]);
            }
        } else {
            abort(403);
        }

        return back()->with('success', 'Pesan berhasil dihapus dari daftar Anda.');
    }
}
