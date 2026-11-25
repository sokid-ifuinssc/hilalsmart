<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Soal extends Model
{
    protected $table = 'soal';

    protected $fillable = [
        'mapel_id', 'created_by', 'tipe', 'pertanyaan',
        'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e',
        'kunci', 'kata_kunci', 'bobot',
        'image_path', 'video_url', 'passage_id',
    ];

    public const HURUF = ['A', 'B', 'C', 'D', 'E'];

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function passage(): BelongsTo
    {
        return $this->belongsTo(Passage::class, 'passage_id');
    }

    public function ujian(): BelongsToMany
    {
        return $this->belongsToMany(Ujian::class, 'ujian_soal');
    }

    public function scopeDapatDikelola(Builder $q, User $user): Builder
    {
        $ids = $user->mapelIdsKelola();

        return $ids === null ? $q : $q->whereIn('soal.mapel_id', $ids);
    }

    public function isPg(): bool
    {
        return $this->tipe === 'pg';
    }

    /** Opsi jawaban PG yang terisi dalam bentuk ['A' => '...', ...]. */
    public function opsi(): array
    {
        $all = [
            'A' => $this->opsi_a, 'B' => $this->opsi_b, 'C' => $this->opsi_c,
            'D' => $this->opsi_d, 'E' => $this->opsi_e,
        ];

        return array_filter($all, fn ($v) => $v !== null && trim((string) $v) !== '');
    }

    /** Daftar kata kunci essay yang sudah dinormalisasi. */
    public function daftarKataKunci(): array
    {
        return collect(preg_split('/[,;\n]+/', (string) $this->kata_kunci))
            ->map(fn ($k) => trim(mb_strtolower($k)))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function getTipeLabelAttribute(): string
    {
        return $this->tipe === 'pg' ? 'Pilihan Ganda' : 'Essay';
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->image_path ? asset('storage/' . ltrim($this->image_path, '/')) : null;
    }

    /** Ekstrak YouTube embed URL jika video_url berisi link YouTube. */
    public function getYoutubeEmbedUrlAttribute(): ?string
    {
        $url = trim((string) $this->video_url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~i', $url, $m)) {
            return 'https://www.youtube.com/embed/' . $m[1];
        }

        return null;
    }
}
