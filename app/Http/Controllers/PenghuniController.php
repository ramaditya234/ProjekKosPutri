<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PenghuniController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,aktif,keluar'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'semua';

        $penghuni = Penghuni::query()
            ->with([
                'user',
                'penyewaanAktif.kamar.kelasKamar',
                'penyewaanTerbaru.kamar.kelasKamar',
            ])
            ->when($status === 'aktif', fn ($query) => $query->whereHas('penyewaanAktif'))
            ->when($status === 'keluar', function ($query): void {
                $query->whereDoesntHave('penyewaanAktif')
                    ->whereHas('penyewaan', fn ($rentalQuery) => $rentalQuery->where('status', 'selesai'));
            })
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('nama', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('kontak', 'like', "%{$search}%")
                        ->orWhereHas('penyewaanAktif.kamar', fn ($roomQuery) => $roomQuery->where('kode', 'like', "%{$search}%"));
                });
            })
            ->orderBy('nama')
            ->paginate(10)
            ->withQueryString();

        $jumlahAktif = Penghuni::query()
            ->whereHas('penyewaanAktif')
            ->count();

        $jumlahRiwayat = Penghuni::query()
            ->whereDoesntHave('penyewaanAktif')
            ->whereHas('penyewaan', fn ($query) => $query->where('status', 'selesai'))
            ->count();

        $hariIni = today();
        $batasJatuhTempo = $hariIni->copy()->addDays(7);
        $segeraJatuhTempo = Penyewaan::query()
            ->where('status', 'aktif')
            ->get(['penghuni_id', 'mulai', 'masa_sewa'])
            ->filter(function (Penyewaan $sewa) use ($hariIni, $batasJatuhTempo): bool {
                $tanggalAkhir = Carbon::parse($sewa->mulai)->addMonthsNoOverflow((int) $sewa->masa_sewa);

                return $tanggalAkhir->greaterThanOrEqualTo($hariIni)
                    && $tanggalAkhir->lessThanOrEqualTo($batasJatuhTempo);
            })
            ->pluck('penghuni_id')
            ->unique()
            ->count();

        // Daftar akun role penghuni yang belum terhubung ke data penghuni mana pun
        $akunTersedia = User::where('role', 'penghuni')
            ->whereNull('penghuni_id')
            ->orderBy('nama')
            ->get();

        return view('admin.penghuni.index', compact(
            'penghuni',
            'akunTersedia',
            'search',
            'status',
            'jumlahAktif',
            'segeraJatuhTempo',
            'jumlahRiwayat',
        ));
    }

    public function create()
    {
        $akunTersedia = User::where('role', 'penghuni')
            ->whereNull('penghuni_id')
            ->orderBy('nama')
            ->get();

        return view('admin.penghuni.create', compact('akunTersedia'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'nik' => 'required|string|max:20|unique:penghuni,nik',
            'kontak' => 'required|string|max:20',
            'alamat' => 'nullable|string',
            'pekerjaan' => 'nullable|string|max:100',
            'kontak_darurat' => 'nullable|string|max:20',
            'foto_ktp' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'user_id' => 'nullable|exists:user,id',
        ]);

        if ($request->hasFile('foto_ktp')) {
            $validated['foto_ktp'] = $request->file('foto_ktp')->store('ktp', 'public');
        }

        $userId = $validated['user_id'] ?? null;
        unset($validated['user_id']);

        $penghuni = Penghuni::create($validated);

        // Hubungkan akun jika dipilih saat tambah data
        if ($userId) {
            User::where('id', $userId)
                ->where('role', 'penghuni')
                ->whereNull('penghuni_id')
                ->update(['penghuni_id' => $penghuni->id]);
        }

        return redirect()->route('penghuni.index')->with('success', 'Data penghuni berhasil ditambahkan.');
    }

    public function edit(Penghuni $penghuni)
    {
        $penghuni->load('user');

        $akunTersedia = User::where('role', 'penghuni')
            ->where(function ($query) use ($penghuni) {
                $query->whereNull('penghuni_id')
                    ->orWhere('penghuni_id', $penghuni->id);
            })
            ->orderBy('nama')
            ->get();

        return view('admin.penghuni.edit', compact('penghuni', 'akunTersedia'));
    }

    public function update(Request $request, Penghuni $penghuni)
    {
        $validated = $request->validate([
            'nama' => 'required|string|max:100',
            'nik' => 'required|string|max:20|unique:penghuni,nik,'.$penghuni->id,
            'kontak' => 'required|string|max:20',
            'alamat' => 'nullable|string',
            'pekerjaan' => 'nullable|string|max:100',
            'kontak_darurat' => 'nullable|string|max:20',
            'foto_ktp' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ]);

        if ($request->hasFile('foto_ktp')) {
            if ($penghuni->foto_ktp) {
                Storage::disk('public')->delete($penghuni->foto_ktp);
            }
            $validated['foto_ktp'] = $request->file('foto_ktp')->store('ktp', 'public');
        }

        $penghuni->update($validated);

        return redirect()->route('penghuni.index')->with('success', 'Data penghuni berhasil diperbarui.');
    }

    public function destroy(Penghuni $penghuni)
    {
        // Cegah hapus jika masih memiliki riwayat penyewaan (FK ON DELETE RESTRICT)
        if ($penghuni->penyewaan()->exists()) {
            return redirect()
                ->route('penghuni.index')
                ->withErrors(['hapus' => 'Penghuni tidak bisa dihapus karena masih memiliki riwayat penyewaan.']);
        }

        // Lepas relasi user agar tidak gagal foreign key constraint
        User::where('penghuni_id', $penghuni->id)->update(['penghuni_id' => null]);

        if ($penghuni->foto_ktp) {
            Storage::disk('public')->delete($penghuni->foto_ktp);
        }

        $penghuni->delete();

        return redirect()->route('penghuni.index')->with('success', 'Data penghuni berhasil dihapus.');
    }

    public function hubungkanAkun(Request $request, Penghuni $penghuni)
    {
        $request->validate([
            'user_id' => 'required|exists:user,id',
        ]);

        // Lepas akun lama jika penghuni ini sebelumnya terhubung ke akun lain
        User::where('penghuni_id', $penghuni->id)->update(['penghuni_id' => null]);

        // Hubungkan akun baru
        User::where('id', $request->user_id)
            ->where('role', 'penghuni')
            ->update(['penghuni_id' => $penghuni->id]);

        return redirect()->route('penghuni.index')->with('success', 'Akun berhasil dihubungkan ke penghuni.');
    }

    public function lepasAkun(Penghuni $penghuni)
    {
        User::where('penghuni_id', $penghuni->id)->update(['penghuni_id' => null]);

        return redirect()->route('penghuni.index')->with('success', 'Tautan akun berhasil dilepas.');
    }
}
