<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Mapel extends Model
{
    protected $table = 'mapel';

    protected $fillable = ['kode', 'nama', 'jurusan_id', 'eskul_id', 'deskripsi'];

    private static ?bool $cachePunyaKolomEskul = null;

    /**
     * Nama Fungsi: punyaKolomEskul
     * Algoritma: Cek ketersediaan kolom `eskul_id` pada tabel `mapel` agar aman sebelum migrasi dijalankan.
     */
    public static function punyaKolomEskul(): bool
    {
        if (self::$cachePunyaKolomEskul !== null) {
            return self::$cachePunyaKolomEskul;
        }

        try {
            return self::$cachePunyaKolomEskul = Schema::hasColumn('mapel', 'eskul_id');
        } catch (\Throwable) {
            return self::$cachePunyaKolomEskul = false;
        }
    }

    public function jurusan(): BelongsTo
    {
        return $this->belongsTo(Jurusan::class);
    }

    public function eskul(): BelongsTo
    {
        return $this->belongsTo(Eskul::class);
    }

    /** Sebuah mapel dapat berlaku di beberapa jurusan sekaligus (misal Matematika X untuk TKJ, AKL, TO). */
    public function jurusanList(): BelongsToMany
    {
        return $this->belongsToMany(Jurusan::class, 'mapel_jurusan')->orderBy('jurusan.kode');
    }

    /** Sebuah mapel dapat ditugaskan ke kelas-kelas tertentu (misal X TKJ 1, X AKL 1, X TO 1). */
    public function kelas(): BelongsToMany
    {
        return $this->belongsToMany(Kelas::class, 'mapel_kelas')->orderBy('kelas.tingkat')->orderBy('kelas.nama');
    }

    public function guru(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'mapel_guru')->orderBy('users.name');
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class);
    }

    public function passages(): HasMany
    {
        return $this->hasMany(Passage::class);
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class);
    }

    /** Batasi mapel sesuai hak akses user (admin: semua, guru: yang ditugaskan). */
    public function scopeDapatDikelola(Builder $q, User $user): Builder
    {
        $ids = $user->mapelIdsKelola();

        return $ids === null ? $q : $q->whereIn('mapel.id', $ids);
    }

    /**
     * Filter mapel yang diajarkan pada suatu jurusan (termasuk mapel multi-jurusan & mapel umum).
     */
    public function scopeUntukJurusan(Builder $q, int $jurusanId, bool $sertakanUmum = true): Builder
    {
        return $q->where(function (Builder $w) use ($jurusanId, $sertakanUmum) {
            $w->where('mapel.jurusan_id', $jurusanId)
                ->orWhereHas('jurusanList', fn ($j) => $j->where('jurusan.id', $jurusanId))
                ->orWhereHas('kelas', fn ($k) => $k->where('kelas.jurusan_id', $jurusanId));

            if ($sertakanUmum) {
                $w->orWhere(function (Builder $u) {
                    $u->whereNull('mapel.jurusan_id')
                        ->whereDoesntHave('jurusanList')
                        ->whereDoesntHave('kelas');
                });
            }
        });
    }

    /**
     * Filter mapel yang diajarkan pada suatu kelas (misal X TKJ 1):
     * mencakup mapel yang dipasang langsung ke kelas tersebut, mapel milik jurusan kelas tersebut
     * (baik tunggal maupun gabungan seperti TKJ+AKL+TO), mapel yang ujiannya ditujukan ke kelas tersebut,
     * serta mapel Muatan Umum (yang berlaku untuk semua jurusan/kelas).
     */
    public function scopeUntukKelas(Builder $q, Kelas $kelas): Builder
    {
        return $q->where(function (Builder $w) use ($kelas) {
            $w->whereHas('kelas', fn ($k) => $k->where('kelas.id', $kelas->id))
                ->orWhereHas('ujian.kelas', fn ($k) => $k->where('kelas.id', $kelas->id));

            if ($kelas->jurusan_id) {
                $w->orWhere(function (Builder $j) use ($kelas) {
                    $j->where(function (Builder $jm) use ($kelas) {
                        $jm->where('mapel.jurusan_id', $kelas->jurusan_id)
                            ->orWhereHas('jurusanList', fn ($jl) => $jl->where('jurusan.id', $kelas->jurusan_id));
                    })->where(function (Builder $km) use ($kelas) {
                        $km->whereDoesntHave('kelas')
                            ->orWhereHas('kelas', fn ($kl) => $kl->where('kelas.id', $kelas->id));
                    });
                });
            }

            // Mapel umum (tidak dikhususkan ke jurusan/kelas tertentu) masuk ke semua kelas
            $w->orWhere(function (Builder $u) {
                $u->whereNull('mapel.jurusan_id')
                    ->whereDoesntHave('jurusanList')
                    ->whereDoesntHave('kelas');
            });
        });
    }

    /** Daftar kode jurusan gabungan untuk tampilan badge/label. */
    public function getDaftarKodeJurusanAttribute(): array
    {
        $kodes = $this->relationLoaded('jurusanList')
            ? $this->jurusanList->pluck('kode')->all()
            : $this->jurusanList()->pluck('jurusan.kode')->all();

        if ($this->jurusan && ! in_array($this->jurusan->kode, $kodes, true)) {
            array_unshift($kodes, $this->jurusan->kode);
        }

        return array_values(array_unique($kodes));
    }

    public function getJurusanLabelAttribute(): string
    {
        $kodes = $this->daftar_kode_jurusan;

        return ! empty($kodes) ? implode(', ', $kodes) : 'Umum';
    }
}
