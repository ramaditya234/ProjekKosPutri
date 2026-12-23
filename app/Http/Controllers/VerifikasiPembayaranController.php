<?php

namespace App\Http\Controllers;

use App\Services\Verifikasi\Pemeriksaan;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

final class VerifikasiPembayaranController extends Controller
{
    public function __construct(private Pemeriksaan $layanan) {}

    private function admin(Request $request): int
    {
        $user = $request->user();
        abort_unless($user && ($user->role ?? null) === 'admin' && (int) ($user->aktif ?? 0) === 1, 403);

        return (int) $user->getAuthIdentifier();
    }

    public function index(Request $request): View
    {
        $this->admin($request);
        $filter = $request->validate(['q' => 'nullable|string|max:100', 'status' => 'nullable|in:menunggu,diterima,ditolak,semua']);
        $status = $filter['status'] ?? 'menunggu';
        $q = $filter['q'] ?? '';
        $jumlah = DB::table('pembayaran')->selectRaw('status, count(*) as jumlah')->groupBy('status')->pluck('jumlah', 'status');
        $data = $this->layanan->daftar();
        if ($status !== 'semua') {
            $data->where('p.status', $status);
        }
        if ($q !== '') {
            $data->where('h.nama', 'like', '%'.$q.'%');
        }
        $rows = $data->orderByDesc('p.id')->paginate(12)->withQueryString();

        return view('admin.verifikasi.index', compact('jumlah', 'q', 'status', 'rows'));
    }

    public function detail(Request $request, int $id): View
    {
        $this->admin($request);
        $item = $this->layanan->daftar()->where('p.id', $id)->firstOrFail();
        $versi = $this->layanan->versi($item);
        $bukti = $this->layanan->bukti($item);
        $log = DB::table('riwayat_verif as r')->join('users as u', 'u.id', '=', 'r.users_id')->where('r.pembayaran_id', $id)->select('r.*', 'u.nama')->orderByDesc('r.id')->get();

        return view('admin.verifikasi.index', compact('item', 'versi', 'bukti', 'log'));
    }

    public function bukti(Request $request, int $id): StreamedResponse
    {
        $this->admin($request);
        $path = $this->layanan->bukti($this->layanan->daftar()->where('p.id', $id)->firstOrFail());
        abort_if(! $path, 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'"]);
    }

    public function simpan(Request $request, int $id): RedirectResponse
    {
        $admin = $this->admin($request);
        $v = $request->validate(['keputusan' => 'required|in:diterima,ditolak', 'alasan' => 'nullable|string|max:500', 'versi' => 'required|string|size:64']);
        $this->layanan->proses($id, $admin, $v['keputusan'], $v['alasan'] ?? null, $v['versi']);

        return to_route('verifikasi.detail',$id)->with('sukses','Keputusan tersimpan di riwayat verifikasi.');
    }
}
