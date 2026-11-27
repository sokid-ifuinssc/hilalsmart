<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\KeamananLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SimulasiRoleController extends Controller
{
    public function __construct(private KeamananLogService $logService) {}

    /**
     * Nama Fungsi: switch (Lihat Sebagai Pengguna / Peran)
     * Algoritma:
     * 1. Validasi bahwa pemanggil adalah Superadmin asli.
     * 2. Jika memilih akun spesifik (`user_id`), catat log keamanan & notifikasi impersonasi lalu login sebagai target.
     * 3. Jika memilih peran simulasi (`role`), set sesi `view_as_role` dan catat di `log_keamanan`.
     */
    public function switch(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->isRealSuperadmin(), 403, 'Hanya Superadmin yang dapat menggunakan fitur Lihat Sebagai.');

        $impersonatorId = (int) (session('impersonator_id') ?: $user->id);

        // 1. Jika memilih pengguna spesifik dari database (misal Sokid)
        if ($request->filled('user_id')) {
            $targetId = (int) $request->input('user_id');

            if ($targetId === $impersonatorId) {
                return $this->kembaliKeSuperadmin($impersonatorId);
            }

            $target = User::findOrFail($targetId);
            $superAsli = User::find($impersonatorId) ?? $user;
            session()->forget('view_as_role');
            session(['impersonator_id' => $impersonatorId]);
            Auth::login($target);

            $log = $this->logService->catatAktivitas(
                $request,
                'impersonasi_pengguna',
                'keamanan',
                "Superadmin {$superAsli->name} masuk sebagai {$target->name} ({$target->username})",
                'peringatan',
                $superAsli,
                ['target_user_id' => $target->id, 'target_username' => $target->username]
            );
            $this->logService->kirimNotifikasiPerubahan(
                'Akses "Masuk Sebagai"',
                "Superadmin {$superAsli->name} masuk sebagai {$target->name} ({$target->role_label}).",
                'warning',
                'keamanan',
                route('admin.log-keamanan.index'),
                'admin',
                null,
                $superAsli,
                $log?->id
            );

            return redirect()->route('dashboard')
                ->with('info', "Anda sekarang masuk dan melihat aplikasi sebagai {$target->name} ({$target->role_label} — {$target->username}).");
        }

        // 2. Kembali ke akun Superadmin asli atau simulasi peran
        $role = (string) $request->input('role', 'superadmin');

        if ($role === '' || $role === User::ROLE_SUPERADMIN) {
            return $this->kembaliKeSuperadmin($impersonatorId);
        }

        abort_unless(array_key_exists($role, User::VIEW_AS_ROLES), 422, 'Peran simulasi tidak valid.');

        // Jika sebelumnya sedang login sebagai user lain, pulihkan dulu ke akun Superadmin
        if ((int) Auth::id() !== $impersonatorId) {
            $super = User::find($impersonatorId);
            if ($super) {
                Auth::login($super);
            }
            session()->forget('impersonator_id');
        }

        session(['view_as_role' => $role]);
        $label = User::VIEW_AS_ROLES[$role];

        $this->logService->catatAktivitas(
            $request,
            'simulasi_peran',
            'keamanan',
            "Superadmin mengaktifkan simulasi peran: {$label}",
            'info',
            User::find($impersonatorId) ?? $user,
            ['simulated_role' => $role]
        );

        return redirect()->route('dashboard')
            ->with('info', "Mode tampilan diubah: Anda sedang melihat aplikasi sebagai {$label}.");
    }

    private function kembaliKeSuperadmin(int $impersonatorId)
    {
        session()->forget(['view_as_role', 'impersonator_id']);

        if ((int) Auth::id() !== $impersonatorId) {
            $super = User::find($impersonatorId);
            if ($super) {
                Auth::login($super);
            }
        }

        return redirect()->route('dashboard')
            ->with('success', 'Mode Lihat Sebagai dihentikan. Anda kembali sebagai Superadmin.');
    }
}
