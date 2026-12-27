<?php

namespace App\Http\Controllers;

use App\Http\Requests\KirimBuktiRequest;
use App\Models\Pembayaran;
use App\Models\Tagihan;
use App\Services\Tagihan\FondasiTagihan;
use App\Services\Verifikasi\Pemeriksaan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

final class TagihanPenyewaController extends Controller
{
    public function __construct(private readonly FondasiTagihan $fondasi) {}

    private function milikSaya(Request $request): Builder
    {
        $penghuni = $request->user()->penghuni_id;
        abort_unless($penghuni, 403);

        return Tagihan::query()->whereHas('penyewaan', fn (Builder $q) => $q->where('penghuni_id', $penghuni));
    }

    private function ringkasan(Tagihan $tagihan): array
    {
        $kamar = $tagihan->penyewaan->kamar;
        $status = $this->fondasi->statusPada(
            $tagihan->status_tagihan,
            $tagihan->jatuh_tempo->toDateString(),
            now('Asia/Jakarta')->toDateString()
        );
        $total = (int) $tagihan->nominal;
        $dibayar = (int) $tagihan->pembayaran->where('status', 'diterima')->sum('nominal');
        if ($dibayar >= $total) {
            $status = 'lunas';
        } elseif ($status !== 'lunas' && $tagihan->pembayaran->contains('status', 'menunggu')) {
            $status = 'menunggu_verifikasi';
        }

        return [
            'id' => $tagihan->id,
            'periode_label' => 'Periode '.$tagihan->periode_mulai->locale('id')->translatedFormat('F Y'),
            'kamar' => trim($kamar->kelasKamar->nama.' · '.$kamar->kode),
            'periode_tagihan' => $tagihan->periode_mulai->locale('id')->translatedFormat('d M Y').' – '.$tagihan->periode_akhir->locale('id')->translatedFormat('d M Y'),
            'jatuh_tempo' => $tagihan->jatuh_tempo->locale('id')->translatedFormat('d F Y'),
            'status' => $status,
            'nominal' => $total,
            'sudah_dibayar' => $dibayar,
            'sisa_tagihan' => max(0, $total - $dibayar),
            'boleh_bayar' => in_array($status, ['belum_bayar', 'terlambat'], true) && $dibayar === 0 && $total > 0,
        ];
    }

    public function index(Request $request, Pemeriksaan $pemeriksaan): View
    {
        $pilihan = $this->milikSaya($request)->with('penyewaan.kamar')
            ->orderByDesc('periode_mulai')->orderByDesc('id')->get();
        $terpilih = $request->has('tagihan')
            ? $pilihan->find($request->integer('tagihan'))
            : $pilihan->first();
        abort_if($request->has('tagihan') && ! $terpilih, 404);
        $terpilih?->load('penyewaan.kamar.kelasKamar', 'pembayaran');

        $riwayat = Pembayaran::query()->where('users_id', $request->user()->id)
            ->whereIn('tagihan_id', $this->milikSaya($request)->select('id'))
            ->with(['tagihan', 'riwayatVerif'])->orderByDesc('tgl_transfer')->orderByDesc('id')
            ->paginate(10)->withQueryString();
        $riwayat->through(fn (Pembayaran $item) => [
            'id' => $item->id,
            'periode' => $item->tagihan->periode_mulai->locale('id')->translatedFormat('F Y'),
            'tanggal_transfer' => $item->tgl_transfer->locale('id')->translatedFormat('d M Y'),
            'nominal' => $item->nominal,
            'status' => $item->status,
            'alasan' => $item->status === 'ditolak' ? $item->riwayatVerif->sortByDesc('id')->first()?->alasan : null,
            'ada_bukti' => $pemeriksaan->bukti($item) !== null,
        ]);

        return view('penghuni.tagihan.index', [
            'pilihan' => $pilihan,
            'tagihanTerbaru' => $terpilih ? $this->ringkasan($terpilih) : null,
            'riwayatPembayaran' => $riwayat,
            'tahunLabel' => 'Semua periode',
        ]);
    }

    public function create(Request $request, int $tagihan): View|RedirectResponse
    {
        $item = $this->milikSaya($request)->with(['penyewaan.kamar.kelasKamar', 'pembayaran'])->findOrFail($tagihan);
        $data = $this->ringkasan($item);
        if (! $data['boleh_bayar']) {
            return to_route('penyewa.tagihan.index', ['tagihan' => $tagihan])->with('info', 'Tagihan ini tidak dapat diajukan kembali.');
        }

        return view('penghuni.tagihan.konfirmasi', ['data' => $data]);
    }

    public function store(KirimBuktiRequest $request, int $tagihan): RedirectResponse
    {
        $path = null;
        try {
            DB::transaction(function () use ($request, $tagihan, &$path): void {
                $item = $this->milikSaya($request)->lockForUpdate()->findOrFail($tagihan);
                if (! in_array($item->status_tagihan, ['belum_bayar', 'terlambat'], true)
                    || $item->pembayaran()->whereIn('status', ['diterima', 'menunggu'])->lockForUpdate()->first()) {
                    throw ValidationException::withMessages(['nominal' => 'Tagihan sudah dibayar atau sedang diverifikasi.']);
                }
                try {
                    $status = $this->fondasi->ajukan($item->nominal, $request->validated('nominal'), $item->status_tagihan);
                } catch (\DomainException|\InvalidArgumentException $e) {
                    throw ValidationException::withMessages(['nominal' => $e->getMessage()]);
                }

                $path = $request->file('bukti_tf')->store('bukti-transfer', 'local');
                abort_unless($path, 503, 'Bukti gagal disimpan.');
                $item->pembayaran()->create([
                    'users_id' => $request->user()->id,
                    'nominal' => $item->nominal,
                    'tgl_transfer' => $request->validated('tgl_transfer'),
                    'metode_pembayaran' => $request->validated('metode_pembayaran'),
                    'bukti_tf' => $path,
                    'status' => 'menunggu',
                ]);
                $item->update(['status_tagihan' => $status]);
            });
        } catch (Throwable $e) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $e;
        }

        return to_route('penyewa.tagihan.index', ['tagihan' => $tagihan])->with('success', 'Bukti terkirim. Pembayaran menunggu verifikasi Admin.');
    }

    public function bukti(Request $request, int $pembayaran, Pemeriksaan $pemeriksaan): StreamedResponse
    {
        $item = Pembayaran::where('users_id', $request->user()->id)
            ->whereIn('tagihan_id', $this->milikSaya($request)->select('id'))->findOrFail($pembayaran);
        $path = $pemeriksaan->bukti($item);
        abort_if($path === null, 404);

        return Storage::disk('local')->download($path, 'bukti-'.$item->id.'.'.pathinfo($path, PATHINFO_EXTENSION), [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
