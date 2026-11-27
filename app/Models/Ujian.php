<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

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

    public function soal(): BelongsToMany
    {
        return $this->belongsToMany(Soal::class, 'ujian_soal')
            ->withPivot('urutan')
            ->orderBy('ujian_soal.urutan');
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
}

