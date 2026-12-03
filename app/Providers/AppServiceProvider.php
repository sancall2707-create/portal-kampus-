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
                $badges['announcements'] = DB::table('announcement_recipients')
                    ->where('user_id', $id)->whereNull('read_at')->count();
                $badges['messages'] = DB::table('private_messages')
                    ->where('recipient_id', $id)->whereNull('read_at')
                    ->whereNull('deleted_by_recipient_at')->count();
            }

            $view->with('navBadges', $badges);
        });
    }
}
