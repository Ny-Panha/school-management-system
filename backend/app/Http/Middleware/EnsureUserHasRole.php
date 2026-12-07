<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error('UNAUTHORIZED', 'សូមចូលប្រើប្រាស់ប្រព័ន្ធជាមុនសិន', 401);
            }

            return redirect()->route('login');
        }

        if (! $user->hasRole(...$roles)) {
            if ($request->is('api/*') || $request->expectsJson()) {
                return ApiResponse::error(
                    'FORBIDDEN',
                    'អ្នកមិនមានសិទ្ធិចូលប្រើប្រាស់មុខងារនេះទេ',
                    403,
                );
            }

            abort(403, 'អ្នកមិនមានសិទ្ធិចូលប្រើប្រាស់ទំព័រនេះទេ');
        }

        return $next($request);
    }
}
