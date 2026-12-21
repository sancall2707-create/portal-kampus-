<?php

namespace App\Http\Controllers;

use App\Services\AiAssistantService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AiAssistantController extends Controller
{
    private const DAILY_LIMIT = 30;

    private function authorizeUser(): \App\Models\User
    {
        $user = Auth::user();
        if (! $user || ! $user->hasAnyRole(['koordinator', 'kepala_sekolah'])) {
            abort(403, 'Asisten AI hanya untuk koordinator dan kepala sekolah.');
        }

        return $user;
    }

    public function index(AiAssistantService $ai)
    {
        $user = $this->authorizeUser();
        $used = DB::table('ai_logs')->where('user_id', $user->id)->whereDate('created_at', now()->toDateString())->count();

        return view('ai.index', [
            'configured' => $ai->isConfigured(),
            'remaining' => max(0, self::DAILY_LIMIT - $used),
            'limit' => self::DAILY_LIMIT,
        ]);
    }

    public function chat(Request $request, AiAssistantService $ai)
    {
        $user = $this->authorizeUser();
        if (session('impersonator_id')) {
            return response()->json(['error' => 'Tidak tersedia saat mode simulasi akun.'], 403);
        }
        $data = $request->validate([
            'question' => 'required|string|max:1000',
            'history' => 'nullable|array|max:6',
            'history.*.role' => 'required_with:history|in:user,assistant',
            'history.*.content' => 'required_with:history|string|max:3000',
        ]);
        if (! $ai->isConfigured()) {
            return response()->json(['error' => 'Asisten AI belum dikonfigurasi di server.'], 503);
        }
        $used = DB::table('ai_logs')->where('user_id', $user->id)->whereDate('created_at', now()->toDateString())->count();
        if ($used >= self::DAILY_LIMIT) {
            return response()->json(['error' => 'Batas harian '.self::DAILY_LIMIT.' pertanyaan tercapai.'], 429);
        }

        $history = collect($data['history'] ?? [])->map(fn ($m) => ['role' => $m['role'], 'content' => $m['content']])->all();
        $failed = false;
        try {
            $answer = $ai->ask($data['question'], $history);
        } catch (\Throwable $e) {
            report($e);
            $failed = true;
            $answer = null;
        }

        DB::table('ai_logs')->insert([
            'user_id' => $user->id,
            'question' => $data['question'],
            'answer' => $answer,
            'tools_used' => implode(',', $ai->toolsUsed()) ?: null,
            'failed' => $failed,
            'created_at' => now(), 'updated_at' => now(),
        ]);

        if ($failed) {
            return response()->json(['error' => 'Asisten sedang bermasalah. Coba lagi nanti.'], 502);
        }

        return response()->json(['answer' => $answer, 'remaining' => max(0, self::DAILY_LIMIT - $used - 1)]);
    }
}
