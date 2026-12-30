<?php

namespace App\Http\Controllers;

use App\Models\KelasKamar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class KelasKamarController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $payload = $request->all();
        if (isset($payload['nama']) && is_string($payload['nama'])) {
            $payload['nama'] = trim($payload['nama']);
        }

        $validator = Validator::make($payload, [
            'nama' => ['required', 'string', 'max:80', Rule::unique('kelas_kamar', 'nama')],
            'ukuran' => ['nullable', 'string', 'max:30'],
            'harga_kamar' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'fasilitas_umum' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['nullable', 'boolean'],
        ], $this->validationMessages());

        if ($validator->fails()) {
            return redirect()
                ->route('admin.kamar.index')
                ->withInput($payload)
                ->withErrors($validator)
                ->with('open_modal', 'tambah-kelas');
        }

        $validated = $validator->validated();

        $kelas = KelasKamar::create([
            'nama' => $validated['nama'],
            'ukuran' => isset($validated['ukuran']) && trim($validated['ukuran']) !== ''
                ? trim($validated['ukuran'])
                : null,
            'harga_kamar' => $validated['harga_kamar'],
            'fasilitas_umum' => isset($validated['fasilitas_umum']) && trim($validated['fasilitas_umum']) !== ''
                ? trim($validated['fasilitas_umum'])
                : null,
            'aktif' => array_key_exists('aktif', $validated) ? (bool) $validated['aktif'] : true,
        ]);

        return redirect()
            ->route('admin.kamar.index')
            ->with('success', "Kelas kamar {$kelas->nama} berhasil ditambahkan.");
    }

    public function update(Request $request, KelasKamar $kelasKamar): RedirectResponse
    {
        $payload = $request->all();
        if (isset($payload['nama']) && is_string($payload['nama'])) {
            $payload['nama'] = trim($payload['nama']);
        }

        $hasil = DB::transaction(function () use ($payload, $kelasKamar): array {
            $kelasLocked = KelasKamar::query()
                ->lockForUpdate()
                ->findOrFail($kelasKamar->id);

            $validator = Validator::make($payload, [
                'nama' => ['required', 'string', 'max:80', Rule::unique('kelas_kamar', 'nama')->ignore($kelasLocked->id)],
                'ukuran' => ['nullable', 'string', 'max:30'],
                'harga_kamar' => ['required', 'numeric', 'min:0', 'max:9999999999'],
                'fasilitas_umum' => ['nullable', 'string', 'max:1000'],
                'aktif' => ['nullable', 'boolean'],
            ], $this->validationMessages());

            if ($validator->fails()) {
                return [
                    'errors' => $validator->errors(),
                ];
            }

            $validated = $validator->validated();
            $aktifBaru = array_key_exists('aktif', $validated)
                ? (bool) $validated['aktif']
                : (bool) $kelasLocked->aktif;

            if (! $aktifBaru) {
                $adaSewaAktif = $kelasLocked->kamar()
                    ->whereHas('penyewaan', fn (Builder $query): Builder => $query->where('status', 'aktif'))
                    ->exists();

                if ($adaSewaAktif) {
                    return [
                        'errors' => ['aktif' => "Kelas kamar {$kelasLocked->nama} tidak dapat dinonaktifkan karena masih memiliki unit kamar yang sedang disewa."],
                    ];
                }
            }

            $kelasLocked->update([
                'nama' => $validated['nama'],
                'ukuran' => isset($validated['ukuran']) && trim($validated['ukuran']) !== ''
                    ? trim($validated['ukuran'])
                    : null,
                'harga_kamar' => $validated['harga_kamar'],
                'fasilitas_umum' => isset($validated['fasilitas_umum']) && trim($validated['fasilitas_umum']) !== ''
                    ? trim($validated['fasilitas_umum'])
                    : null,
                'aktif' => $aktifBaru,
            ]);

            return [
                'success' => "Kelas kamar {$kelasLocked->nama} berhasil diperbarui.",
            ];
        });

        if (isset($hasil['errors'])) {
            return redirect()
                ->route('admin.kamar.index')
                ->withInput($payload)
                ->withErrors($hasil['errors'])
                ->with('open_modal', 'edit-kelas')
                ->with('edit_kelas_id', $kelasKamar->id);
        }

        return redirect()
            ->route('admin.kamar.index')
            ->with('success', $hasil['success']);
    }

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'nama.required' => 'Nama kelas kamar wajib diisi.',
            'nama.max' => 'Nama kelas kamar maksimal 80 karakter.',
            'nama.unique' => 'Nama kelas kamar sudah terdaftar. Gunakan nama lain.',
            'ukuran.max' => 'Ukuran kamar maksimal 30 karakter.',
            'harga_kamar.required' => 'Harga sewa per bulan wajib diisi.',
            'harga_kamar.numeric' => 'Harga sewa per bulan harus berupa angka.',
            'harga_kamar.min' => 'Harga sewa per bulan tidak boleh kurang dari 0.',
            'fasilitas_umum.max' => 'Fasilitas umum maksimal 1.000 karakter.',
        ];
    }
}
