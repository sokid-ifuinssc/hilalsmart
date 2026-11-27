<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotifikasiSistem extends Model
{
    protected $table = 'notifikasi_sistem';

    public const KATEGORI = [
        'perubahan' => 'Perubahan Sistem',
        'pengawasan' => 'Pengawasan',
        'ujian' => 'Aktivitas Ujian',
        'keamanan' => 'Keamanan',
    ];

    protected $fillable = [
        'target_role', 'target_user_id', 'aktor_id', 'aktor_nama',
        'judul', 'pesan', 'tipe', 'kategori', 'url',
        'log_keamanan_id', 'dibaca_oleh',
    ];

    protected function casts(): array
    {
        return [
            'dibaca_oleh' => 'array',
        ];
    }

    /**
     * Nama Fungsi: aktor
     * Algoritma: Mengembalikan pengguna yang memicu notifikasi.
     */
    public function aktor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aktor_id');
    }

    /**
     * Nama Fungsi: logKeamanan
     * Algoritma: Mengembalikan entri log keamanan terkait apabila tersedia.
     */
    public function logKeamanan(): BelongsTo
    {
        return $this->belongsTo(LogKeamanan::class, 'log_keamanan_id');
    }

    /**
     * Nama Fungsi: scopeUntukPengguna
     * Algoritma:
     * 1. Mencocokkan notifikasi personal (`target_user_id` = ID pengguna).
     * 2. Mencocokkan notifikasi global (`target_role` = `'all'`).
     * 3. Jika pengguna berperan Admin/Superadmin, ikut sertakan notifikasi dengan `target_role` = `'admin'`.
     */
    public function scopeUntukPengguna(Builder $q, User $user): Builder
    {
        return $q->where(function (Builder $w) use ($user) {
            $w->where('target_user_id', $user->id)
                ->orWhere('target_role', 'all');

            if ($user->isAdmin()) {
                $w->orWhere('target_role', 'admin');
            }
        });
    }

    /**
     * Nama Fungsi: sudahDibacaOleh
     * Algoritma: Mengecek apakah ID pengguna sudah tercatat di dalam array JSON `dibaca_oleh`.
     */
    public function sudahDibacaOleh(int $userId): bool
    {
        return in_array($userId, array_map('intval', (array) ($this->dibaca_oleh ?? [])), true);
    }

    /**
     * Nama Fungsi: tandaiDibacaOleh
     * Algoritma:
     * 1. Normalisasi array `dibaca_oleh` menjadi daftar integer.
     * 2. Jika ID pengguna belum ada, tambahkan dan simpan pembaruan ke database.
     */
    public function tandaiDibacaOleh(int $userId): void
    {
        $daftar = array_values(array_unique(array_map('intval', (array) ($this->dibaca_oleh ?? []))));
        if (! in_array($userId, $daftar, true)) {
            $daftar[] = $userId;
            $this->update(['dibaca_oleh' => $daftar]);
        }
    }
}
