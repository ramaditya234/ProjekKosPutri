<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'tagihan_id',
        'users_id',
        'nominal',
        'tgl_transfer',
        'metode_pembayaran',
        'bukti_tf',
        'status',
        'created_at',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tgl_transfer' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function tagihan()
    {
        return $this->belongsTo(Tagihan::class, 'tagihan_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id');
    }

    public function riwayatVerif()
    {
        return $this->hasMany(RiwayatVerif::class, 'pembayaran_id');
    }
}