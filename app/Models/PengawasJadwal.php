<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengawasJadwal extends Model
{
    protected $table = 'pengawas_jadwal';

    public const STATUS = ['belum' => 'Belum Absen', 'hadir' => 'Hadir', 'tidak_hadir' => 'Tidak Hadir'];

    protected $fillable = [
        'paket_ujian_id', 'ruang_ujian_id', 'tanggal', 'pengawas_id',
        'pengawas_semula_id', 'status', 'absen_at', 'catatan',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date', 'absen_at' => 'datetime'];
    }

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketUjian::class, 'paket_ujian_id');
    }

    public function ruang(): BelongsTo
    {
        return $this->belongsTo(RuangUjian::class, 'ruang_ujian_id');
    }

    public function pengawas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengawas_id');
    }

    public function pengawasSemula(): BelongsTo
    {
        return $this->belongsTo(User::class, 'pengawas_semula_id');
    }
}
