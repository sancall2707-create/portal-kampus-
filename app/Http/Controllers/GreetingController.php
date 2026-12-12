<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class GreetingController extends Controller
{
    /**
     * Layar pembuka tiap PWA dibuka: sapaan Koordinator + pengumuman unit.
     */
    public function show()
    {
        $user = Auth::user();
        $user->load('units');
        $now = now();

        $greeting = DB::table('greetings')
            ->where('is_active', true)
            ->where('display_start', '<=', $now)
            ->where('display_end', '>=', $now)
            ->whereNull('deleted_at')
            ->orderByDesc('id')
            ->first();

        $highlights = collect();
        $author = null;
        if ($greeting) {
            $highlights = DB::table('greeting_highlights')
                ->where('greeting_id', $greeting->id)
                ->orderBy('sort_order')
                ->get();
            $author = DB::table('users')->where('id', $greeting->created_by)->first();
        }

        // Pengumuman: koordinator melihat semua unit, staf hanya unit sendiri + kampus
        $unitIds = $user->units->pluck('id')->all();
        $query = DB::table('announcements')
            ->leftJoin('units', 'units.id', '=', 'announcements.unit_id')
            ->join('users', 'users.id', '=', 'announcements.sender_id')
            ->select('announcements.*', 'units.code as unit_code', 'units.name as unit_name', 'users.name as sender_name')
            ->where('announcements.status', 'published')
            ->where('announcements.publish_at', '<=', $now)
            ->where('announcements.publish_at', '>=', $now->copy()->subDays(14))
            ->where(function ($q) use ($now) {
                $q->whereNull('announcements.display_until')->orWhere('announcements.display_until', '>=', $now);
            })
            ->whereNull('announcements.deleted_at');

        if (! $user->hasRole('koordinator')) {
            $query->where(function ($q) use ($unitIds) {
                $q->where('announcements.scope', 'campus')->orWhereIn('announcements.unit_id', $unitIds);
            });
        }

        $all = $query->orderByDesc('announcements.is_urgent')->orderByDesc('announcements.publish_at')->get();

        // Pengumuman penting tampil dulu (terpisah dari sapaan), sisanya dikelompokkan
        $urgent = $all->where('is_urgent', true)->take(5);
        $all = $all->where('is_urgent', false)->values()->merge($urgent)->unique('id')->values();
        $rest = $all->where('is_urgent', false);

        // Kelompokkan: kampus dulu, lalu per unit
        $groups = [];
        $campus = $rest->where('scope', 'campus')->take(4);
        if ($campus->isNotEmpty()) {
            $groups['Seluruh Kampus'] = $campus;
        }
        $units = DB::table('units')->where('is_active', true)->orderBy('sort_order')->get();
        foreach ($units as $u) {
            $rows = $rest->where('scope', 'unit')->where('unit_id', $u->id)->take(4);
            if ($rows->isNotEmpty()) {
                $groups['Unit ' . $u->code] = $rows;
            }
        }

        // Tidak ada yang ditampilkan: langsung ke beranda
        if (! $greeting && empty($groups) && $urgent->isEmpty()) {
            request()->session()->put('splash_seen', true);

            return redirect()->route('dashboard');
        }

        return view('greetings.show', [
            'greeting' => $greeting,
            'highlights' => $highlights,
            'author' => $author,
            'groups' => $groups,
            'urgent' => $urgent,
            'announcementIds' => $all->pluck('id')->all(),
            'user' => $user,
        ]);
    }

    /**
     * Catat status baca dan teruskan pengguna ke Beranda.
     */
    public function acknowledge(Request $request)
    {
        $user = Auth::user();
        $greetingId = $request->input('greeting_id');
        $now = now();

        if ($greetingId) {
            DB::table('greeting_reads')->updateOrInsert(
                ['greeting_id' => $greetingId, 'user_id' => $user->id],
                ['read_at' => $now]
            );
            $request->session()->put('greeting_acknowledged_' . $greetingId, true);
        }

        $request->session()->put('splash_seen', true);

        $ids = array_filter(array_map('intval', (array) $request->input('announcement_ids', [])));
        if ($ids) {
            DB::table('announcement_recipients')
                ->where('user_id', $user->id)
                ->whereIn('announcement_id', $ids)
                ->whereNull('read_at')
                ->update(['read_at' => $now, 'updated_at' => $now]);
        }

        return redirect()->route('dashboard');
    }

    /**
     * Form sapaan baru (Koordinator).
     */
    public function create()
    {
        abort_unless(Auth::user()->hasRole('koordinator') && Auth::user()->can('greeting.manage'), 403);

        return view('greetings.create');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->hasRole('koordinator') && $user->can('greeting.manage'), 403);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'message' => ['required', 'string', 'max:1500'],
            'display_days' => ['required', 'integer', 'min:1', 'max:30'],
            'cta_label' => ['nullable', 'string', 'max:50'],
            'highlights' => ['nullable', 'array', 'max:3'],
            'highlights.*.title' => ['nullable', 'string', 'max:150'],
            'highlights.*.detail' => ['nullable', 'string', 'max:255'],
            'highlights.*.is_urgent' => ['nullable', 'boolean'],
        ]);

        $now = now();
        DB::transaction(function () use ($data, $user, $now) {
            // Hanya satu sapaan aktif pada satu waktu
            DB::table('greetings')->where('is_active', true)->update(['is_active' => false, 'updated_at' => $now]);

            $id = DB::table('greetings')->insertGetId([
                'created_by' => $user->id,
                'title' => $data['title'],
                'message' => $data['message'],
                'display_start' => $now,
                'display_end' => $now->copy()->addDays((int) $data['display_days']),
                'cta_label' => ($data['cta_label'] ?? null) ?: 'Masuk Beranda',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $order = 0;
            foreach ($data['highlights'] ?? [] as $h) {
                if (blank($h['title'] ?? null)) {
                    continue;
                }
                DB::table('greeting_highlights')->insert([
                    'greeting_id' => $id,
                    'title' => $h['title'],
                    'detail' => $h['detail'] ?? null,
                    'is_urgent' => ! empty($h['is_urgent']),
                    'sort_order' => $order++,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        });

        return redirect()->route('greeting.show')->with('success', 'Sapaan tayang.');
    }
}
