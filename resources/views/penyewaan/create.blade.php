<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Catat Penyewaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-50 text-stone-900 p-6 md:p-10">
    <div class="max-w-2xl mx-auto">
        <a href="{{ route('penyewaan.index') }}" class="text-sm text-stone-500 hover:text-stone-900">&larr; Kembali ke daftar</a>
        <h1 class="text-2xl font-semibold tracking-tight mt-2 mb-6">Catat Penyewaan Baru</h1>

        @if($errors->any())
            <div class="mb-4 px-4 py-3 text-sm bg-red-50 border border-red-200 text-red-800 rounded-md">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('penyewaan.store') }}" method="POST"
              class="bg-white border border-stone-200 rounded-lg p-6 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium mb-1">Pilih Kamar *</label>
                <select name="kamar_id" required class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih kamar --</option>
                    @foreach($kamar as $k)
                        @php $terpakai = in_array($k->id, $kamarTerpakai); @endphp
                        <option value="{{ $k->id }}" {{ old('kamar_id') == $k->id ? 'selected' : '' }}>
                            {{ $k->kode }} — {{ $k->kelasKamar->nama ?? '-' }} (Rp {{ number_format($k->kelasKamar->harga_kamar ?? 0, 0, ',', '.') }})
                            {{ $terpakai ? '[SEDANG DITEMPATI]' : '[Kosong]' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="block text-sm font-medium mb-1">Pilih Penghuni *</label>
                <select name="penghuni_id" required class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm bg-white">
                    <option value="">-- Pilih penghuni --</option>
                    @foreach($penghuni as $p)
                        @php $sedangSewa = in_array($p->id, $penghuniAktif); @endphp
                        <option value="{{ $p->id }}" {{ old('penghuni_id') == $p->id ? 'selected' : '' }}>
                            {{ $p->nama }} ({{ $p->kontak }})
                            {{ $sedangSewa ? '[SEWA AKTIF]' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Tanggal Mulai *</label>
                    <input type="date" name="mulai" value="{{ old('mulai', date('Y-m-d')) }}" required
                           class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Masa Sewa (bulan)</label>
                    <input type="number" name="masa_sewa" min="1" value="{{ old('masa_sewa', 1) }}" placeholder="Default 1"
                           class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Tarif Sewa (opsional)</label>
                    <input type="number" name="tarif" min="0" value="{{ old('tarif') }}" placeholder="Otomatis dari kelas kamar"
                           class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
                </div>
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="px-5 py-2 text-sm font-medium bg-stone-900 text-white rounded-md hover:bg-stone-700">
                    Simpan Penyewaan
                </button>
            </div>
        </form>
    </div>
</body>
</html>