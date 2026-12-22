<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

/**
 * Asisten AI pimpinan (koordinator + kepala sekolah). Baca-saja.
 * LLM tidak pernah menyentuh DB: hanya lewat tool di bawah (data se-kampus,
 * tanpa alasan izin/sakit, tanpa pesan privat, tanpa upload).
 */
class AiAssistantService
{
    private array $used = [];

    public function isConfigured(): bool
    {
        return (bool) (config('services.ai.api_key') && config('services.ai.model'));
    }

    public function toolsUsed(): array
    {
        return array_values(array_unique($this->used));
    }

    private function toolDefs(): array
    {
        $date = ['type' => 'string', 'description' => 'Format YYYY-MM-DD'];
        $unit = ['type' => 'string', 'description' => 'Kode unit: PGTK, SD, SMP, SMA. Kosong = semua'];
        $fn = fn ($name, $desc, $props = []) => ['type' => 'function', 'function' => [
            'name' => $name, 'description' => $desc,
            'parameters' => ['type' => 'object', 'properties' => (object) $props],
        ]];

        return [
            $fn('get_absent', 'Daftar pegawai tidak hadir (izin/sakit/cuti disetujui) pada tanggal tertentu.', ['date' => $date, 'unit' => $unit]),
            $fn('get_leaves', 'Daftar pengajuan izin/sakit/cuti dalam rentang tanggal, dapat difilter status.', [
                'from' => $date, 'to' => $date, 'unit' => $unit,
                'status' => ['type' => 'string', 'enum' => ['pending_unit', 'pending_coordinator', 'approved', 'rejected', 'cancelled'], 'description' => 'Kosong = semua'],
            ]),
            $fn('get_agendas', 'Daftar agenda kampus/unit dalam rentang tanggal (bukan agenda pribadi).', ['from' => $date, 'to' => $date, 'unit' => $unit]),
            $fn('get_announcements', 'Pengumuman terbaru yang sudah terbit.', ['limit' => ['type' => 'integer', 'description' => 'Maks 20']]),
            $fn('get_staff_counts', 'Jumlah pegawai aktif per unit.'),
        ];
    }

    private function unitId(?string $code): ?int
    {
        return $code ? DB::table('units')->where('code', strtoupper($code))->value('id') : null;
    }

    private function runTool(string $name, array $a): mixed
    {
        $this->used[] = $name;
        $today = now()->toDateString();
        $unitId = $this->unitId($a['unit'] ?? null);

        switch ($name) {
            case 'get_absent':
                $d = $a['date'] ?? $today;
                $q = DB::table('leave_requests as l')
                    ->join('users as u', 'u.id', '=', 'l.user_id')
                    ->join('units as n', 'n.id', '=', 'l.unit_id')
                    ->join('leave_types as t', 't.id', '=', 'l.leave_type_id')
                    ->where('l.status', 'approved')->whereNull('l.deleted_at')
                    ->where('l.start_date', '<=', $d)->where('l.end_date', '>=', $d);
                if ($unitId) $q->where('l.unit_id', $unitId);
                return ['tanggal' => $d, 'data' => $q->select('u.name as nama', 'n.code as unit', 't.name as jenis', 'l.start_date as mulai', 'l.end_date as selesai')->limit(100)->get()];

            case 'get_leaves':
                $from = $a['from'] ?? now()->startOfMonth()->toDateString();
                $to = $a['to'] ?? now()->endOfMonth()->toDateString();
                $q = DB::table('leave_requests as l')
                    ->join('users as u', 'u.id', '=', 'l.user_id')
                    ->join('units as n', 'n.id', '=', 'l.unit_id')
                    ->join('leave_types as t', 't.id', '=', 'l.leave_type_id')
                    ->whereNull('l.deleted_at')
                    ->where('l.start_date', '<=', $to)->where('l.end_date', '>=', $from);
                if ($unitId) $q->where('l.unit_id', $unitId);
                if (! empty($a['status'])) $q->where('l.status', $a['status']);
                return ['rentang' => "$from s/d $to", 'data' => $q->orderBy('l.start_date')->select('u.name as nama', 'n.code as unit', 't.name as jenis', 'l.start_date as mulai', 'l.end_date as selesai', 'l.total_days as hari', 'l.status')->limit(100)->get()];

            case 'get_agendas':
                $from = $a['from'] ?? $today;
                $to = $a['to'] ?? now()->addDays(7)->toDateString();
                $q = DB::table('agendas as g')
                    ->leftJoin('units as n', 'n.id', '=', 'g.unit_id')
                    ->whereNull('g.deleted_at')->where('g.category', '!=', 'personal')
                    ->where('g.start_at', '<=', $to.' 23:59:59')->where('g.end_at', '>=', $from.' 00:00:00');
                if ($unitId) $q->where('g.unit_id', $unitId);
                return ['rentang' => "$from s/d $to", 'data' => $q->orderBy('g.start_at')->select('g.title as judul', 'g.category as kategori', 'n.code as unit', 'g.location_text as lokasi', 'g.start_at as mulai', 'g.end_at as selesai')->limit(60)->get()];

            case 'get_announcements':
                $limit = max(1, min(20, (int) ($a['limit'] ?? 10)));
                return DB::table('announcements as p')
                    ->leftJoin('units as n', 'n.id', '=', 'p.unit_id')
                    ->where('p.status', 'published')->whereNull('p.deleted_at')
                    ->orderByDesc('p.publish_at')->limit($limit)
                    ->select('p.body as isi', 'p.scope as skala', 'n.code as unit', 'p.is_urgent as mendesak', 'p.publish_at as terbit')->get();

            case 'get_staff_counts':
                return DB::table('user_units as uu')
                    ->join('units as n', 'n.id', '=', 'uu.unit_id')
                    ->join('users as u', 'u.id', '=', 'uu.user_id')
                    ->where('u.status', 'active')->whereNull('u.deleted_at')
                    ->groupBy('n.code')->select('n.code as unit', DB::raw('COUNT(DISTINCT u.id) as jumlah'))->get();
        }

        return ['error' => 'tool tidak dikenal'];
    }

    /**
     * @param array $history [['role'=>'user|assistant','content'=>...], ...] (sudah dibatasi)
     */
    public function ask(string $question, array $history = []): string
    {
        $this->used = [];
        $system = 'Kamu asisten AI untuk pimpinan SIAP PL Deltamas (koordinator dan kepala sekolah). '
            .'Jawab dalam Bahasa Indonesia, ringkas, rapi, tanpa markdown tabel. '
            .'Hari ini '.now()->locale('id')->isoFormat('dddd, D MMMM YYYY').' (zona Asia/Jakarta). '
            .'Semua angka dan nama WAJIB berasal dari hasil tool; jangan menebak. Jika data tidak tersedia lewat tool, katakan terus terang. '
            .'Kamu hanya membaca data; tidak bisa menyetujui, mengubah, atau mengirim apa pun. '
            .'Alasan izin/sakit, pesan privat, dan dokumen tidak tersedia bagimu. '
            .'Untuk menulis draf (surat, pengumuman) boleh tanpa tool.';

        $messages = array_merge([['role' => 'system', 'content' => $system]], $history, [['role' => 'user', 'content' => $question]]);

        for ($i = 0; $i < 5; $i++) {
            $res = Http::withToken(config('services.ai.api_key'))->timeout(60)
                ->post(rtrim(config('services.ai.base_url'), '/').'/chat/completions', [
                    'model' => config('services.ai.model'),
                    'messages' => $messages,
                    'tools' => $this->toolDefs(),
                    'temperature' => 0.2,
                ]);
            if (! $res->successful()) {
                throw new \RuntimeException('AI HTTP '.$res->status());
            }
            $msg = $res->json('choices.0.message');
            if (empty($msg['tool_calls'])) {
                return trim($msg['content'] ?? '') ?: 'Tidak ada jawaban.';
            }
            $messages[] = $msg;
            foreach ($msg['tool_calls'] as $call) {
                $args = json_decode($call['function']['arguments'] ?? '{}', true) ?: [];
                try {
                    $out = $this->runTool($call['function']['name'], $args);
                } catch (\Throwable $e) {
                    $out = ['error' => 'gagal mengambil data'];
                }
                $messages[] = ['role' => 'tool', 'tool_call_id' => $call['id'], 'content' => json_encode($out, JSON_UNESCAPED_UNICODE)];
            }
        }

        return 'Pertanyaan terlalu kompleks. Coba dipersempit.';
    }
}
