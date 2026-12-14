<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Backup & restore database tanpa bergantung pada mysqldump (aman di hosting biasa).
 * Format berkas: SQL teks, dikompres .gz bila zlib tersedia.
 * Riwayat backup/import disimpan di berkas JSON (bukan di database) agar tidak ikut tertimpa saat import.
 */
class BackupDatabaseService
{
    /** Tabel sementara yang tidak perlu dibackup (sesi login, cache, antrean). */
    private const ABAIKAN = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    private const BARIS_PER_INSERT = 200;

    public function folder(): string
    {
        $dir = storage_path('app/backups');
        if (! is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    private function berkasRiwayat(): string
    {
        return $this->folder() . DIRECTORY_SEPARATOR . 'riwayat.json';
    }

    /**
     * Format ukuran byte menjadi teks yang mudah dibaca (B, KB, MB, GB).
     */
    public static function formatUkuran(int $bytes): string
    {
        if ($bytes < 1024) {
            return $bytes . ' B';
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }
        if ($bytes < 1073741824) {
            return number_format($bytes / 1048576, 2, ',', '.') . ' MB';
        }

        return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
    }

    /**
     * Nama Fungsi: riwayat
     * Algoritma: Baca JSON berisi info backup terakhir, import terakhir, dan 20 riwayat aktivitas terbaru.
     */
    public function riwayat(): array
    {
        $default = [
            'backup_terakhir' => null,
            'import_terakhir' => null,
            'riwayat_log' => [],
        ];

        $f = $this->berkasRiwayat();
        $data = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        if (! is_array($data)) {
            return $default;
        }

        return [
            'backup_terakhir' => is_array($data['backup_terakhir'] ?? null) ? $data['backup_terakhir'] : null,
            'import_terakhir' => is_array($data['import_terakhir'] ?? null) ? $data['import_terakhir'] : null,
            'riwayat_log' => is_array($data['riwayat_log'] ?? null) ? $data['riwayat_log'] : [],
        ];
    }

    private function catat(string $kunci, array $info): void
    {
        $data = $this->riwayat();
        $waktu = now()->toDateTimeString();
        $data[$kunci] = $info + ['waktu' => $waktu];

        $jenis = $kunci === 'backup_terakhir' ? 'backup' : 'import';
        $detail = $jenis === 'backup'
            ? self::formatUkuran((int) ($info['ukuran'] ?? 0)) . ' · ' . ($info['tabel'] ?? 0) . ' tabel · ' . ($info['baris'] ?? 0) . ' baris'
            : ($info['pernyataan'] ?? 0) . ' pernyataan SQL · pengaman: ' . ($info['pengaman'] ?? '-');

        array_unshift($data['riwayat_log'], [
            'jenis' => $jenis,
            'waktu' => $waktu,
            'berkas' => $info['berkas'] ?? '-',
            'oleh' => $info['oleh'] ?? '-',
            'detail' => $detail,
        ]);
        $data['riwayat_log'] = array_slice($data['riwayat_log'], 0, 20);

        file_put_contents($this->berkasRiwayat(), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE), LOCK_EX);
    }

    /** Daftar berkas backup tersimpan di server (terbaru di atas). */
    public function daftar(): array
    {
        $dir = $this->folder();
        $entries = @scandir($dir) ?: [];
        $hasil = [];

        foreach ($entries as $nama) {
            if ($nama === '.' || $nama === '..') {
                continue;
            }
            if (! preg_match('/\.(sql|sql\.gz)$/i', $nama)) {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $nama;
            if (! is_file($path)) {
                continue;
            }
            $ukuran = (int) filesize($path);
            $hasil[] = [
                'nama' => $nama,
                'ukuran' => $ukuran,
                'ukuran_label' => self::formatUkuran($ukuran),
                'waktu' => (int) filemtime($path),
                'tipe' => str_starts_with($nama, 'sebelum-import_') ? 'pengaman' : 'backup',
            ];
        }

        usort($hasil, fn ($a, $b) => $b['waktu'] <=> $a['waktu']);

        return $hasil;
    }

    public function pathAman(string $nama): ?string
    {
        if (basename($nama) !== $nama || str_contains($nama, '..')) {
            return null;
        }
        if (! preg_match('/^[A-Za-z0-9_\-.]+\.sql(\.gz)?$/', $nama)) {
            return null;
        }
        $path = $this->folder() . DIRECTORY_SEPARATOR . $nama;

        return is_file($path) ? $path : null;
    }

    public function hapus(string $nama): bool
    {
        $path = $this->pathAman($nama);

        return $path ? @unlink($path) : false;
    }

    private function pastikanMysql(): void
    {
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            throw new RuntimeException('Fitur backup SQL hanya mendukung database MySQL/MariaDB.');
        }
    }

    /**
     * Nama Fungsi: buatBackup
     * Algoritma:
     * 1. Pastikan driver adalah MySQL/MariaDB dan buka berkas tujuan (gzip bila tersedia).
     * 2. Tulis header serta `SET FOREIGN_KEY_CHECKS=0`.
     * 3. Untuk tiap tabel (kecuali sesi/cache/antrean): tulis DROP + CREATE dari `SHOW CREATE TABLE`.
     * 4. Baca baris bertahap (cursor) dan tulis INSERT berkelompok; hapus berkas bila proses gagal.
     * 5. Catat riwayat backup terakhir (untuk label `backup`) dan kembalikan path berkas.
     */
    public function buatBackup(string $pelaku, string $label = 'backup'): string
    {
        $this->pastikanMysql();
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $gz = function_exists('gzopen');
        $nama = $label . '_' . now()->format('Ymd_His') . ($gz ? '.sql.gz' : '.sql');
        $path = $this->folder() . DIRECTORY_SEPARATOR . $nama;
        $h = $gz ? @gzopen($path, 'wb6') : @fopen($path, 'wb');
        if (! $h) {
            throw new RuntimeException('Tidak dapat menulis berkas backup di storage/app/backups.');
        }
        $tulis = fn (string $s) => $gz ? gzwrite($h, $s) : fwrite($h, $s);

        $jumlahTabel = 0;
        $jumlahBaris = 0;

        try {
            $pdo = DB::connection()->getPdo();
            $dbNama = DB::connection()->getDatabaseName();

            $tulis("-- HilalSmart database backup\n-- Database: {$dbNama}\n-- Dibuat: " . now()->toDateTimeString() . " oleh {$pelaku}\n");
            $tulis("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");

            foreach ($this->daftarTabel() as $tabel) {
                $jumlahTabel++;
                $create = DB::selectOne("SHOW CREATE TABLE `{$tabel}`");
                $sqlCreate = $create->{'Create Table'} ?? array_values((array) $create)[1];
                $tulis("\n-- Tabel: {$tabel}\nDROP TABLE IF EXISTS `{$tabel}`;\n{$sqlCreate};\n");

                $buffer = [];
                $kolom = null;
                foreach (DB::table($tabel)->cursor() as $row) {
                    $row = (array) $row;
                    if ($kolom === null) {
                        $kolom = '`' . implode('`,`', array_keys($row)) . '`';
                    }
                    $buffer[] = '(' . implode(',', array_map(
                        fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v),
                        array_values($row)
                    )) . ')';
                    $jumlahBaris++;
                    if (count($buffer) >= self::BARIS_PER_INSERT) {
                        $tulis("INSERT INTO `{$tabel}` ({$kolom}) VALUES " . implode(',', $buffer) . ";\n");
                        $buffer = [];
                    }
                }
                if ($buffer) {
                    $tulis("INSERT INTO `{$tabel}` ({$kolom}) VALUES " . implode(',', $buffer) . ";\n");
                }
            }

            $tulis("\nSET FOREIGN_KEY_CHECKS=1;\n-- Selesai: {$jumlahTabel} tabel, {$jumlahBaris} baris\n");
            $gz ? gzclose($h) : fclose($h);
            $h = null;
        } catch (\Throwable $e) {
            if ($h) {
                $gz ? @gzclose($h) : @fclose($h);
            }
            @unlink($path);
            throw $e;
        }

        if ($label === 'backup') {
            $this->catat('backup_terakhir', [
                'berkas' => $nama,
                'ukuran' => (int) filesize($path),
                'oleh' => $pelaku,
                'tabel' => $jumlahTabel,
                'baris' => $jumlahBaris,
            ]);
        }

        return $path;
    }

    /**
     * Nama Fungsi: importBackup
     * Algoritma:
     * 1. Pastikan driver MySQL/MariaDB, deteksi format gzip dari 2 byte awal, dan validasi penanda SQL awal berkas.
     * 2. Buat backup pengaman otomatis (`sebelum-import`) agar data lama bisa dikembalikan bila diperlukan.
     * 3. Pecah dan jalankan pernyataan SQL melalui state-machine `pecahPernyataanSql()`.
     * 4. Pulihkan `FOREIGN_KEY_CHECKS=1`, bersihkan cache aplikasi, dan catat riwayat import terakhir.
     */
    public function importBackup(string $path, string $namaAsli, string $pelaku): array
    {
        $this->pastikanMysql();
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        if (! is_file($path)) {
            throw new RuntimeException('Berkas backup tidak ditemukan.');
        }

        $fhCek = @fopen($path, 'rb');
        if (! $fhCek) {
            throw new RuntimeException('Berkas tidak dapat dibaca.');
        }
        $magic = fread($fhCek, 2);
        fclose($fhCek);

        $isGzip = $magic === "\x1f\x8b";
        if ($isGzip && ! function_exists('gzopen')) {
            throw new RuntimeException('Ekstensi PHP zlib (gzopen) tidak aktif sehingga berkas .gz tidak dapat dibaca.');
        }

        $buka = fn () => $isGzip ? @gzopen($path, 'rb') : @fopen($path, 'rb');
        $baca = fn ($h) => $isGzip ? gzgets($h) : fgets($h);
        $tutup = fn ($h) => $isGzip ? gzclose($h) : fclose($h);

        $hv = $buka();
        if (! $hv) {
            throw new RuntimeException('Berkas tidak dapat dibuka.');
        }
        $valid = false;
        for ($i = 0; $i < 15 && ($baris = $baca($hv)) !== false; $i++) {
            $barisCek = ltrim((string) preg_replace('/^\xEF\xBB\xBF/', '', $baris));
            if ($barisCek === '') {
                continue;
            }
            if (
                str_contains($barisCek, 'HilalSmart database backup')
                || str_starts_with($barisCek, '--')
                || str_starts_with($barisCek, '#')
                || str_starts_with($barisCek, '/*')
                || preg_match('/^(SET|CREATE\s+TABLE|DROP\s+TABLE|INSERT\s+INTO)\b/i', $barisCek)
            ) {
                $valid = true;
            }
            break;
        }
        $tutup($hv);

        if (! $valid) {
            throw new RuntimeException('Berkas bukan file backup SQL yang valid.');
        }

        $pengaman = $this->buatBackup($pelaku, 'sebelum-import');

        $h = $buka();
        if (! $h) {
            throw new RuntimeException('Berkas tidak dapat dibuka ulang untuk proses import.');
        }

        $pdo = DB::connection()->getPdo();
        $jumlah = 0;

        try {
            $jumlah = self::pecahPernyataanSql(
                fn () => $baca($h),
                function (string $sql) use ($pdo, &$jumlah): void {
                    $pdo->exec($sql);
                    $jumlah++;
                }
            );
        } catch (\Throwable $e) {
            throw new RuntimeException('Import gagal pada pernyataan ke-' . ($jumlah + 1) . ': ' . $e->getMessage()
                . ' (backup pengaman: ' . basename($pengaman) . ')');
        } finally {
            $tutup($h);
            try {
                $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
            } catch (\Throwable) {
            }
        }

        try {
            Cache::flush();
        } catch (\Throwable) {
        }

        $this->catat('import_terakhir', [
            'berkas' => $namaAsli,
            'oleh' => $pelaku,
            'pernyataan' => $jumlah,
            'pengaman' => basename($pengaman),
        ]);

        return ['pernyataan' => $jumlah, 'pengaman' => basename($pengaman)];
    }

    /**
     * Nama Fungsi: pecahPernyataanSql
     * Algoritma:
     * Membaca stream SQL baris demi baris dengan state machine agar `;` di dalam string ('...', "..."),
     * backtick (`...`), maupun komentar (-- ..., # ..., /* ... *\/) tidak memecah pernyataan secara keliru.
     * Komentar kondisional MySQL (/*! ... *\/) tetap diteruskan sebagai SQL aktif.
     */
    public static function pecahPernyataanSql(callable $bacaBaris, callable $eksekusi): int
    {
        $buffer = '';
        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;
        $inBlockComment = false;
        $escaped = false;
        $barisPertama = true;
        $terjalankan = 0;

        while (($rawLine = $bacaBaris()) !== false) {
            $line = (string) $rawLine;
            if ($barisPertama) {
                $line = (string) preg_replace('/^\xEF\xBB\xBF/', '', $line);
                $barisPertama = false;
            }

            $len = strlen($line);
            for ($i = 0; $i < $len; $i++) {
                $ch = $line[$i];
                $next = $i + 1 < $len ? $line[$i + 1] : '';

                if ($inBlockComment) {
                    if ($ch === '*' && $next === '/') {
                        $inBlockComment = false;
                        $i++;
                    }
                    continue;
                }

                if ($inSingle || $inDouble) {
                    $buffer .= $ch;
                    if ($escaped) {
                        $escaped = false;
                    } elseif ($ch === '\\') {
                        $escaped = true;
                    } elseif ($inSingle && $ch === "'") {
                        $inSingle = false;
                    } elseif ($inDouble && $ch === '"') {
                        $inDouble = false;
                    }
                    continue;
                }

                if ($inBacktick) {
                    $buffer .= $ch;
                    if ($ch === '`') {
                        if ($next === '`') {
                            $buffer .= '`';
                            $i++;
                        } else {
                            $inBacktick = false;
                        }
                    }
                    continue;
                }

                // Di luar string dan komentar blok
                if ($ch === '#') {
                    break;
                }
                if ($ch === '-' && $next === '-') {
                    $third = $i + 2 < $len ? $line[$i + 2] : '';
                    if ($third === ' ' || $third === "\t" || $third === "\r" || $third === "\n" || $third === '') {
                        break;
                    }
                }
                if ($ch === '/' && $next === '*') {
                    $third = $i + 2 < $len ? $line[$i + 2] : '';
                    if ($third !== '!') {
                        $inBlockComment = true;
                        $i++;
                        continue;
                    }
                }

                if ($ch === "'") {
                    $inSingle = true;
                    $buffer .= $ch;
                } elseif ($ch === '"') {
                    $inDouble = true;
                    $buffer .= $ch;
                } elseif ($ch === '`') {
                    $inBacktick = true;
                    $buffer .= $ch;
                } elseif ($ch === ';') {
                    $stmt = trim($buffer);
                    $buffer = '';
                    if ($stmt !== '') {
                        $eksekusi($stmt);
                        $terjalankan++;
                    }
                } else {
                    $buffer .= $ch;
                }
            }

            // Pertahankan pemisah baris bila buffer sudah berisi konten agar token tidak menempel.
            if ($buffer !== '' && ! str_ends_with($buffer, "\n")) {
                $buffer .= "\n";
            }
        }

        $sisa = trim($buffer);
        if ($sisa !== '') {
            $eksekusi($sisa);
            $terjalankan++;
        }

        return $terjalankan;
    }

    /** @return string[] */
    private function daftarTabel(): array
    {
        $semua = collect(DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'))
            ->map(fn ($r) => array_values((array) $r)[0])
            ->all();

        return array_values(array_diff($semua, self::ABAIKAN));
    }
}
