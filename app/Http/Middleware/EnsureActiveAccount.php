<?php

namespace App\Http\Middleware;

use App\Models\Member;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    /**
     * Log out authenticated accounts that are no longer active.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        $isMember = $user instanceof Member;
        $isActive = $isMember ? $user->status === 'active' : (bool) $user->is_active;

        if ($isActive) {
            return $next($request);
        }

        $guard = $isMember ? 'member' : 'admin';

        Auth::guard($guard)->logout();
        $request->session()->regenerateToken();

        $message = $isMember
            ? 'Akun keanggotaan Anda sedang tidak aktif. Silakan hubungi pengurus himpunan.'
            : 'Akun Anda sedang tidak aktif. Silakan hubungi pengurus himpunan.';

        return redirect()
            ->route($isMember ? 'login.member' : 'login')
            ->withErrors(['account' => $message]);
    }
}
