<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Na Render.com (a podobných hostingoch) beží aplikácia za proxy, ktorá
        // ukončuje HTTPS – bez tohto by Laravel generoval http:// odkazy.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Slovenské chybové hlášky pre AJAX volania
        $exceptions->render(function (ThrottleRequestsException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json(
                    ['message' => 'Príliš veľa pokusov za krátky čas. Skús to znova o chvíľu.'],
                    429,
                    $e->getHeaders(),
                );
            }
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $request->is('zreby/*') ? 'Žreb sa nenašiel.' : 'Požadovaný záznam sa nenašiel.',
                ], 404);
            }
        });
    })->create();
