<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class PengaturanSekolah extends Model
{
    protected $table = 'pengaturan_sekolah';

    public const SEMESTER = [
        'Ganjil' => 'Ganjil',
        'Genap' => 'Genap',
    ];

    protected $fillable = ['kunci', 'nilai'];

    private static ?array $cacheSemua = null;

    /**
     * Nama Fungsi: defaults
     * Algoritma: Mengembalikan nilai bawaan tahun ajaran (berdasarkan bulan berjalan), semester (Ganjil/Genap), kepala sekolah, NIP, dan kota surat.
     */
    public static function defaults(): array
    {
        $bln = (int) date('n');
        $thn = (int) date('Y');
        $ta = $bln >= 7 ? "{$thn}/" . ($thn + 1) : ($thn - 1) . "/{$thn}";
        $sem = $bln >= 7 ? 'Ganjil' : 'Genap';

        return [
            'tahun_ajaran' => $ta,
            'semester' => $sem,
            'nama_panitia' => 'Ketua Panitia Ujian',
            'nip_panitia' => '',
            'kepala_sekolah' => 'Kepala SMK Plus Al Hilal',
            'nip_kepala_sekolah' => '',
            'kota_surat' => 'Arjawinangun',
        ];
    }

    /**
     * Nama Fungsi: semua
     * Algoritma:
     * 1. Cek cache static per-request agar tidak men-query ulang tabel pengaturan.
     * 2. Verifikasi keberadaan tabel `pengaturan_sekolah` di dalam `try/catch` supaya aman bila migrasi belum dijalankan.
     * 3. Gabungkan nilai dari database di atas nilai bawaan `defaults()`.
     */
    public static function semua(): array
    {
        if (self::$cacheSemua !== null) {
            return self::$cacheSemua;
        }

        $hasil = self::defaults();

        try {
            if (Schema::hasTable('pengaturan_sekolah')) {
                $rows = self::query()->pluck('nilai', 'kunci')->all();
                foreach ($hasil as $k => $v) {
                    if (array_key_exists($k, $rows) && $rows[$k] !== null && $rows[$k] !== '') {
                        $hasil[$k] = $rows[$k];
                    }
                }
            }
        } catch (\Throwable) {
            // Kembalikan nilai default bila DB/tabel belum siap
        }

        return self::$cacheSemua = $hasil;
    }

    /**
     * Nama Fungsi: ambil
     * Algoritma: Mengambil satu kunci pengaturan dari `semua()` atau fallback ke `$default`.
     */
    public static function ambil(string $kunci, mixed $default = null): mixed
    {
        $semua = self::semua();

        return $semua[$kunci] ?? $default;
    }

    /**
     * Nama Fungsi: simpanBanyak
     * Algoritma:
     * 1. Iterasi pasangan `kunci => nilai`, lalu simpan lewat `updateOrCreate`.
     * 2. Kosongkan cache static `$cacheSemua` agar pembacaan berikutnya langsung memuat nilai baru.
     */
    public static function simpanBanyak(array $pasangan): void
    {
        foreach ($pasangan as $kunci => $nilai) {
            self::updateOrCreate(
                ['kunci' => $kunci],
                ['nilai' => $nilai === null ? '' : (string) $nilai]
            );
        }

        self::$cacheSemua = null;
    }

    /**
     * Nama Fungsi: labelDenganSemester
     * Algoritma:
     * 1. Jika judul paket sudah mengandung kata `Ganjil` atau `Genap`, ganti bagian tersebut dengan `$semester` aktif agar tidak ganda.
     * 2. Jika judul belum menyebut semester, sisipkan `$semester` setelah kata pertama/kode jenis atau di akhir sebelum tahun ajaran.
     */
    public static function labelDenganSemester(string $judul, string $semester): string
    {
        $judul = trim($judul);
        if ($judul === '') {
            return $semester;
        }

        if (preg_match('/\b(ganjil|genap)\b/i', $judul)) {
            return (string) preg_replace('/\b(ganjil|genap)\b/i', $semester, $judul, 1);
        }

        if (preg_match('/^(.*?)(\s+\d{4}\/\d{4}.*)$/', $judul, $m)) {
            return trim($m[1]) . ' ' . $semester . $m[2];
        }

        return $judul . ' ' . $semester;
    }

    /**
     * Nama Fungsi: labelPanitiaUjian
     * Algoritma:
     * 1. Gunakan semester dan tahun ajaran aktif dari `semua()` jika tidak diteruskan sebagai argumen.
     * 2. Susun inti label panitia sesuai jenis ujian (`PTS`/`PAS` digabung dengan semester, `Lainnya` memakai nama paket, atau jenis lain seperti `PAT`/`UH`).
     * 3. Gabungkan awalan `Panitia`, inti label, dan tahun ajaran tanpa menggandakan tahun ajaran jika sudah tercantum.
     */
    public static function labelPanitiaUjian(?string $jenis, ?string $semester = null, ?string $tahunAjaran = null, ?string $namaPaket = null): string
    {
        $cfg = self::semua();
        $semester ??= $cfg['semester'];
        $tahunAjaran ??= $cfg['tahun_ajaran'];

        $jenis = trim((string) $jenis);
        $namaPaket = trim((string) $namaPaket);

        if ($jenis !== '' && in_array($jenis, ['PTS', 'PAS'], true)) {
            $inti = "{$jenis} {$semester}";
        } elseif ($jenis === 'Lainnya' && $namaPaket !== '') {
            $tanpaTahun = trim((string) preg_replace('/\b\d{4}\/\d{4}\b/', '', $namaPaket));
            $inti = self::labelDenganSemester($tanpaTahun ?: $namaPaket, $semester);
        } elseif ($jenis !== '') {
            $inti = $jenis;
        } elseif ($namaPaket !== '') {
            $tanpaTahun = trim((string) preg_replace('/\b\d{4}\/\d{4}\b/', '', $namaPaket));
            $inti = self::labelDenganSemester($tanpaTahun ?: $namaPaket, $semester);
        } else {
            $inti = 'Ujian';
        }

        if ($tahunAjaran !== '' && ! str_contains($inti, $tahunAjaran)) {
            return trim("Panitia {$inti} {$tahunAjaran}");
        }

        return trim("Panitia {$inti}");
    }
}
