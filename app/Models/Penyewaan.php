<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    public function penghuni()
    {
        return $this->belongsTo(Penghuni::class, 'penghuni_id');
    }

    public function kamar()
    {
        return $this->belongsTo(Kamar::class, 'kamar_id');
    }

    public function tagihan()
    {
        return $this->hasMany(Tagihan::class, 'penyewaan_id');
    }
}