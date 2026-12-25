<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Penghuni extends Model
{
    use HasFactory;

    protected $table = 'penghuni';

    protected $fillable = [
        'nama',
        'nik',
        'kontak',
        'alamat',
        'pekerjaan',
        'kontak_darurat',
        'foto_ktp',
    ];

    public function user(): HasOne
    {
        return $this->hasOne(User::class, 'penghuni_id');
    }

    public function penyewaan(): HasMany
    {
        return $this->hasMany(Penyewaan::class, 'penghuni_id');
    }

    public function penyewaanAktif(): HasOne
    {
        return $this->hasOne(Penyewaan::class, 'penghuni_id')
            ->where('status', 'aktif')
            ->latestOfMany('mulai');
    }

    public function penyewaanTerbaru(): HasOne
    {
        return $this->hasOne(Penyewaan::class, 'penghuni_id')
            ->latestOfMany('mulai');
    }
}
