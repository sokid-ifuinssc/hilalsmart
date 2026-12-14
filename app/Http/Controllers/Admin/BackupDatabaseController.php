<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\BackupDatabaseService;
use App\Services\KeamananLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BackupDatabaseController extends Controller
{
    public function __construct(
        private BackupDatabaseService $backupService,
        private KeamananLogService $logService
    ) {}

    /**
     * Nama Fungsi: index
     * Algoritma:
     * 1. Muat riwayat waktu backup & import terakhir dari JSON serta daftar berkas backup di server.
     * 2. Hitung total ukuran arsip dan baca info konfigurasi server (nama database, batas unggah PHP, dukungan gzip).
     * 3. Tampilkan halaman Backup & Restore Database.
     */
    public function index()
    {
        $riwayat = $this->backupService->riwayat();
        $daftar = $this->backupService->daftar();
        $totalUkuran = (int) array_sum(array_column($daftar, 'ukuran'));

        return view('admin.backup-database.index', [
            'riwayat' => $riwayat,
            'daftar' => $daftar,
            'totalUkuran' => $totalUkuran,
            'maxUpload' => (string) ini_get('upload_max_filesize'),
            'maxPost' => (string) ini_get('post_max_size'),
            'dbNama' => (string) DB::connection()->getDatabaseName(),
            'gzAktif' => function_exists('gzopen'),
        ]);
    }

    /**
     * Nama Fungsi: export
     * Algoritma:
     * 1. Buat berkas SQL (.sql.gz / .sql) lewat `BackupDatabaseService::buatBackup()`.
     * 2. Catat aktivitas ke `LogKeamanan`.
     * 3. Unduh langsung bila `unduh=1`, atau kembali dengan notifikasi sukses bahwa arsip tersimpan di server.
     */
    public function export(Request $request)
    {
        try {
            $path = $this->backupService->buatBackup($request->user()->name, 'backup');
            $nama = basename($path);
            $ukuran = (int) filesize($path);

            $this->logService->catatAktivitas(
                $request,
                'backup_database',
                'keamanan',
                'Membuat backup database: ' . $nama,
                'info',
                $request->user(),
                ['berkas' => $nama, 'ukuran' => $ukuran]
            );

            if ($request->boolean('unduh')) {
                return response()->download($path, $nama);
            }

            return back()->with(
                'success',
                'Backup database berhasil dibuat dan disimpan di server (' . $nama . ', ' . BackupDatabaseService::formatUkuran($ukuran) . ').'
            );
        } catch (\Throwable $e) {
            return back()->with('error', 'Gagal membuat backup database: ' . $e->getMessage());
        }
    }

    /**
     * Nama Fungsi: download
     * Algoritma: Validasi nama berkas aman lalu kirim sebagai unduhan ke browser.
     */
    public function download(string $berkas)
    {
        $path = $this->backupService->pathAman($berkas);
        abort_unless($path !== null, 404);

        return response()->download($path, basename($path));
    }

    /**
     * Nama Fungsi: import
     * Algoritma:
     * 1. Validasi unggahan berkas (.sql atau .sql.gz) dan centang konfirmasi timpa data.
     * 2. Jalankan `importBackup()` yang otomatis membuat backup pengaman sebelum menimpa database.
     * 3. Catat ke `LogKeamanan` dan tampilkan ringkasan jumlah pernyataan SQL serta nama berkas pengaman.
     */
    public function import(Request $request)
    {
        $request->validate([
            'berkas_sql' => 'required|file|max:102400',
            'konfirmasi' => 'accepted',
        ], [
            'berkas_sql.required' => 'Pilih berkas backup SQL (.sql atau .sql.gz) terlebih dahulu.',
            'berkas_sql.max' => 'Ukuran berkas melebihi batas maksimal 100 MB.',
            'konfirmasi.accepted' => 'Centang persetujuan bahwa data saat ini akan diganti oleh berkas backup.',
        ]);

        $file = $request->file('berkas_sql');
        $namaAsli = (string) $file->getClientOriginalName();
        if (! preg_match('/\.(sql|sql\.gz|gz)$/i', $namaAsli)) {
            return back()->withErrors(['berkas_sql' => 'Format berkas harus .sql atau .sql.gz.']);
        }

        try {
            $hasil = $this->backupService->importBackup($file->getRealPath(), $namaAsli, $request->user()->name);

            $this->logService->catatAktivitas(
                $request,
                'import_database',
                'keamanan',
                "Mengimpor database dari {$namaAsli} ({$hasil['pernyataan']} pernyataan SQL)",
                'peringatan',
                $request->user(),
                $hasil
            );

            return back()->with(
                'success',
                "Database berhasil diimport dari {$namaAsli} ({$hasil['pernyataan']} pernyataan dijalankan). Backup pengaman otomatis tersimpan: {$hasil['pengaman']}."
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Nama Fungsi: restore
     * Algoritma: Pulihkan database langsung dari arsip berkas yang tersimpan di server, disertai backup pengaman otomatis.
     */
    public function restore(Request $request, string $berkas)
    {
        $path = $this->backupService->pathAman($berkas);
        abort_unless($path !== null, 404);

        try {
            $hasil = $this->backupService->importBackup($path, basename($path), $request->user()->name);

            $this->logService->catatAktivitas(
                $request,
                'restore_database',
                'keamanan',
                "Memulihkan database dari arsip server {$berkas} ({$hasil['pernyataan']} pernyataan SQL)",
                'peringatan',
                $request->user(),
                $hasil
            );

            return back()->with(
                'success',
                "Database berhasil dipulihkan dari arsip {$berkas} ({$hasil['pernyataan']} pernyataan dijalankan). Backup pengaman otomatis: {$hasil['pengaman']}."
            );
        } catch (\Throwable $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Nama Fungsi: destroy
     * Algoritma: Hapus berkas arsip backup dari server dan catat aktivitas penghapusan di `LogKeamanan`.
     */
    public function destroy(Request $request, string $berkas)
    {
        if (! $this->backupService->hapus($berkas)) {
            return back()->with('error', 'Berkas backup tidak ditemukan.');
        }

        $this->logService->catatAktivitas(
            $request,
            'hapus_backup_database',
            'keamanan',
            "Menghapus berkas backup database: {$berkas}",
            'peringatan',
            $request->user(),
            ['berkas' => $berkas]
        );

        return back()->with('success', "Berkas backup {$berkas} berhasil dihapus.");
    }
}
