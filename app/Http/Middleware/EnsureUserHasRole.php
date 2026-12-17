<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();
        if (! $user || ! $user->aktif) {
            return redirect()->route('login')->with('error', 'Silakan login dengan akun petugas aktif.');
        }

        if (! empty($roles) && ! $user->hasRole($roles)) {
            abort(403, 'Akses ditolak. Peran Anda (' . $user->peran . ') tidak memiliki izin untuk halaman ini.');
        }

        return $next($request);
    }
}
