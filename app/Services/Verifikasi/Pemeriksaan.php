<?php

namespace App\Services\Verifikasi;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class Pemeriksaan
{
    public function daftar(): Builder
    {
        return DB::table('pembayaran as p')->join('tagihan as t', 't.id', '=', 'p.tagihan_id')
            ->join('penyewaan as s', 's.id', '=', 't.penyewaan_id')
            ->join('penghuni as h', 'h.id', '=', 's.penghuni_id')
            ->join('kamar as k', 'k.id', '=', 's.kamar_id')
            ->join('users as u', 'u.id', '=', 'p.users_id')
            ->select('p.id', 'p.tagihan_id', 'p.status', 'p.tgl_transfer', 'p.metode_pembayaran', 'p.nominal', 'p.bukti_tf', 'p.users_id', 'u.penghuni_id as pengirim', 's.penghuni_id', 'h.nama', 'k.kode', 't.nominal as total', 't.status_tagihan', 't.periode_mulai', 't.periode_akhir', 't.jatuh_tempo');
    }

    public function bukti(object $item): ?string
    {
        $path = (string) $item->bukti_tf;
        if (! preg_match('~\Abukti-transfer/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|pdf)\z~i', $path)) {
            return null;
        }
        $disk = Storage::disk('local');
        if (! $disk->exists($path)) {
            return null;
        }

        return in_array($disk->mimeType($path), ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'], true) ? $path : null;
    }

    public function versi(object $item): string
    {
        $log = DB::table('riwayat_verif')->where('pembayaran_id', $item->id)->max('id');
        $path = $this->bukti($item);
        $hash = $path ? hash_file('sha256', Storage::disk('local')->path($path)) : null;

        return hash('sha256', json_encode([$item, $log, $hash], JSON_THROW_ON_ERROR));
    }

    private function wajib(bool $ok, string $pesan): void
    {
        if (! $ok) {
            throw ValidationException::withMessages(['keputusan' => $pesan]);
        }
    }

    public function proses(int $id, int $admin, string $keputusan, ?string $alasan, string $versi): void
    {

        $tagihan = DB::table('pembayaran')->where('id', $id)->value('tagihan_id');
        abort_if(! $tagihan, 404);
        DB::transaction(function () use ($id, $admin, $keputusan, $alasan, $versi, $tagihan): void {
            DB::table('tagihan')->where('id', $tagihan)->lockForUpdate()->firstOrFail();
            $item = $this->daftar()->where('p.id', $id)->where('t.id', $tagihan)->lockForUpdate()->firstOrFail();
            abort_unless(DB::table('users')->where('id', $admin)->where('role', 'admin')->where('aktif', 1)->lockForUpdate()->first(), 403);
            $this->wajib(hash_equals($this->versi($item), $versi), 'Data sudah berubah. Periksa ulang bukti terbaru.');
            $awal = $item->status;
            $koreksi = $awal !== 'menunggu';
            $this->wajib(in_array($keputusan, ['diterima', 'ditolak'], true) && $awal !== $keputusan, 'Pilih keputusan yang berbeda.');
            if ($koreksi) {
                abort_unless(config('verifikasi.koreksi') === true, 403);
            }
            $this->wajib(! ($koreksi || $keputusan === 'ditolak') || trim((string) $alasan) !== '', 'Alasan wajib diisi.');
            $valid = match ($awal) {
                'menunggu' => $item->status_tagihan === 'menunggu_verifikasi',
                'diterima' => $item->status_tagihan === 'lunas',
                'ditolak' => in_array($item->status_tagihan, ['belum_bayar', 'terlambat'], true),
                default => false,
            };
            $this->wajib($valid, 'Status tagihan tidak sesuai. Muat ulang halaman.');
            $lain = DB::table('pembayaran')->where('tagihan_id', $tagihan)->where('id', '<>', $id)
                ->where(function (Builder $q) use ($id): void {
                    $q->whereIn('status', ['menunggu', 'diterima'])->orWhere('id', '>', $id);
                })->lockForUpdate()->first();
            $this->wajib(! $lain, 'Periksa pengajuan terbaru atau pembayaran aktif lain pada tagihan ini.');
            if ($keputusan === 'diterima') {
                $this->wajib($this->bukti($item) !== null, 'Bukti transfer tidak tersedia atau formatnya tidak didukung.');
                $this->wajib((int) $item->pengirim === (int) $item->penghuni_id && $item->pengirim !== null, 'Akun pengirim tidak terkait dengan penghuni ini.');
                $this->wajib((string) $item->nominal === (string) $item->total && preg_match('/^[1-9][0-9]*(?:\.00?)?$/D', (string) $item->total) === 1, 'Nominal harus sama persis dengan total tagihan.');
            }
            $status = $keputusan === 'diterima' ? 'lunas' : ($item->jatuh_tempo < now('Asia/Jakarta')->toDateString() ? 'terlambat' : 'belum_bayar');
            DB::table('pembayaran')->where('id', $id)->update(['status' => $keputusan]);
            DB::table('tagihan')->where('id',$tagihan)->update(['status_tagihan' => $status]);
            DB::table('riwayat_verif')->insert(['users_id' => $admin, 'pembayaran_id' => $id, 'status_awal' => $awal, 'status_akhir' => $keputusan, 'alasan' => $alasan, 'created_at' => now()]);
        }, 3);
    }
}
