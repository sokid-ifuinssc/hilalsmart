<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SimulasiRoleController extends Controller
{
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
            session()->forget('view_as_role');
            session(['impersonator_id' => $impersonatorId]);
            Auth::login($target);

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
