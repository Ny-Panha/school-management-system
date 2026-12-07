<?php

namespace App\Http\Middleware;

use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user || ! $user->isActive()) {
            if ($request->is('api/*') || $request->expectsJson()) {
                if ($user && method_exists($user, 'currentAccessToken')) {
                    $user->currentAccessToken()?->delete();
                }

                return ApiResponse::error(
                    'UNAUTHORIZED',
                    'គណនីរបស់អ្នកមិនសកម្ម ត្រូវបានផ្អាក ឬត្រូវបានលុប',
                    401,
                );
            }

            if (Auth::guard('web')->check()) {
                Auth::guard('web')->logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            return redirect()
                ->route('login')
                ->withErrors(['identifier' => 'គណនីរបស់អ្នកមិនសកម្ម ឬត្រូវបានផ្អាក']);
        }

        return $next($request);
    }
}
