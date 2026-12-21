<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Penghuni</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-50 text-stone-900 p-6 md:p-10">
    <div class="max-w-2xl mx-auto">
        <a href="{{ route('penghuni.index') }}" class="text-sm text-stone-500 hover:text-stone-900">&larr; Kembali ke daftar</a>
        <h1 class="text-2xl font-semibold tracking-tight mt-2 mb-6">Edit Penghuni</h1>

        @if($errors->any())
            <div class="mb-4 px-4 py-3 text-sm bg-red-50 border border-red-200 text-red-800 rounded-md">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('penghuni.update', $penghuni) }}" method="POST" enctype="multipart/form-data"
              class="bg-white border border-stone-200 rounded-lg p-6 space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label class="block text-sm font-medium mb-1">Nama Lengkap *</label>
                <input type="text" name="nama" value="{{ old('nama', $penghuni->nama) }}" required
                       class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">NIK *</label>
                    <input type="text" name="nik" value="{{ old('nik', $penghuni->nik) }}" required
                           class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Kontak / No. HP *</label>
                    <input type="text" name="kontak" value="{{ old('kontak', $penghuni->kontak) }}" required
                           class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Alamat</label>
                <textarea name="alamat" rows="2"
                          class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">{{ old('alamat', $penghuni->alamat) }}</textarea>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium mb-1">Pekerjaan</label>
                    <input type="text" name="pekerjaan" value="{{ old('pekerjaan', $penghuni->pekerjaan) }}"
                           class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-sm font-medium mb-1">Kontak Darurat</label>
                    <input type="text" name="kontak_darurat" value="{{ old('kontak_darurat', $penghuni->kontak_darurat) }}"
                           class="w-full border border-stone-300 rounded-md px-3 py-2 text-sm">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Ganti Foto KTP (opsional)</label>
                @if($penghuni->foto_ktp)
                    <div class="mb-2">
                        <a href="{{ asset('storage/' . $penghuni->foto_ktp) }}" target="_blank"
                           class="text-xs text-stone-700 underline">Lihat foto KTP saat ini</a>
                    </div>
                @endif
                <input type="file" name="foto_ktp" accept=".jpg,.jpeg,.png"
                       class="w-full text-sm text-stone-600">
            </div>

            <div class="pt-2">
                <button type="submit"
                        class="px-5 py-2 text-sm font-medium bg-stone-900 text-white rounded-md hover:bg-stone-700">
                    Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</body>
</html>