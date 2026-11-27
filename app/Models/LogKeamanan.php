<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogKeamanan extends Model
{
    protected $table = 'log_keamanan';

    public $timestamps = false;

    public const KATEGORI = [
        'autentikasi' => 'Autentikasi',
        'perubahan_data' => 'Perubahan Data',
        'ujian' => 'Aktivitas Ujian',
        'pengawasan' => 'Pengawasan',
        'keamanan' => 'Keamanan & Peringatan',
        'navigasi' => 'Akses Halaman',
    ];

    public const LEVEL = [
        'info' => 'Info',
        'peringatan' => 'Peringatan',
        'bahaya' => 'Bahaya',
    ];

    protected $fillable = [
        'user_id', 'username', 'nama_pengguna', 'role', 'impersonator_id',
        'aksi', 'kategori', 'level', 'deskripsi',
        'method', 'url', 'route_name', 'status_code',
        'ip_address', 'isp', 'as_org', 'lokasi', 'negara_kode', 'is_proxy',
        'perangkat', 'sistem_operasi', 'browser', 'user_agent', 'referer',
        'metadata', 'created_at',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'is_proxy' => 'boolean',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Nama Fungsi: user
     * Algoritma: Mengembalikan relasi pemilik aktivitas pada tabel `users`.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Nama Fungsi: impersonator
     * Algoritma: Mengembalikan relasi Superadmin asli apabila akses dilakukan lewat fitur "Masuk Sebagai".
     */
    public function impersonator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'impersonator_id');
    }
}
