<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BeritaAcara extends Model
{
    protected $table = 'berita_acara';

    protected $fillable = [
        'paket_ujian_id', 'ruang_ujian_id', 'tanggal', 'jumlah_tidak_hadir',
        'nama_tidak_hadir', 'catatan', 'dibuat_oleh',
    ];

    protected function casts(): array
    {
        return ['tanggal' => 'date'];
    }
}
