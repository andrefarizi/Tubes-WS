<?php

use App\Http\Middleware\UseLaragonHttps;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Env;

// Apache di Windows melayani permintaan dengan banyak thread, sedangkan putenv()
// berlaku untuk seluruh proses. Tanpa ini, permintaan yang bersamaan kadang
// kehilangan isi .env (APP_KEY, GOOGLE_MAPS_API_KEY, ...) dan berakhir error 500.
Env::disablePutenv();

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(prepend: UseLaragonHttps::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Fuseki belum dijalankan: beri pesan yang jelas, bukan halaman error 500.
        $exceptions->render(fn (ConnectionException $e) => response()->json([
            'error' => 'Server data semantik (Apache Jena Fuseki) belum berjalan. Jalankan jalankan.bat lalu muat ulang halaman ini.',
        ], 503));
    })->create();
