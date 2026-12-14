<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\WebPushService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PanicRepeat extends Command
{
    protected $signature = 'panic:repeat';
    protected $description = 'Kirim ulang push darurat ke penerima yang belum konfirmasi (maks 12 jam)';

    public function handle(WebPushService $push): int
    {
        $alerts = DB::table('panic_alerts')
            ->where('status', 'active')
            ->where('triggered_at', '>=', now()->subHours(12))
            ->get();

        foreach ($alerts as $a) {
            $ids = DB::table('panic_alert_recipients')
                ->where('alert_id', $a->id)->whereNull('acknowledged_at')->pluck('user_id');
            if ($ids->isEmpty()) continue;
            $name = DB::table('users')->where('id', $a->triggered_by)->value('name');
            $payload = [
                'title' => 'DARURAT! BELUM DIKONFIRMASI',
                'body' => "{$name} menekan panic button ({$a->location_text}). Buka app & konfirmasi sekarang!",
                'url' => route('operational.index', ['tab' => 'panic']),
                'urgent' => true,
                'alert_id' => $a->id,
            ];
            User::whereIn('id', $ids)->get()->each(fn ($u) => $push->sendToUser($u, $payload));
            $this->info("alert {$a->id}: ulang ke {$ids->count()} penerima");
        }
        return 0;
    }
}
