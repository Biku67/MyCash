<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
        ]);
        
        // Eksklusi CSRF untuk mempermudah testing Postman & automasi
        $middleware->validateCsrfTokens(except: [
            'login',
            'logout',
            'bendahara/*',
            'admin/*',
        ]);
       
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (\App\Exceptions\SaldoKasTidakCukupException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getCode() ?: 422);
            }
            return back()->withInput()->with('error', $e->getMessage());
        });

        $exceptions->render(function (\App\Exceptions\SiswaHasTransactionsException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getCode() ?: 422);
            }
            return back()->with('error', $e->getMessage());
        });

        $exceptions->render(function (\App\Exceptions\TransaksiKasLockedException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getCode() ?: 403);
            }
            return back()->with('error', $e->getMessage());
        });

        $exceptions->render(function (\App\Exceptions\UnauthorizedClassAccessException $e, Request $request) {
            if ($request->is('api/*') || $request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], $e->getCode() ?: 403);
            }
            abort(403, $e->getMessage());
        });
    })->create();
