<?php

use App\Http\Middleware\LogActivity;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Register custom middleware aliases
        $middleware->alias([
            'role'         => RoleMiddleware::class,
            'log.activity' => LogActivity::class,
        ]);
    })
->withExceptions(function (Exceptions $exceptions) {
    // Return clean JSON for model not found (e.g., /projects/99999)
    $exceptions->render(function (\Illuminate\Database\Eloquent\ModelNotFoundException $e, $request) {
        if ($request->expectsJson() || $request->is('api/*')) {
            // Extract model name: "App\Models\Project" → "Project"
            $model = class_basename($e->getModel());

            return response()->json([
                'message' => "{$model} not found.",
            ], 404);
        }
    });

    // Return clean JSON for 404 routes (e.g., /api/nonexistent)
    $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Resource not found.',
            ], 404);
        }
    });
})->create();
