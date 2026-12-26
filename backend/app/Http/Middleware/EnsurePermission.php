<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /**
     * Menolak request apabila pengguna tidak memiliki salah satu permission granular yang disyaratkan.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        $normalized = [];
        foreach ($permissions as $entry) {
            foreach (explode('|', $entry) as $slug) {
                $trimmed = trim($slug);
                if ($trimmed !== '') {
                    $normalized[] = $trimmed;
                }
            }
        }

        if ($user === null || $normalized === [] || ! $user->hasAnyPermission($normalized)) {
            return ResponseHelper::error(
                message: 'Kamu tidak memiliki izin untuk mengakses resource ini.',
                statusCode: 403,
            );
        }

        return $next($request);
    }
}
