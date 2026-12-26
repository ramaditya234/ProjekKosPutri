<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Carbon\Carbon;

class Penyewaan extends Model
{
    use HasFactory;

    protected $table = 'penyewaan';

    protected $fillable = [
        'penghuni_id',
        'kamar_id',
        'mulai',
        'selesai',
        'masa_sewa',
        'tarif',
        'biaya_tambahan',
        'status',
    ];

    protected $casts = [
        'mulai' => 'date',
        'selesai' => 'date',
        'masa_sewa' => 'integer',
        'tarif' => 'decimal:2',
        'biaya_tambahan' => 'decimal:2',
    ];

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 'aktif');
    }

    public function penghuni(): BelongsTo
    {
        return $this->belongsTo(Penghuni::class, 'penghuni_id');
    }

    public function kamar(): BelongsTo
    {
        return $this->belongsTo(Kamar::class, 'kamar_id');
    }

    public function tagihan(): HasMany
    {
        return $this->hasMany(Tagihan::class, 'penyewaan_id');
    }

    /**
     * Hitung rentang siklus berjalan berdasarkan tanggal mulai asli (WIB)
     * agar tidak bergeser saat melewati Februari/bulan 30 hari.
     *
     * @return array{mulai: Carbon, akhir: Carbon, belum_mulai: bool}
     */
    public function siklusBerjalan(?Carbon $acuan = null): array
    {
        $hariIni = ($acuan ? $acuan->copy()->setTimezone('Asia/Jakarta') : Carbon::today('Asia/Jakarta'))->startOfDay();
        $mulai = Carbon::parse($this->mulai->toDateString(), 'Asia/Jakarta')->startOfDay();
        $siklus = max(1, (int) $this->masa_sewa);

        if ($mulai->greaterThan($hariIni)) {
            return [
                'mulai' => $mulai,
                'akhir' => $mulai->copy()->addMonthsNoOverflow($siklus),
                'belum_mulai' => true,
            ];
        }

        $langkah = $siklus;
        $akhir = $mulai->copy()->addMonthsNoOverflow($langkah);

        while ($akhir->lessThan($hariIni)) {
            $langkah += $siklus;
            $akhir = $mulai->copy()->addMonthsNoOverflow($langkah);
        }

        $mulaiSiklus = $langkah === $siklus
            ? $mulai->copy()
            : $mulai->copy()->addMonthsNoOverflow($langkah - $siklus);

        return [
            'mulai' => $mulaiSiklus,
            'akhir' => $akhir,
            'belum_mulai' => false,
        ];
    }

    public function segeraJatuhTempo(?Carbon $acuan = null, int $hari = 7): bool
    {
        if ($this->status !== 'aktif') {
            return false;
        }

        $hariIni = ($acuan ? $acuan->copy()->setTimezone('Asia/Jakarta') : Carbon::today('Asia/Jakarta'))->startOfDay();
        $siklus = $this->siklusBerjalan($hariIni);

        return ! $siklus['belum_mulai']
            && $siklus['akhir']->lessThanOrEqualTo($hariIni->copy()->addDays($hari));
    }
}