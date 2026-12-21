<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Penghuni extends Model
{
    use HasFactory;

    protected $table = 'penghuni';
    public $timestamps = false;

    protected $fillable = [
        'nama',
        'nik',
        'kontak',
        'alamat',
        'pekerjaan',
        'kontak_darurat',
        'foto_ktp',
    ];

    public function user()
    {
        return $this->hasOne(User::class, 'penghuni_id');
    }

    public function penyewaan()
    {
        return $this->hasMany(Penyewaan::class, 'penghuni_id');
    }
}