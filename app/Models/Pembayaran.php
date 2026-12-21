<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';
    public $timestamps = false;

    protected $fillable = [
        'tagihan_id',
        'users_id',
        'nominal',
        'tgl_transfer',
        'metode_pmbyrn',
        'bkti_tf',
        'status',
        'create_at',
    ];

    protected $casts = [
        'nominal' => 'decimal:2',
        'tgl_transfer' => 'date',
        'create_at' => 'datetime',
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