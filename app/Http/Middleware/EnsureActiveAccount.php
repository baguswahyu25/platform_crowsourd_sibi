<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccount
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && (!$user->is_active
            || (int) $request->session()->get('account_access_version', 0) !== (int) $user->account_access_version)) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('auth.login')->withErrors(['email' => 'Sesi berakhir. Silakan masuk kembali.']);
        }

        return $next($request);
    }
}
