<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Pesan 404 berbahasa Indonesia untuk data yang tidak ada (EX-2: pesan sama untuk kode orang lain).
        $exceptions->map(\Illuminate\Database\Eloquent\ModelNotFoundException::class, fn ($e) => new \Symfony\Component\HttpKernel\Exception\NotFoundHttpException(
            $e->getModel() === \App\Models\Booking::class ? 'Pengajuan tidak ditemukan.' : 'Data tidak ditemukan.', $e
        ));
    })->create();
