<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RuangUjian extends Model
{
    protected $table = 'ruang_ujian';

    protected $fillable = ['paket_ujian_id', 'nama', 'kapasitas'];

    public function paket(): BelongsTo
    {
        return $this->belongsTo(PaketUjian::class, 'paket_ujian_id');
    }

    public function siswa(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'ruang_ujian_siswa', 'ruang_ujian_id', 'user_id')
            ->withPivot('no_kursi')
            ->orderBy('users.name');
    }

    public function pengawasJadwal(): HasMany
    {
        return $this->hasMany(PengawasJadwal::class, 'ruang_ujian_id');
    }
}
