<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogKeamanan;
use App\Models\User;
use App\Services\KeamananLogService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class LogKeamananController extends Controller
{
    public function __construct(private KeamananLogService $logService) {}

    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Pastikan tabel `log_keamanan` sudah ada; jika belum, redirect dengan instruksi migrasi.
     * 2. Hitung 4 KPI ringkas (`hitungRingkasanKeamanan()`).
     * 3. Terapkan filter pencarian (nama, username, IP, ISP, lokasi, perangkat, URL, deskripsi), kategori, level, peran, dan rentang tanggal.
     * 4. Paginate 25 baris terbaru beserta metadata pengawas/impersonator untuk ditampilkan di UI.
     */
    public function index(Request $request)
    {
        if (! Schema::hasTable('log_keamanan')) {
            return redirect()->route('dashboard')
                ->with('error', 'Tabel log keamanan belum tersedia. Jalankan "php artisan migrate --force" di server.');
        }

        $kpi = $this->hitungRingkasanKeamanan();

        $logs = $this->queryTerfilter($request)
            ->with('impersonator:id,name,username')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.log-keamanan.index', [
            'kpi' => $kpi,
            'logs' => $logs,
            'kategoriList' => LogKeamanan::KATEGORI,
            'levelList' => LogKeamanan::LEVEL,
            'roleList' => User::ROLES,
        ]);
    }

    /**
     * Nama Fungsi: hitungRingkasanKeamanan
     * Algoritma: Menghitung aktivitas hari ini, gagal login/blokir 24 jam terakhir, pelanggaran ujian hari ini, dan jumlah IP unik hari ini.
     */
    private function hitungRingkasanKeamanan(): array
    {
        $hariIni = now()->startOfDay();
        $satuHariLalu = now()->subHours(24);

        return [
            'aktivitas_hari_ini' => LogKeamanan::where('created_at', '>=', $hariIni)->count(),
            'peringatan_login' => LogKeamanan::where('created_at', '>=', $satuHariLalu)
                ->whereIn('aksi', ['login_gagal', 'login_diblokir', 'login_nonaktif', 'kejadian_http_419', 'kejadian_http_429'])
                ->count(),
            'pelanggaran_hari_ini' => LogKeamanan::where('created_at', '>=', $hariIni)
                ->where('aksi', 'pelanggaran_ujian')
                ->count(),
            'ip_unik_hari_ini' => LogKeamanan::where('created_at', '>=', $hariIni)
                ->whereNotNull('ip_address')
                ->distinct('ip_address')
                ->count('ip_address'),
        ];
    }

    /**
     * Nama Fungsi: queryTerfilter
     * Algoritma: Menyusun query builder `LogKeamanan` sesuai parameter filter `q`, `kategori`, `level`, `role`, `dari`, dan `sampai`.
     */
    private function queryTerfilter(Request $request): Builder
    {
        return LogKeamanan::query()
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $v = trim((string) $request->input('q'));
                $q->where(function (Builder $w) use ($v) {
                    $w->where('nama_pengguna', 'like', "%{$v}%")
                        ->orWhere('username', 'like', "%{$v}%")
                        ->orWhere('ip_address', 'like', "%{$v}%")
                        ->orWhere('isp', 'like', "%{$v}%")
                        ->orWhere('lokasi', 'like', "%{$v}%")
                        ->orWhere('perangkat', 'like', "%{$v}%")
                        ->orWhere('browser', 'like', "%{$v}%")
                        ->orWhere('deskripsi', 'like', "%{$v}%")
                        ->orWhere('url', 'like', "%{$v}%");
                });
            })
            ->when($request->filled('kategori'), fn (Builder $q) => $q->where('kategori', $request->input('kategori')))
            ->when($request->filled('level'), fn (Builder $q) => $q->where('level', $request->input('level')))
            ->when($request->filled('role'), fn (Builder $q) => $q->where('role', $request->input('role')))
            ->when($request->filled('dari'), fn (Builder $q) => $q->whereDate('created_at', '>=', $request->input('dari')))
            ->when($request->filled('sampai'), fn (Builder $q) => $q->whereDate('created_at', '<=', $request->input('sampai')));
    }

    /**
     * Nama Fungsi: export
     * Algoritma:
     * 1. Validasi tabel tersedia lalu ambil data log sesuai filter aktif (maksimal 5.000 baris terbaru).
     * 2. Stream respons CSV UTF-8 dengan kolom lengkap (Waktu, Pengguna, Aksi, Level, IP, ISP, Org/ASN, Lokasi, Proxy, Perangkat, OS, Browser, URL).
     */
    public function export(Request $request)
    {
        abort_unless(Schema::hasTable('log_keamanan'), 404);

        $rows = $this->queryTerfilter($request)
            ->orderByDesc('created_at')
            ->limit(5000)
            ->get();

        $filename = 'log_keamanan_' . now()->format('Ymd_His') . '.csv';

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Waktu', 'Nama Pengguna', 'Username', 'Peran', 'Aksi', 'Kategori', 'Level',
                'Deskripsi', 'Method', 'URL', 'Status HTTP', 'IP Address', 'ISP', 'AS/Org',
                'Lokasi', 'Indikasi Proxy/VPN', 'Perangkat', 'Sistem Operasi', 'Browser',
            ]);
            foreach ($rows as $r) {
                fputcsv($out, [
                    $r->created_at?->format('Y-m-d H:i:s'),
                    $r->nama_pengguna ?? '-',
                    $r->username ?? '-',
                    $r->role ?? '-',
                    $r->aksi,
                    $r->kategori,
                    $r->level,
                    $r->deskripsi,
                    $r->method,
                    $r->url,
                    $r->status_code,
                    $r->ip_address,
                    $r->isp,
                    $r->as_org,
                    $r->lokasi,
                    $r->is_proxy ? 'Ya' : 'Tidak',
                    $r->perangkat,
                    $r->sistem_operasi,
                    $r->browser,
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Nama Fungsi: bersihkan
     * Algoritma:
     * 1. Batasi hanya Superadmin asli yang diizinkan membersihkan log lama.
     * 2. Hapus catatan log yang lebih tua dari N hari (minimal 7 hari, default 30 hari).
     * 3. Catat tindakan pembersihan tersebut ke log keamanan & notifikasi admin agar audit tetap terjaga.
     */
    public function bersihkan(Request $request)
    {
        abort_unless($request->user()?->isRealSuperadmin(), 403, 'Hanya Superadmin yang dapat membersihkan log keamanan.');
        if (! Schema::hasTable('log_keamanan')) {
            return back();
        }

        $hari = max(7, (int) $request->input('hari', 30));
        $batas = now()->subDays($hari);
        $dihapus = LogKeamanan::where('created_at', '<', $batas)->delete();

        $log = $this->logService->catatAktivitas(
            $request,
            'bersihkan_log',
            'keamanan',
            "Membersihkan {$dihapus} log keamanan yang lebih lama dari {$hari} hari",
            'peringatan',
            $request->user(),
            ['jumlah_dihapus' => $dihapus, 'retensi_hari' => $hari]
        );
        $this->logService->kirimNotifikasiPerubahan(
            'Pembersihan Log Keamanan',
            "{$request->user()->name} membersihkan {$dihapus} entri log lama (> {$hari} hari).",
            'warning',
            'keamanan',
            route('admin.log-keamanan.index'),
            'admin',
            null,
            $request->user(),
            $log?->id
        );

        return back()->with('success', "{$dihapus} catatan log lebih lama dari {$hari} hari berhasil dibersihkan.");
    }
}
