<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $table = 'user';
    public $timestamps = false;

    protected $fillable = [
        'penghuni_id',
        'nama',
        'email',
        'password',
        'kontak',
        'role',
        'aktif',
    ];

    protected $hidden = ['password'];

    protected $casts = [
        'aktif' => 'boolean',
        'password' => 'hashed',
    ];

    public function penghuni()
    {
        return $this->belongsTo(Penghuni::class, 'penghuni_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'users_id');
    }

    public function riwayatVerif()
    {
        return $this->hasMany(RiwayatVerif::class, 'users_id');
    }
}