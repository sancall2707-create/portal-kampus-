<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class CheckMandatoryGreeting
{
    /**
     * Intersepsi staf agar melihat layar sapaan wajib Koordinator sebelum masuk dashboard.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        // Hanya berlaku untuk staf internal yang sudah login
        // Layar pembuka tampil sekali tiap sesi aplikasi dibuka (start_url PWA
        // juga menuju layar ini, jadi tiap PWA dibuka layar ini tampil lagi).
        if ($user && $user->user_type === 'staff' && ! $request->session()->get('splash_seen')) {
            return redirect()->route('greeting.show');
        }

        return $next($request);
    }
}
