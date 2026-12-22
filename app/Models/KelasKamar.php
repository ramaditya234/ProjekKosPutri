<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class KelasKamar extends Model
{
    use HasFactory;

    protected $table = 'kelas_kamar';

    protected $fillable = ['nama', 'ukuran', 'harga_kamar', 'fasilitas_umum', 'aktif'];

    protected $casts = [
        'harga_kamar' => 'decimal:2',
        'aktif' => 'boolean',
    ];

    public function kamar()
    {
        return $this->hasMany(Kamar::class, 'kelas_id');
    }
}