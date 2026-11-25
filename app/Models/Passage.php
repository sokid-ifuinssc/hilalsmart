<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Passage extends Model
{
    protected $table = 'passages';

    protected $fillable = ['mapel_id', 'content'];

    public function mapel(): BelongsTo
    {
        return $this->belongsTo(Mapel::class);
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class, 'passage_id')->orderBy('id');
    }

    public function getCuplikanAttribute(): string
    {
        return mb_strimwidth(trim(preg_replace('/\s+/', ' ', (string) $this->content)), 0, 80, '…');
    }
}

