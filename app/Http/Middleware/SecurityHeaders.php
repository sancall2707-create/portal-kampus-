<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Str::random(24);
        $request->attributes->set('csp_nonce', $nonce);
        View::share('cspNonce', $nonce);

        $response = $next($request);

        $headers = [
            'X-Frame-Options'                   => 'SAMEORIGIN',
            'X-Content-Type-Options'            => 'nosniff',
            'Referrer-Policy'                   => 'strict-origin-when-cross-origin',
            'Permissions-Policy'                => 'geolocation=(), microphone=(), camera=(), payment=()',
            'X-Permitted-Cross-Domain-Policies' => 'none',
        ];

        // HSTS hanya bila request HTTPS (HTTP sudah di-301 ke HTTPS oleh nginx)
        if ($request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        $headers['Content-Security-Policy'] = $this->csp($nonce);

        foreach ($headers as $name => $value) {
            if (! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    private function csp(string $nonce): string
    {
        // script-src-attr 'unsafe-inline': dibutuhkan karena Blade masih memakai atribut onclick/onsubmit/dll.
        // Skrip inline <script> tetap dikunci dengan nonce. Hapus setelah handler inline dipindah ke addEventListener.
        // jsdelivr: jsQR (gate/scan) belum di-self-host.
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'",
            "script-src-attr 'unsafe-inline'",
            "style-src 'self' 'unsafe-inline'",
            "font-src 'self' data:",
            "img-src 'self' data: blob:",
            "connect-src 'self'",
            "worker-src 'self'",
            "manifest-src 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "form-action 'self'",
            "object-src 'none'",
        ]);
    }
}
