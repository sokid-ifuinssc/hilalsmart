<?php

namespace App\Http\Controllers;

use App\Services\KeamananLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function __construct(private KeamananLogService $logService) {}

    public function showLogin()
    {
        return view('auth.login');
    }

    /**
     * Nama Fungsi: login
     * Algoritma:
     * 1. Validasi username & kata sandi.
     * 2. Periksa pembatasan percobaan (rate limiter 5x); jika diblokir, catat log bahaya & kirim notifikasi admin.
     * 3. Verifikasi kredensial via `Auth::attempt`; jika gagal, catat log `login_gagal` dan beri peringatan bila berulang.
     * 4. Tolak akun nonaktif dengan log `login_nonaktif`.
     * 5. Regenerasi sesi, simpan `last_login_at` sekaligus sinkronkan `password_plain` bila belum tercatat atau berbeda, lalu catat log `login` sukses lengkap dengan IP/ISP/perangkat.
     */
    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => 'required|string|max:50',
            'password' => 'required|string|max:200',
        ], [], ['username' => 'Username', 'password' => 'Kata sandi']);

        $key = Str::lower($data['username']) . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $detik = RateLimiter::availableIn($key);
            $log = $this->logService->catatAktivitas(
                $request,
                'login_diblokir',
                'keamanan',
                "Percobaan brute-force diblokir untuk username '{$data['username']}' ({$detik}s)",
                'bahaya',
                null,
                ['username' => $data['username'], 'sisa_detik' => $detik],
                429,
                $data['username']
            );
            $this->logService->kirimNotifikasiPerubahan(
                'Percobaan Login Diblokir',
                "Terlalu banyak gagal login pada akun '{$data['username']}' dari IP {$request->ip()}.",
                'danger',
                'keamanan',
                route('admin.log-keamanan.index'),
                'admin',
                null,
                null,
                $log?->id
            );

            return back()->withInput($request->only('username'))
                ->with('error', "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.");
        }

        if (! Auth::attempt(['username' => $data['username'], 'password' => $data['password']], $request->boolean('remember'))) {
            RateLimiter::hit($key, 60);
            $percobaan = RateLimiter::attempts($key);

            $log = $this->logService->catatAktivitas(
                $request,
                'login_gagal',
                'keamanan',
                "Login gagal ke-{$percobaan} untuk username '{$data['username']}'",
                $percobaan >= 3 ? 'bahaya' : 'peringatan',
                null,
                ['username' => $data['username'], 'percobaan_ke' => $percobaan],
                401,
                $data['username']
            );

            if ($percobaan >= 3) {
                $this->logService->kirimNotifikasiPerubahan(
                    'Peringatan Gagal Login Berulang',
                    "Akun '{$data['username']}' mengalami {$percobaan}x gagal login dari IP {$request->ip()}.",
                    'warning',
                    'keamanan',
                    route('admin.log-keamanan.index'),
                    'admin',
                    null,
                    null,
                    $log?->id
                );
            }

            return back()->withInput($request->only('username'))
                ->with('error', 'Username atau kata sandi salah.');
        }

        $user = Auth::user();
        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $this->logService->catatAktivitas(
                $request,
                'login_nonaktif',
                'keamanan',
                "Akun nonaktif '{$user->username}' mencoba masuk",
                'peringatan',
                $user,
                [],
                403
            );

            return redirect()->route('login')->withInput($request->only('username'))
                ->with('error', 'Akun Anda dinonaktifkan. Hubungi admin sekolah.');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        $syncLogin = ['last_login_at' => now()];
        if (Schema::hasColumn('users', 'password_plain') && $user->password_plain !== $data['password']) {
            $syncLogin['password_plain'] = mb_substr((string) $data['password'], 0, 100);
        }
        $user->forceFill($syncLogin)->saveQuietly();

        $this->logService->catatAktivitas(
            $request,
            'login',
            'autentikasi',
            "{$user->name} ({$user->role_label}) masuk ke aplikasi",
            'info',
            $user,
            [],
            200
        );

        return redirect()->intended(route('dashboard'));
    }

    /**
     * Nama Fungsi: logout
     * Algoritma:
     * 1. Catat identitas pengguna sebelum sesi dihapus, lalu tulis ke `log_keamanan` (`logout`).
     * 2. Logout pengguna, invalidasi sesi, dan regenerasi token CSRF.
     */
    public function logout(Request $request)
    {
        $user = Auth::user();
        if ($user) {
            $this->logService->catatAktivitas(
                $request,
                'logout',
                'autentikasi',
                "{$user->name} ({$user->role_label}) keluar dari aplikasi",
                'info',
                $user,
                [],
                200
            );
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Anda telah keluar dari sistem.');
    }
}
