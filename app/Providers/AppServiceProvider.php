<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Lencana angka pada navigasi bawah: pengumuman & pesan yang belum dibuka.
        View::composer('layouts.app', function ($view) {
            $badges = ['announcements' => 0, 'messages' => 0];

            if (Auth::check()) {
                $id = Auth::id();
                $now = now();
                $badges['announcements'] = DB::table('announcement_recipients')
                    ->join('announcements', 'announcements.id', '=', 'announcement_recipients.announcement_id')
                    ->where('announcement_recipients.user_id', $id)
                    ->whereNull('announcement_recipients.read_at')
                    ->where('announcements.status', 'published')
                    ->where('announcements.publish_at', '<=', $now)
                    ->where(function ($q) use ($now) {
                        $q->whereNull('announcements.display_until')
                          ->orWhere('announcements.display_until', '>=', $now);
                    })
                    ->whereNull('announcements.deleted_at')
                    ->count();
                $badges['messages'] = DB::table('private_messages')
                    ->where('recipient_id', $id)->whereNull('read_at')
                    ->whereNull('deleted_by_recipient_at')->count();
            }

            $view->with('navBadges', $badges);
        });
    }
}
