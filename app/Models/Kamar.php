<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Kamar extends Model
{
    use HasFactory;

    protected $table = 'kamar';
    public $timestamps = false;

    protected $fillable = ['kelas_id', 'kode', 'fasilitas', 'skema_listrik', 'aktif'];

    protected $casts = [
        'aktif' => 'boolean',
    ];

    public function kelasKamar()
    {
        return $this->belongsTo(KelasKamar::class, 'kelas_id');
    }

    public function penyewaan()
    {
        return $this->hasMany(Penyewaan::class, 'kamar_id');
    }
}