<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Schema;

class KehadiranUjian extends Model
{
    protected $table = 'kehadiran_ujian';

    public const STATUS = [
        'hadir' => 'Hadir',
        'sakit' => 'Sakit',
        'izin' => 'Izin',
        'alfa' => 'Alfa',
    ];

    protected $fillable = [
        'paket_ujian_id', 'ruang_ujian_id', 'ujian_id', 'user_id',
        'tanggal', 'status', 'catatan', 'dicatat_oleh',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
        ];
    }

    private static ?bool $cachePunyaTabel = null;

    /**
     * Nama Fungsi: punyaTabel
     * Algoritma: Cek keberadaan tabel `kehadiran_ujian` dengan cache per-request agar aman bila migrasi belum dijalankan.
     */
    public static function punyaTabel(): bool
    {
        if (self::$cachePunyaTabel !== null) {
            return self::$cachePunyaTabel;
        }

        try {
            return self::$cachePunyaTabel = Schema::hasTable('kehadiran_ujian');
        } catch (\Throwable) {
            return self::$cachePunyaTabel = false;
        }
    }

    public function ujian(): BelongsTo
    {
        return $this->belongsTo(Ujian::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(RuangUjian::class, 'ruang_ujian_id');
    }

    public function pencatat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dicatat_oleh');
    }
}
