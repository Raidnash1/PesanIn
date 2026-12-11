<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Batasi rute ke peran tertentu, mis. check.role:1,kasir ('1' = pemilik kedai).
 * Akun karyawan yang dinonaktifkan langsung dikeluarkan.
 */
class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = Auth::user();

        if (! $user) {
            abort(403);
        }

        if ($user->aktif === false) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'Akun Anda sudah dinonaktifkan pemilik kedai.']);
        }

        if (in_array((string) $user->role, $roles, true)) {
            return $next($request);
        }

        abort(403);
    }
}
