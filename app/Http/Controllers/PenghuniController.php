<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PenghuniController extends Controller
{
    public function index()
    {
        $penghuni = Penghuni::with('user')->orderBy('nama')->get();

        // Daftar akun role penghuni yang belum terhubung ke data penghuni mana pun
        $akunTersedia = User::where('role', 'penghuni')
            ->whereNull('penghuni_id')
            ->orderBy('nama')
            ->get();

        return view('admin.penghuni.index', compact('penghuni', 'akunTersedia'));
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
            'nik' => 'required|string|max:20|unique:penghuni,nik,' . $penghuni->id,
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