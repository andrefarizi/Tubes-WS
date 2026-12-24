<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Browser hanya memberi akses GPS di HTTPS (atau localhost). Saat dibuka lewat
 * http://*.test milik Laragon, halaman dialihkan ke HTTPS bila SSL-nya aktif.
 */
class UseLaragonHttps
{
    public function handle(Request $request, Closure $next)
    {
        if (app()->environment('local') && ! $request->secure() && $request->isMethod('GET')
            && str_ends_with($request->getHost(), '.test') && $this->httpsIsRunning()) {
            return redirect()->away('https://' . $request->getHost() . $request->getRequestUri());
        }

        return $next($request);
    }

    private function httpsIsRunning(): bool
    {
        $socket = @fsockopen('127.0.0.1', 443, $code, $message, 0.3);

        return $socket && fclose($socket);
    }
}
