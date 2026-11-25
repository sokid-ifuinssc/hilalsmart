<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatasan akses berdasarkan peran.
 * Pemakaian: ->middleware('role:admin') atau 'role:admin,guru' (salah satu terpenuhi).
 *
 * Kelompok peran: admin (superadmin + guru/tendik yang ditunjuk admin),
 * pengajar (admin atau guru), guru, tendik, siswa.
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        $boleh = $user && collect($roles)->contains(fn (string $r) => match ($r) {
            'admin' => $user->isAdmin(),
            'pengajar' => $user->isPengajar(),
            'guru' => $user->isGuru(),
            'tendik' => $user->isTendik(),
            'siswa' => $user->isSiswa(),
            'superadmin' => $user->isSuperadmin(),
            default => false,
        });

        if (! $boleh) {
            if ($request->expectsJson()) {
                abort(403, 'Anda tidak memiliki akses.');
            }

            return redirect()->route('dashboard')
                ->with('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        }

        return $next($request);
    }
}

