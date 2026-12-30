<?php

namespace App\Http\Controllers;

use App\Models\Penghuni;
use App\Models\Penyewaan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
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

        $editPenghuniId = $request->session()->get('edit_penghuni_id')
            ?? ($request->old('form_modal') === 'edit-penghuni' ? $request->old('edit_penghuni_id') : null);
        $editPenghuniFallback = null;
        if ($editPenghuniId) {
            $editModel = Penghuni::with('user')->find($editPenghuniId);
            if ($editModel) {
                $editPenghuniFallback = [
                    'id' => $editModel->id,
                    'update_url' => route('penghuni.update', $editModel),
                    'nama' => $editModel->nama,
                    'nik' => $editModel->nik ?? '',
                    'kontak_darurat' => $editModel->kontak_darurat ?? '',
                    'kontak' => $editModel->kontak ?? '',
                    'pekerjaan' => $editModel->pekerjaan ?? '',
                    'alamat' => $editModel->alamat ?? '',
                    'user_id' => $editModel->user?->id ? (string) $editModel->user->id : '',
                    'akun_nama' => $editModel->user?->nama ?? '',
                    'akun_email' => $editModel->user?->email ?? '',
                    'foto' => $editModel->foto_ktp ? asset('storage/'.$editModel->foto_ktp) : '',
                ];
            }
        }

        return view('admin.penghuni.index', compact(
            'penghuni',
            'akunTersedia',
            'search',
            'status',
            'jumlahAktif',
            'segeraJatuhTempo',
            'jumlahRiwayat',
            'editPenghuniFallback',
        ));
    }

    public function create(): RedirectResponse
    {
        return redirect()
            ->route('penghuni.index')
            ->with('open_modal', 'tambah-penghuni');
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

    public function edit(Penghuni $penghuni): RedirectResponse
    {
        return redirect()
            ->route('penghuni.index')
            ->with('open_modal', 'edit-penghuni')
            ->with('edit_penghuni_id', $penghuni->id);
    }

    public function update(Request $request, Penghuni $penghuni): RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'nama' => ['required', 'string', 'max:100'],
            'nik' => ['required', 'string', 'max:20', Rule::unique('penghuni', 'nik')->ignore($penghuni->id)],
            'kontak' => ['required', 'string', 'max:20'],
            'alamat' => ['nullable', 'string'],
            'pekerjaan' => ['nullable', 'string', 'max:100'],
            'kontak_darurat' => ['nullable', 'string', 'max:20'],
            'foto_ktp' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'user_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($penghuni): void {
                    $query->where('role', 'penghuni')
                        ->where(function ($subQuery) use ($penghuni): void {
                            $subQuery->whereNull('penghuni_id')
                                ->orWhere('penghuni_id', $penghuni->id);
                        });
                }),
            ],
        ]);

        if ($validator->fails()) {
            return redirect()
                ->route('penghuni.index')
                ->withInput()
                ->withErrors($validator)
                ->with('open_modal', 'edit-penghuni')
                ->with('edit_penghuni_id', $penghuni->id);
        }

        $validated = $validator->validated();
        $fotoBaru = null;
        $fotoLama = $penghuni->foto_ktp;

        if ($request->hasFile('foto_ktp')) {
            $fotoBaru = $request->file('foto_ktp')->store('ktp', 'public');
            $validated['foto_ktp'] = $fotoBaru;
        } else {
            unset($validated['foto_ktp']);
        }

        $hasUserIdField = $request->has('user_id');
        $userIdBaru = $hasUserIdField && ! empty($validated['user_id']) ? (int) $validated['user_id'] : null;
        unset($validated['user_id']);

        try {
            DB::transaction(function () use ($penghuni, $validated, $hasUserIdField, $userIdBaru): void {
                if ($hasUserIdField) {
                    if ($userIdBaru !== null) {
                        $lockedUsers = User::query()
                            ->where(function ($query) use ($userIdBaru, $penghuni): void {
                                $query->where('id', $userIdBaru)
                                    ->orWhere('penghuni_id', $penghuni->id);
                            })
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->get();

                        $userTujuan = $lockedUsers->firstWhere('id', $userIdBaru);

                        if (
                            $userTujuan === null
                            || $userTujuan->role !== 'penghuni'
                            || ($userTujuan->penghuni_id !== null && (int) $userTujuan->penghuni_id !== (int) $penghuni->id)
                        ) {
                            throw ValidationException::withMessages([
                                'user_id' => 'Akun pengguna tidak valid atau sudah terhubung ke penghuni lain.',
                            ]);
                        }

                        $idsUntukDilepas = $lockedUsers
                            ->where('penghuni_id', $penghuni->id)
                            ->where('id', '!=', $userIdBaru)
                            ->pluck('id')
                            ->all();

                        if ($idsUntukDilepas !== []) {
                            User::whereIn('id', $idsUntukDilepas)->update(['penghuni_id' => null]);
                        }

                        if ((int) $userTujuan->penghuni_id !== (int) $penghuni->id) {
                            $userTujuan->update(['penghuni_id' => $penghuni->id]);
                        }
                    } else {
                        $akunLamaIds = User::query()
                            ->where('penghuni_id', $penghuni->id)
                            ->orderBy('id')
                            ->lockForUpdate()
                            ->pluck('id')
                            ->all();

                        if ($akunLamaIds !== []) {
                            User::whereIn('id', $akunLamaIds)->update(['penghuni_id' => null]);
                        }
                    }
                }

                $penghuni->update($validated);
            });
        } catch (ValidationException $e) {
            if ($fotoBaru) {
                Storage::disk('public')->delete($fotoBaru);
            }

            return redirect()
                ->route('penghuni.index')
                ->withInput()
                ->withErrors($e->errors())
                ->with('open_modal', 'edit-penghuni')
                ->with('edit_penghuni_id', $penghuni->id);
        } catch (\Throwable $e) {
            if ($fotoBaru) {
                Storage::disk('public')->delete($fotoBaru);
            }

            throw $e;
        }

        if ($fotoBaru && $fotoLama && $fotoLama !== $fotoBaru) {
            Storage::disk('public')->delete($fotoLama);
        }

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
