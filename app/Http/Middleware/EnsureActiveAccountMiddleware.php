<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveAccountMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && !$user->isAccountActive()) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
                $request->session()->regenerateToken();
            }

            if ($request->expectsJson()) {
                abort(403, 'Akun Anda berstatus nonaktif atau menunggu aktivasi.');
            }

            $message = ($user->account_status ?? 'active') === 'pending_invitation'
                ? 'Akun Anda belum diaktifkan. Silakan buka tautan undangan pada email Anda untuk membuat kata sandi.'
                : 'Akun tenaga pendidik Anda saat ini berstatus nonaktif atau diarsipkan. Silakan hubungi Administrator sekolah.';

            return redirect()->route('login')->with('error', $message);
        }

        return $next($request);
    }
}
