<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Eskul extends Model
{
    protected $table = 'eskul';

    protected $fillable = ['kode', 'nama', 'pembina_id', 'keterangan', 'is_active'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    private static ?bool $cachePunyaTabel = null;

    /**
     * Nama Fungsi: punyaTabel
     * Algoritma: Cek ketersediaan tabel `eskul` dan `eskul_siswa` (di-cache per request) agar aman bila migrasi belum dijalankan.
     */
    public static function punyaTabel(): bool
    {
        if (self::$cachePunyaTabel !== null) {
            return self::$cachePunyaTabel;
        }

        try {
            return self::$cachePunyaTabel = Schema::hasTable('eskul') && Schema::hasTable('eskul_siswa');
        } catch (\Throwable) {
            return self::$cachePunyaTabel = false;
        }
    }

    public function pembina(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pembina_id');
    }

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'eskul_siswa')
            ->orderBy('users.kelas_id')
            ->orderBy('users.name');
    }

    public function ujian(): BelongsToMany
    {
        return $this->belongsToMany(Ujian::class, 'ujian_eskul');
    }

    public function mapel(): HasMany
    {
        return $this->hasMany(Mapel::class);
    }
}
