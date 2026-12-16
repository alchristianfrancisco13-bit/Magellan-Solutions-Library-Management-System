<?php

namespace App\Http\Middleware;

use App\Enums\MemberStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserIsActive
{
    /**
     * Log out and block requests from deactivated client accounts.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->isAdmin()) {
            $user->loadMissing('member:id,user_id,status');

            if ($user->isDeactivated() || $user->member?->status === MemberStatus::Deactivated) {
                Auth::guard('web')->logout();

                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Your account has been deactivated by an administrator.',
                    ], 401);
                }

                return redirect()
                    ->route('login')
                    ->with('error', 'Your account has been deactivated by an administrator.');
            }
        }

        return $next($request);
    }
}
