<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketUjian extends Model
{
    protected $table = 'paket_ujian';

    protected $fillable = ['nama', 'jenis', 'tahun_ajaran', 'istirahat', 'is_active', 'created_by'];

    protected function casts(): array
    {
        return [
            'istirahat' => 'array',
            'is_active' => 'boolean',
        ];
    }

    public function ujian(): HasMany
    {
        return $this->hasMany(Ujian::class, 'paket_ujian_id')->orderBy('waktu_mulai');
    }

    public function ruang(): HasMany
    {
        return $this->hasMany(RuangUjian::class, 'paket_ujian_id')->orderBy('nama');
    }

    public function pengawasJadwal(): HasMany
    {
        return $this->hasMany(PengawasJadwal::class, 'paket_ujian_id');
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getJenisLabelAttribute(): string
    {
        return Ujian::JENIS[$this->jenis] ?? $this->jenis;
    }

    /** Daftar tanggal (Y-m-d) pelaksanaan berdasarkan jadwal mapel. */
    public function tanggalPelaksanaan(): array
    {
        return $this->ujian->map(fn ($u) => $u->waktu_mulai->toDateString())->unique()->sort()->values()->all();
    }

    /**
     * Susun jadwal per tanggal: mapel terurut jam, dengan baris istirahat disisipkan
     * ketika jam istirahat jatuh di antara dua mapel.
     *
     * @return array<string, array<int, array>>  tanggal => baris [type, mulai, selesai, label, ujian?]
     */
    public function jadwalPerHari(?int $kelasId = null): array
    {
        $ujian = $this->ujian()->with(['mapel', 'kelas'])->get();
        if ($kelasId) {
            $ujian = $ujian->filter(fn ($u) => $u->kelas->contains('id', $kelasId))->values();
        }

        $hasil = [];
        foreach ($ujian->groupBy(fn ($u) => $u->waktu_mulai->toDateString())->sortKeys() as $tgl => $items) {
            $baris = [];
            foreach ($items as $u) {
                $baris[] = [
                    'type' => 'ujian',
                    'mulai' => $u->waktu_mulai->format('H:i'),
                    'selesai' => $u->waktu_selesai->format('H:i'),
                    'label' => $u->mapel?->nama ?? $u->judul,
                    'ujian' => $u,
                ];
            }
            foreach ((array) $this->istirahat as $ist) {
                if (empty($ist['mulai']) || empty($ist['selesai'])) {
                    continue;
                }
                $baris[] = [
                    'type' => 'istirahat',
                    'mulai' => $ist['mulai'],
                    'selesai' => $ist['selesai'],
                    'label' => $ist['label'] ?: 'Istirahat',
                    'ujian' => null,
                ];
            }
            usort($baris, fn ($a, $b) => strcmp($a['mulai'], $b['mulai']));
            // Istirahat hanya relevan bila ada mapel sebelum & sesudahnya.
            $adaUjian = fn ($arr) => collect($arr)->contains('type', 'ujian');
            while ($baris && $baris[0]['type'] === 'istirahat') {
                array_shift($baris);
            }
            while ($baris && end($baris)['type'] === 'istirahat') {
                array_pop($baris);
            }
            $hasil[$tgl] = $adaUjian($baris) ? $baris : [];
        }

        return $hasil;
    }
}
