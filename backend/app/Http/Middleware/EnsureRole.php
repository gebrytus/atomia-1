<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRole
{
    /**
     * Menolak request apabila peran pengguna tidak termasuk dalam daftar role yang diizinkan.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $normalized = [];
        foreach ($roles as $entry) {
            foreach (explode('|', $entry) as $slug) {
                $trimmed = trim($slug);
                if ($trimmed !== '') {
                    $normalized[] = $trimmed;
                }
            }
        }

        if ($user === null || $normalized === [] || ! $user->hasRole(...$normalized)) {
            return ResponseHelper::error(
                message: 'Peran akunmu tidak memiliki akses ke modul ini.',
                statusCode: 403,
            );
        }

        return $next($request);
    }
}
