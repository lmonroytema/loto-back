<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Comentado para usar solo autenticación basada en tokens de API
        // $middleware->api(prepend: [
        //     \Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class,
        // ]);
        
        // Middleware para establecer idioma español
        $middleware->api(prepend: [
            \App\Http\Middleware\SetLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (Throwable $e, $request) {
            if ($request->is('api/*')) {
                // Manejar errores de validación
                if ($e instanceof \Illuminate\Validation\ValidationException) {
                    return response()->json([
                        'message' => 'Error de validación',
                        'errors' => $e->errors()
                    ], 422);
                }

                // Manejar errores de autenticación
                if ($e instanceof \Illuminate\Auth\AuthenticationException) {
                    return response()->json([
                        'message' => 'No autenticado'
                    ], 401);
                }

                // Manejar errores de autorización
                if ($e instanceof \Illuminate\Auth\Access\AuthorizationException) {
                    return response()->json([
                        'message' => 'No autorizado'
                    ], 403);
                }

                // Manejar errores de modelo no encontrado
                if ($e instanceof \Illuminate\Database\Eloquent\ModelNotFoundException) {
                    return response()->json([
                        'message' => 'Recurso no encontrado'
                    ], 404);
                }

                // Manejar errores de método no permitido
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException) {
                    return response()->json([
                        'message' => 'Método no permitido'
                    ], 405);
                }

                // Manejar errores de ruta no encontrada
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return response()->json([
                        'message' => 'Ruta no encontrada'
                    ], 404);
                }

                // Manejar errores de base de datos
                if ($e instanceof \Illuminate\Database\QueryException) {
                    return response()->json([
                        'message' => 'Error de base de datos'
                    ], 500);
                }

                // Error genérico del servidor
                if (config('app.debug')) {
                    return response()->json([
                        'message' => 'Error interno del servidor',
                        'error' => $e->getMessage(),
                        'file' => $e->getFile(),
                        'line' => $e->getLine()
                    ], 500);
                } else {
                    return response()->json([
                        'message' => 'Error interno del servidor. Por favor, intenta más tarde.'
                    ], 500);
                }
            }
        });
    })->create();
