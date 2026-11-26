<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\CheckVerifikasi;
use App\Http\Middleware\PreventBackHistory;
use App\Support\PageExpiredHandler;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'role' => CheckRole::class,
            'verified_account' => CheckVerifikasi::class,
        ]);

        // Tidak ada halaman yang boleh tersimpan di cache browser (lihat PreventBackHistory).
        $middleware->web(append: [PreventBackHistory::class]);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions) {

        $exceptions->respond(function (Response $response, Throwable $e, Request $request) {
            return PageExpiredHandler::handle($response, $request);
        });
    })->create();