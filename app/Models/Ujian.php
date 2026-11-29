<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class Ujian extends Model
{
    protected $table = 'ujian';

    public const JENIS = [
        'UH' => 'Ulangan Harian',
        'PTS' => 'Penilaian Tengah Semester',
        'PAS' => 'Penilaian Akhir Semester',
        'PAT' => 'Penilaian Akhir Tahun',
        'Tryout' => 'Tryout',
        'Remedial' => 'Remedial',
        'Lainnya' => 'Lainnya',
    ];

    /** Jenis ujian resmi yang jadwal dan pengaturannya dikelola Admin/Panitia. */
    public const JENIS_PANITIA = ['PTS', 'PAS', 'PAT'];

    protected $fillable = [
        'kode', 'judul', 'mapel_id', 'paket_ujian_id', 'created_by', 'jenis', 'durasi',
        'waktu_mulai', 'waktu_selesai', 'kkm', 'is_active', 'acak_soal', 'acak_opsi',
        'tampilkan_nilai', 'max_pelanggaran', 'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_selesai' => 'datetime',
            'is_active' => 'boolean',
            'acak_soal' => 'boolean',
            'acak_opsi' => 'boolean',
            'tampilkan_nilai' => 'boolean',
        ];
    }

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketUjian::class, 'paket_ujian_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'ujian_kelas');
    }

    public function eskul(): BelongsToMany
    {
        return $this->belongsToMany(Eskul::class, 'ujian_eskul');
    }

    public function siswaPeserta(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ujian_siswa')
            ->orderBy('users.kelas_id')
            ->orderBy('users.name');
    }

    private static ?bool $cachePunyaKolomHalaman = null;
    private static ?bool $cachePunyaTabelEskul = null;
    private static ?bool $cachePunyaTabelUjianSiswa = null;

    /**
     * Nama Fungsi: punyaTabelEskul
     * Algoritma: Cek ketersediaan tabel `eskul`, `eskul_siswa`, dan `ujian_eskul` (di-cache per request).
     */
    public static function punyaTabelEskul(): bool
    {
        if (self::$cachePunyaTabelEskul !== null) {
            return self::$cachePunyaTabelEskul;
        }

        try {
            return self::$cachePunyaTabelEskul = Schema::hasTable('eskul')
                && Schema::hasTable('eskul_siswa')
                && Schema::hasTable('ujian_eskul');
        } catch (\Throwable) {
            return self::$cachePunyaTabelEskul = false;
        }
    }

    /**
     * Nama Fungsi: punyaTabelUjianSiswa
     * Algoritma: Cek ketersediaan tabel `ujian_siswa` (di-cache per request).
     */
    public static function punyaTabelUjianSiswa(): bool
    {
        if (self::$cachePunyaTabelUjianSiswa !== null) {
            return self::$cachePunyaTabelUjianSiswa;
        }

        try {
            return self::$cachePunyaTabelUjianSiswa = Schema::hasTable('ujian_siswa');
        } catch (\Throwable) {
            return self::$cachePunyaTabelUjianSiswa = false;
        }
    }

    /**
     * Nama Fungsi: punyaKolomHalaman
     * Algoritma: Cek ketersediaan kolom `halaman` pada tabel `ujian_soal` (di-cache per request) agar aman bila migrasi belum dijalankan.
     */
    public static function punyaKolomHalaman(): bool
    {
        if (self::$cachePunyaKolomHalaman !== null) {
            return self::$cachePunyaKolomHalaman;
        }

        try {
            return self::$cachePunyaKolomHalaman = Schema::hasColumn('ujian_soal', 'halaman');
        } catch (\Throwable) {
            return self::$cachePunyaKolomHalaman = false;
        }
    }

    public function soal(): BelongsToMany
    {
        $pivotCols = self::punyaKolomHalaman() ? ['urutan', 'halaman'] : ['urutan'];

        return $this->belongsToMany(Soal::class, 'ujian_soal')
            ->withPivot($pivotCols)
            ->orderBy('ujian_soal.urutan')
            ->orderBy('ujian_soal.id');
    }

    public function peserta(): HasMany
    {
        return $this->hasMany(UjianPeserta::class);
    }

    public function scopeDapatDikelola(Builder $q, User $user): Builder
    {
        $ids = $user->mapelIdsKelola();

        return $ids === null ? $q : $q->whereIn('ujian.mapel_id', $ids);
    }

    /** Ujian yang ditujukan untuk kelas tertentu dan sedang diaktifkan. */
    public function scopeUntukKelas(Builder $q, ?int $kelasId): Builder
    {
        $q->where('is_active', true);

        if ($kelasId === null && auth()->check() && auth()->user()->isRealSuperadmin()) {
            return $q;
        }

        return $q->whereHas('kelas', fn ($k) => $k->where('kelas.id', $kelasId));
    }

    /**
     * Nama Fungsi: scopeTerjadwalUntukSiswa
     * Algoritma:
     * 1. Untuk Superadmin asli tanpa kelas terikat, tampilkan seluruh ujian.
     * 2. Selain itu, saring ujian yang menargetkan `$user` via `ujian_kelas`, `ujian_siswa`, atau `ujian_eskul -> eskul_siswa` tanpa membatasi `is_active` agar tetap terlihat di Jadwal Ujian siswa.
     */
    public function scopeTerjadwalUntukSiswa(Builder $q, User $user): Builder
    {
        if ($user->isRealSuperadmin() && $user->kelas_id === null) {
            return $q;
        }

        $punyaEskul = self::punyaTabelEskul();
        $punyaSiswa = self::punyaTabelUjianSiswa();

        return $q->where(function (Builder $w) use ($user, $punyaEskul, $punyaSiswa) {
            if ($user->kelas_id) {
                $w->whereHas('kelas', fn ($k) => $k->where('kelas.id', $user->kelas_id));
            } else {
                $w->whereRaw('1 = 0');
            }

            if ($punyaSiswa) {
                $w->orWhereHas('siswaPeserta', fn ($s) => $s->where('users.id', $user->id));
            }

            if ($punyaEskul) {
                $w->orWhereHas('eskul.siswa', fn ($s) => $s->where('users.id', $user->id));
            }
        });
    }

    /**
     * Nama Fungsi: scopeUntukSiswa
     * Algoritma: Batasi `terjadwalUntukSiswa()` hanya untuk ujian yang sudah diaktifkan (`is_active = true`).
     */
    public function scopeUntukSiswa(Builder $q, User $user): Builder
    {
        return $q->where('is_active', true)->terjadwalUntukSiswa($user);
    }

    /**
     * Nama Fungsi: bolehDiikutiOleh
     * Algoritma: Cek apakah `$user` boleh mengikuti ujian melalui kelas (`ujian_kelas`), peserta perorangan (`ujian_siswa`), atau anggota eskul (`ujian_eskul`).
     */
    public function bolehDiikutiOleh(User $user): bool
    {
        if ($user->isRealSuperadmin()) {
            return true;
        }

        if ($user->kelas_id && $this->kelas()->where('kelas.id', $user->kelas_id)->exists()) {
            return true;
        }

        if (self::punyaTabelUjianSiswa() && $this->siswaPeserta()->where('users.id', $user->id)->exists()) {
            return true;
        }

        if (self::punyaTabelEskul() && $this->eskul()->whereHas('siswa', fn ($s) => $s->where('users.id', $user->id))->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Nama Fungsi: punyaTargetPeserta
     * Algoritma: Mengembalikan `true` jika ujian memiliki minimal 1 kelas tujuan, 1 eskul peserta, atau 1 siswa perorangan.
     */
    public function punyaTargetPeserta(): bool
    {
        if ($this->kelas()->exists()) {
            return true;
        }

        if (self::punyaTabelEskul() && $this->eskul()->exists()) {
            return true;
        }

        if (self::punyaTabelUjianSiswa() && $this->siswaPeserta()->exists()) {
            return true;
        }

        return false;
    }

    /**
     * Nama Fungsi: kelasEfektif
     * Algoritma:
     * 1. Kumpulkan seluruh kelas yang tertaut langsung di `ujian_kelas`.
     * 2. Tambahkan kelas asal milik siswa di `ujian_siswa` dan anggota eskul di `ujian_eskul` agar jadwal ujian eskul/perorangan tetap tampil menyatu pada tabel matriks jadwal sekolah.
     */
    public function kelasEfektif(): Collection
    {
        $semua = $this->kelas->values();

        if (self::punyaTabelUjianSiswa()) {
            $siswa = $this->relationLoaded('siswaPeserta') ? $this->siswaPeserta : $this->siswaPeserta()->with('kelas.jurusan')->get();
            foreach ($siswa as $s) {
                if ($s->kelas) {
                    $semua->push($s->kelas);
                }
            }
        }

        if (self::punyaTabelEskul()) {
            $eskul = $this->relationLoaded('eskul') ? $this->eskul : $this->eskul()->with('siswa.kelas.jurusan')->get();
            foreach ($eskul as $e) {
                foreach ($e->siswa as $s) {
                    if ($s->kelas) {
                        $semua->push($s->kelas);
                    }
                }
            }
        }

        return $semua->unique('id')->values();
    }

    /**
     * Nama Fungsi: diikutiOlehKelompok
     * Algoritma:
     * 1. Cek apakah ujian menargetkan salah satu kelas di `$kelasIds` via relasi `kelas`.
     * 2. Jika tabel tersedia, cek juga apakah salah satu siswa di `$siswaIds` terdaftar sebagai peserta perorangan atau anggota eskul ujian ini.
     */
    public function diikutiOlehKelompok(Collection $siswaIds, Collection $kelasIds): bool
    {
        if ($kelasIds->isNotEmpty() && $this->kelas->pluck('id')->intersect($kelasIds)->isNotEmpty()) {
            return true;
        }

        if ($siswaIds->isEmpty()) {
            return false;
        }

        if (self::punyaTabelUjianSiswa() && $this->siswaPeserta->pluck('id')->intersect($siswaIds)->isNotEmpty()) {
            return true;
        }

        if (self::punyaTabelEskul()) {
            $eskulSiswaIds = $this->eskul->flatMap(fn ($es) => $es->siswa->pluck('id'));
            if ($eskulSiswaIds->intersect($siswaIds)->isNotEmpty()) {
                return true;
            }
        }

        return false;
    }

    public function getJenisLabelAttribute(): string
    {
        return self::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Status jadwal: belum, berlangsung, selesai, nonaktif. */
    public function getStatusJadwalAttribute(): string
    {
        if (! $this->is_active) {
            return 'nonaktif';
        }
        $now = now();
        if ($now->lt($this->waktu_mulai)) {
            return 'belum';
        }
        if ($now->gt($this->waktu_selesai)) {
            return 'selesai';
        }

        return 'berlangsung';
    }

    public function bisaDikerjakan(): bool
    {
        return $this->status_jadwal === 'berlangsung';
    }

    /**
     * Nama Fungsi: dikelolaPanitia
     * Algoritma:
     * 1. Cek apakah ujian terhubung ke paket ujian panitia (`paket_ujian_id !== null`).
     * 2. Atau cek apakah jenis ujian termasuk kategori resmi panitia (`PTS`, `PAS`, `PAT`).
     */
    public function dikelolaPanitia(): bool
    {
        return $this->paket_ujian_id !== null
            || in_array($this->jenis, self::JENIS_PANITIA, true);
    }

    /**
     * Nama Fungsi: dibuatOlehAdmin
     * Algoritma:
     * 1. Ambil data pembuat ujian dari relasi `pembuat` yang sudah dimuat atau query langsung.
     * 2. Jika pembuat tidak ada atau sama dengan `$kecualiUser`, kembalikan `false`.
     * 3. Kembalikan `true` bila pembuat berstatus Superadmin atau memiliki hak Admin.
     */
    public function dibuatOlehAdmin(?User $kecualiUser = null): bool
    {
        $pembuat = $this->relationLoaded('pembuat') ? $this->pembuat : $this->pembuat()->first();

        if (! $pembuat || ($kecualiUser !== null && (int) $pembuat->id === (int) $kecualiUser->id)) {
            return false;
        }

        return $pembuat->role === User::ROLE_SUPERADMIN || (bool) $pembuat->is_admin;
    }

    /**
     * Nama Fungsi: bolehDiaturOleh
     * Algoritma:
     * 1. Jika pengguna adalah Admin/Superadmin, selalu izinkan mengatur ujian.
     * 2. Jika ujian termasuk ujian panitia atau dibuat oleh Admin/Superadmin, tolak pengaturan oleh Guru biasa.
     * 3. Selain itu, izinkan Guru mengatur ujian mandiri miliknya.
     */
    public function bolehDiaturOleh(User $user): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        if ($this->dikelolaPanitia() || $this->dibuatOlehAdmin($user)) {
            return false;
        }

        return true;
    }

    /**
     * Nama Fungsi: jenisTersediaUntuk
     * Algoritma:
     * 1. Untuk Admin/Superadmin, kembalikan seluruh pilihan `JENIS`.
     * 2. Untuk Guru non-admin, saring keluar jenis ujian resmi panitia (`PTS`, `PAS`, `PAT`).
     */
    public static function jenisTersediaUntuk(User $user): array
    {
        if ($user->isAdmin()) {
            return self::JENIS;
        }

        return array_diff_key(self::JENIS, array_flip(self::JENIS_PANITIA));
    }

    /**
     * Nama Fungsi: kelompokkanHalaman
     * Algoritma:
     * 1. Iterasi koleksi soal secara berurutan (`0..N-1`).
     * 2. Jika soal memiliki grup `halaman` yang sama secara berurutan dengan halaman aktif, gabungkan dalam satu halaman.
     * 3. Soal tanpa grup atau dengan grup berbeda membuka halaman baru; kembalikan `halaman` dan peta `soal_ke_halaman`.
     */
    public static function kelompokkanHalaman(Collection $soalList): array
    {
        $pages = [];
        $map = [];
        $punyaKolom = self::punyaKolomHalaman();
        $grupSebelumnya = null;

        foreach ($soalList->values() as $idx => $s) {
            $grup = $punyaKolom ? ($s->pivot?->halaman ?? null) : null;
            $grupId = $grup !== null ? (int) $grup : null;

            $gabungKeSebelumnya = $grupId !== null
                && $grupSebelumnya !== null
                && $grupId === $grupSebelumnya
                && ! empty($pages);

            if (! $gabungKeSebelumnya) {
                $pages[] = ['grup' => $grupId, 'items' => []];
            }

            $pageIdx = count($pages) - 1;
            $pages[$pageIdx]['items'][] = [
                'idx' => $idx,
                'nomor' => $idx + 1,
                'soal' => $s,
            ];
            $map[$idx] = $pageIdx;
            $grupSebelumnya = $grupId;
        }

        return [
            'halaman' => $pages,
            'soal_ke_halaman' => $map,
        ];
    }

    /**
     * Nama Fungsi: acakDenganGrupHalaman
     * Algoritma:
     * 1. Kelompokkan soal ke blok halaman via `kelompokkanHalaman()`.
     * 2. Acak urutan antar blok halaman sehingga soal yang digabung dalam 1 halaman tetap berdampingan.
     * 3. Kembalikan array ID soal yang sudah diratakan.
     */
    public static function acakDenganGrupHalaman(Collection $soalList): array
    {
        $halaman = self::kelompokkanHalaman($soalList)['halaman'];
        shuffle($halaman);

        $ids = [];
        foreach ($halaman as $blok) {
            foreach ($blok['items'] as $it) {
                $ids[] = (int) $it['soal']->id;
            }
        }

        return $ids;
    }
}

