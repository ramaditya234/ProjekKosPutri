<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Kamar extends Model
{
    use HasFactory;

    protected $table = 'kamar';

    protected $fillable = ['kelas_id', 'kode', 'fasilitas', 'skema_listrik', 'aktif'];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function kelasKamar(): BelongsTo
    {
        return $this->belongsTo(KelasKamar::class, 'kelas_id');
    }

    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'kamar_id');
    }

    public function penyewaanAktif(): HasOne
    {
        return $this->hasOne(Penyewaan::class, 'kamar_id')
            ->where('status', 'aktif');
    }

    public function scopeTersedia(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->whereDoesntHave('penyewaan', fn (Builder $q) => $q->where('status', 'aktif'));
    }

    public function scopeTerisi(Builder $query): Builder
    {
        return $query->where('aktif', true)
            ->whereHas('penyewaan', fn (Builder $q) => $q->where('status', 'aktif'));
    }

    public function getStatusKetersediaanAttribute(): string
    {
        if (! $this->aktif) {
            return 'nonaktif';
        }

        if ($this->relationLoaded('penyewaanAktif')) {
            return $this->penyewaanAktif !== null ? 'terisi' : 'tersedia';
        }

        if (array_key_exists('penyewaan_aktif_exists', $this->attributes)) {
            return $this->attributes['penyewaan_aktif_exists'] ? 'terisi' : 'tersedia';
        }

        return $this->penyewaanAktif()->exists() ? 'terisi' : 'tersedia';
    }
}