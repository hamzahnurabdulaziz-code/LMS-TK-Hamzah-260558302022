<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        if (! in_array($request->user()->role, $roles, true)) {
            if ($request->expectsJson() || in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'])) {
                abort(403, 'Akses Terbatas: Menu tersebut hanya dapat diakses oleh pengguna dengan hak akses: ' . implode(' atau ', $roles) . '.');
            }

            return redirect()->route('dashboard')->with('error', 'Akses Terbatas: Menu tersebut hanya dapat diakses oleh pengguna dengan hak akses: ' . implode(' atau ', $roles) . '.');
        }

        return $next($request);
    }
}
