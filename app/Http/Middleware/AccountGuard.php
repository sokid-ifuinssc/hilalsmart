<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Penjaga akun untuk setiap request terautentikasi:
 *  - akun yang dinonaktifkan langsung dikeluarkan dari sesi
 *  - akun dengan kata sandi sementara wajib menggantinya terlebih dulu
 */
class AccountGuard
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda dinonaktifkan. Hubungi admin sekolah.');
        }

        if ($user && $user->must_change_password
            && $user->canChangeOwnCredentials()
            && ! $user->isImpersonating()
            && ! $request->routeIs('profil', 'profil.password', 'logout', 'superadmin.simulasi-role')) {
            return redirect()->route('profil')
                ->with('warning', 'Demi keamanan, silakan ganti kata sandi sementara Anda terlebih dahulu.');
        }

        return $next($request);
    }
}

