<?php

namespace App\Http\Controllers;

use App\Models\Kamar;
use App\Models\KelasKamar;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KamarController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:semua,tersedia,tersewa,nonaktif'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $search = trim($filters['q'] ?? '');
        $status = $filters['status'] ?? 'semua';

        $kelasKamar = KelasKamar::query()
            ->withCount([
                'kamar',
                'kamar as kamar_terisi_count' => fn (Builder $query): Builder => $query
                    ->where('aktif', true)
                    ->whereHas('penyewaan', fn (Builder $subQuery): Builder => $subQuery->where('status', 'aktif')),
            ])
            ->orderBy('id')
            ->get();

        $totalKamar = Kamar::query()->count();
        $totalKelas = $kelasKamar->count();
        $jumlahKamarTersedia = Kamar::tersedia()->count();
        $jumlahKamarTerisi = Kamar::terisi()->count();

        $jumlahKelasNonAc = 0;
        $jumlahKelasAc = 0;

        foreach ($kelasKamar as $itemKelas) {
            $teksKelas = $itemKelas->nama.' '.($itemKelas->fasilitas_umum ?? '');

            if (stripos($itemKelas->nama, 'non-ac') !== false || stripos($itemKelas->nama, 'non ac') !== false) {
                $jumlahKelasNonAc++;
            } elseif (preg_match('/\bac\b/i', $teksKelas) === 1) {
                $jumlahKelasAc++;
            } else {
                $jumlahKelasNonAc++;
            }
        }

        $kamar = Kamar::query()
            ->with('kelasKamar')
            ->withExists('penyewaanAktif')
            ->when($status === 'tersedia', fn (Builder $query): Builder => $query->tersedia())
            ->when($status === 'tersewa', fn (Builder $query): Builder => $query->terisi())
            ->when($status === 'nonaktif', fn (Builder $query): Builder => $query->where('aktif', false))
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $subQuery) use ($search): void {
                    $subQuery->where('kode', 'like', "%{$search}%")
                        ->orWhere('fasilitas', 'like', "%{$search}%")
                        ->orWhere('skema_listrik', 'like', "%{$search}%")
                        ->orWhereHas('kelasKamar', fn (Builder $kelasQuery): Builder => $kelasQuery->where('nama', 'like', "%{$search}%"));
                });
            })
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        $editKamarId = $request->session()->get('edit_kamar_id')
            ?? ($request->old('form_modal') === 'edit-kamar' ? $request->old('edit_kamar_id') : null);
        $editKamarFallback = null;

        if ($editKamarId) {
            $editKamarModel = Kamar::query()
                ->withExists('penyewaanAktif')
                ->find($editKamarId);

            if ($editKamarModel !== null) {
                $editKamarFallback = [
                    'id' => $editKamarModel->id,
                    'update_url' => route('admin.kamar.update', $editKamarModel),
                    'kode' => $editKamarModel->kode,
                    'kelas_id' => $editKamarModel->kelas_id,
                    'skema_listrik' => $editKamarModel->skema_listrik ?? '',
                    'fasilitas' => $editKamarModel->fasilitas ?? '',
                    'aktif' => $editKamarModel->aktif ? '1' : '0',
                    'sedang_disewa' => (bool) $editKamarModel->penyewaan_aktif_exists,
                ];
            }
        }

        $editKelasId = $request->session()->get('edit_kelas_id')
            ?? ($request->old('form_modal') === 'edit-kelas' ? $request->old('edit_kelas_id') : null);
        $editKelasFallback = null;

        if ($editKelasId) {
            $editKelasModel = $kelasKamar->firstWhere('id', (int) $editKelasId);

            if ($editKelasModel !== null) {
                $editKelasFallback = [
                    'id' => $editKelasModel->id,
                    'update_url' => route('admin.kelas-kamar.update', $editKelasModel),
                    'nama' => $editKelasModel->nama,
                    'ukuran' => $editKelasModel->ukuran ?? '',
                    'harga_kamar' => (int) round((float) $editKelasModel->harga_kamar),
                    'fasilitas_umum' => $editKelasModel->fasilitas_umum ?? '',
                    'aktif' => $editKelasModel->aktif ? '1' : '0',
                    'ada_sewa_aktif' => (int) $editKelasModel->kamar_terisi_count > 0,
                ];
            }
        }

        return view('admin.kamar.index', compact(
            'kelasKamar',
            'kamar',
            'search',
            'status',
            'totalKamar',
            'totalKelas',
            'jumlahKamarTersedia',
            'jumlahKamarTerisi',
            'jumlahKelasNonAc',
            'jumlahKelasAc',
            'editKamarFallback',
            'editKelasFallback',
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $payload = $request->all();
        if (isset($payload['kode']) && is_string($payload['kode'])) {
            $payload['kode'] = trim($payload['kode']);
        }

        $validator = Validator::make($payload, [
            'kode' => ['required', 'string', 'max:20', Rule::unique('kamar', 'kode')],
            'kelas_id' => ['required', 'integer', 'exists:kelas_kamar,id'],
            'skema_listrik' => ['nullable', 'string', 'max:50'],
            'fasilitas' => ['nullable', 'string', 'max:1000'],
            'aktif' => ['nullable', 'boolean'],
        ], $this->validationMessages());

        if ($validator->fails()) {
            return redirect()
                ->route('admin.kamar.index')
                ->withInput($payload)
                ->withErrors($validator)
                ->with('open_modal', 'tambah-kamar');
        }

        $validated = $validator->validated();

        $kamar = Kamar::create([
            'kode' => $validated['kode'],
            'kelas_id' => (int) $validated['kelas_id'],
            'skema_listrik' => isset($validated['skema_listrik']) && trim($validated['skema_listrik']) !== ''
                ? trim($validated['skema_listrik'])
                : null,
            'fasilitas' => isset($validated['fasilitas']) && trim($validated['fasilitas']) !== ''
                ? trim($validated['fasilitas'])
                : null,
            'aktif' => array_key_exists('aktif', $validated) ? (bool) $validated['aktif'] : true,
        ]);

        return redirect()
            ->route('admin.kamar.index')
            ->with('success', "Kamar {$kamar->kode} berhasil ditambahkan.");
    }

    public function update(Request $request, Kamar $kamar): RedirectResponse
    {
        $payload = $request->all();
        if (isset($payload['kode']) && is_string($payload['kode'])) {
            $payload['kode'] = trim($payload['kode']);
        }

        $hasil = DB::transaction(function () use ($payload, $kamar): array {
            $kamarLocked = Kamar::query()
                ->lockForUpdate()
                ->findOrFail($kamar->id);

            $validator = Validator::make($payload, [
                'kode' => ['required', 'string', 'max:20', Rule::unique('kamar', 'kode')->ignore($kamarLocked->id)],
                'kelas_id' => ['required', 'integer', 'exists:kelas_kamar,id'],
                'skema_listrik' => ['nullable', 'string', 'max:50'],
                'fasilitas' => ['nullable', 'string', 'max:1000'],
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
                : (bool) $kamarLocked->aktif;

            if (! $aktifBaru && $kamarLocked->penyewaanAktif()->exists()) {
                return [
                    'errors' => ['aktif' => "Kamar {$kamarLocked->kode} tidak dapat dinonaktifkan karena masih sedang disewa."],
                ];
            }

            $kamarLocked->update([
                'kode' => $validated['kode'],
                'kelas_id' => (int) $validated['kelas_id'],
                'skema_listrik' => isset($validated['skema_listrik']) && trim($validated['skema_listrik']) !== ''
                    ? trim($validated['skema_listrik'])
                    : null,
                'fasilitas' => isset($validated['fasilitas']) && trim($validated['fasilitas']) !== ''
                    ? trim($validated['fasilitas'])
                    : null,
                'aktif' => $aktifBaru,
            ]);

            return [
                'success' => "Data kamar {$kamarLocked->kode} berhasil diperbarui.",
            ];
        });

        if (isset($hasil['errors'])) {
            return redirect()
                ->route('admin.kamar.index')
                ->withInput($payload)
                ->withErrors($hasil['errors'])
                ->with('open_modal', 'edit-kamar')
                ->with('edit_kamar_id', $kamar->id);
        }

        return redirect()
            ->route('admin.kamar.index')
            ->with('success', $hasil['success']);
    }

    public function toggleAktif(Kamar $kamar): RedirectResponse
    {
        $hasil = DB::transaction(function () use ($kamar): array {
            $kamarLocked = Kamar::query()
                ->lockForUpdate()
                ->findOrFail($kamar->id);

            if ($kamarLocked->aktif && $kamarLocked->penyewaanAktif()->exists()) {
                return [
                    'errors' => ['aktif' => "Kamar {$kamarLocked->kode} sedang disewa dan tidak dapat dinonaktifkan."],
                ];
            }

            $statusBaru = ! $kamarLocked->aktif;
            $kamarLocked->update(['aktif' => $statusBaru]);

            $pesan = $statusBaru
                ? "Kamar {$kamarLocked->kode} berhasil diaktifkan kembali dan siap disewakan."
                : "Kamar {$kamarLocked->kode} berhasil dinonaktifkan sementara.";

            return [
                'success' => $pesan,
            ];
        });

        if (isset($hasil['errors'])) {
            return redirect()
                ->route('admin.kamar.index')
                ->withErrors($hasil['errors']);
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
            'kode.required' => 'Kode unit kamar wajib diisi.',
            'kode.max' => 'Kode unit kamar maksimal 20 karakter.',
            'kode.unique' => 'Kode unit kamar sudah terdaftar. Gunakan kode lain.',
            'kelas_id.required' => 'Kelas kamar wajib dipilih.',
            'kelas_id.exists' => 'Kelas kamar yang dipilih tidak valid.',
            'skema_listrik.max' => 'Skema listrik maksimal 50 karakter.',
            'fasilitas.max' => 'Rincian fasilitas maksimal 1.000 karakter.',
        ];
    }
}
