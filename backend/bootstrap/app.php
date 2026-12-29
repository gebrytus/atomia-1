<?php

declare(strict_types=1);

use App\Helpers\ResponseHelper;
use App\Http\Middleware\EnsureJsonApiResponse;
use App\Http\Middleware\EnsurePermission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [EnsureJsonApiResponse::class]);
        $middleware->alias([
            'permission' => EnsurePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ResponseHelper::error(
                message: 'Validasi gagal.',
                statusCode: 422,
                errors: $exception->errors(),
            );
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ResponseHelper::error(
                message: 'Sesi tidak valid atau belum login.',
                statusCode: 401,
            );
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ResponseHelper::error(
                message: 'Kamu tidak memiliki izin untuk mengakses resource ini.',
                statusCode: 403,
            );
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            return ResponseHelper::error(
                message: 'Data atau endpoint tidak ditemukan.',
                statusCode: 404,
            );
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            $statusCode = $exception->getStatusCode();
            $message = match ($statusCode) {
                400 => 'Permintaan tidak dapat diproses.',
                401 => 'Sesi tidak valid atau belum login.',
                403 => 'Kamu tidak memiliki izin untuk mengakses resource ini.',
                404 => 'Data atau endpoint tidak ditemukan.',
                405 => 'Method HTTP tidak diizinkan untuk endpoint ini.',
                409 => 'Permintaan bertentangan dengan kondisi data saat ini.',
                413 => 'Ukuran request melebihi batas yang diizinkan.',
                415 => 'Format konten request tidak didukung.',
                422 => 'Data request tidak valid.',
                429 => 'Terlalu banyak request. Coba lagi beberapa saat.',
                503 => 'Layanan sementara tidak tersedia.',
                default => 'Permintaan tidak dapat diproses.',
            };

            return ResponseHelper::error(message: $message, statusCode: $statusCode);
        });

        $exceptions->render(function (Throwable $exception, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return null;
            }

            Log::error('Unhandled API exception.', [
                'exception' => $exception,
                'path' => $request->path(),
            ]);

            return ResponseHelper::error(
                message: 'Terjadi kesalahan pada server.',
                statusCode: 500,
            );
        });
    })->create();
