<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Helpers\ResponseHelper;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePermission
{
    /** Reject requests when the authenticated user's role lacks a permission.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string $permission): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->hasPermission($permission)) {
            return ResponseHelper::error(
                message: 'Kamu tidak memiliki izin untuk melakukan tindakan ini.',
                statusCode: 403,
            );
        }

        return $next($request);
    }
}
