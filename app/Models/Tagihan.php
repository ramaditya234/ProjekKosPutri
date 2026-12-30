<?php

namespace App\Models;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Tagihan extends Model
{
    use HasFactory;

    protected $table = 'tagihan';

    protected $fillable = [
        'penyewaan_id',
        'periode_mulai',
        'periode_akhir',
        'tanggal_terbit',
        'jatuh_tempo',
        'nominal',
        'status_tagihan',
        'penerbit_id',
    ];

    protected $casts = [
        'periode_mulai' => 'date',
        'periode_akhir' => 'date',
        'tanggal_terbit' => 'date',
        'jatuh_tempo' => 'date',
        'nominal' => 'decimal:2',
    ];

    public function penyewaan()
    {
        return $this->belongsTo(Penyewaan::class, 'penyewaan_id');
    }

    public function penerbit()
    {
        return $this->belongsTo(User::class, 'penerbit_id');
    }

    public function pembayaran()
    {
        return $this->hasMany(Pembayaran::class, 'tagihan_id');
    }

    public function getNomorInvoiceAttribute(): string
    {
        $tanggalAcuan = $this->jatuh_tempo ?? $this->periode_mulai;

        if ($tanggalAcuan instanceof DateTimeInterface) {
            $ym = $tanggalAcuan->format('Ym');
        } elseif ($tanggalAcuan !== null && (string) $tanggalAcuan !== '') {
            $ym = Carbon::parse((string) $tanggalAcuan)->format('Ym');
        } else {
            $ym = '000000';
        }

        $urut = str_pad((string) ($this->id ?? 0), 3, '0', STR_PAD_LEFT);

        return "#INV-{$ym}-{$urut}";
    }
}
