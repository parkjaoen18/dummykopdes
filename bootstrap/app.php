<?php

use App\Exceptions\KopdesException;
use App\Http\Middleware\EnsureActiveShift;
use App\Http\Middleware\EnsureNotMaintenance;
use App\Http\Middleware\EnsureUserActive;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'active' => EnsureUserActive::class,
            'maintenance' => EnsureNotMaintenance::class,
            'shift.active' => EnsureActiveShift::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([KopdesException::class]);

        // Error bisnis terstruktur (design.md bagian 12.1 / 13.2)
        $exceptions->render(function (KopdesException $e, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'code' => $e->errorCode,
                    'message' => $e->getMessage(),
                    'details' => $e->details,
                    'request_id' => 'req_'.substr(md5(uniqid('', true)), 0, 12),
                ], $e->status);
            }

            return back()->withInput()->with('error', $e->getMessage());
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
           if ($request->expectsJson() || $request->is('api/*')) {
                $details = [];
                foreach ($e->errors() as $field => $messages) {
                    foreach ($messages as $m) {
                        $details[] = ['field' => $field, 'issue' => $m];
                    }
                }

                return response()->json([
                    'code' => 'VALIDATION_ERROR',
                    'message' => config('kopdes.errors.VALIDATION_ERROR'),
                    'details' => $details,
                    'request_id' => 'req_'.substr(md5(uniqid('', true)), 0, 12),
                ], 422);
            }

            return null; // perilaku default Laravel (redirect + error bag)
        });
    })->create();
