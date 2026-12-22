<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatVerif extends Model
{
    use HasFactory;

    protected $table = 'riwayat_verif';
    public $timestamps = false;

    protected $fillable = [
        'pembayaran_id',
        'users_id',
        'status_awal',
        'status_akhir',
        'alasan',
        'created_at',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    public function pembayaran()
    {
        return $this->belongsTo(Pembayaran::class, 'pembayaran_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'users_id');
    }
}