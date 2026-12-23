<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penghuni</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-50 text-stone-900 p-6 md:p-10">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Data Penghuni</h1>
                <p class="text-sm text-stone-500">Kelola data penghuni kos dan tautkan dengan akun login.</p>
            </div>
            <a href="{{ route('penghuni.create') }}"
               class="px-4 py-2 text-sm font-medium bg-stone-900 text-white rounded-md hover:bg-stone-700">
                + Tambah Penghuni
            </a>
        </div>

        @if(session('success'))
            <div class="mb-4 px-4 py-3 text-sm bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-md">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-4 px-4 py-3 text-sm bg-red-50 border border-red-200 text-red-800 rounded-md">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="bg-white border border-stone-200 rounded-lg overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-stone-100 text-stone-600 border-b border-stone-200">
                    <tr>
                        <th class="px-4 py-3 font-medium">Nama &amp; NIK</th>
                        <th class="px-4 py-3 font-medium">Kontak</th>
                        <th class="px-4 py-3 font-medium">Pekerjaan</th>
                        <th class="px-4 py-3 font-medium">Akun Terhubung</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse($penghuni as $p)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $p->nama }}</div>
                                <div class="text-xs text-stone-500">{{ $p->nik }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div>{{ $p->kontak }}</div>
                                @if($p->kontak_darurat)
                                    <div class="text-xs text-stone-500">Darurat: {{ $p->kontak_darurat }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-stone-600">{{ $p->pekerjaan ?? '-' }}</td>
                            <td class="px-4 py-3">
                                @if($p->user)
                                    <div class="flex items-center gap-2">
                                        <span class="px-2 py-0.5 text-xs bg-emerald-50 border border-emerald-200 text-emerald-700 rounded">
                                            {{ $p->user->email }}
                                        </span>
                                        <form action="{{ route('penghuni.lepas-akun', $p) }}" method="POST"
                                              onsubmit="return confirm('Lepas tautan akun dari {{ $p->nama }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-xs text-red-600 hover:underline">
                                                Lepas
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    @if($akunTersedia->isNotEmpty())
                                        <form action="{{ route('penghuni.hubungkan-akun', $p) }}" method="POST" class="flex items-center gap-2">
                                            @csrf
                                            <select name="user_id" required
                                                    class="text-xs border border-stone-300 rounded px-2 py-1 bg-white">
                                                <option value="">Pilih akun...</option>
                                                @foreach($akunTersedia as $akun)
                                                    <option value="{{ $akun->id }}">{{ $akun->email }}</option>
                                                @endforeach
                                            </select>
                                            <button type="submit"
                                                    class="text-xs px-2 py-1 bg-stone-900 text-white rounded hover:bg-stone-700">
                                                Hubungkan
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-stone-400">Belum terhubung</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('penghuni.edit', $p) }}"
                                   class="text-xs font-medium text-stone-700 hover:underline mr-3">Edit</a>
                                <form action="{{ route('penghuni.destroy', $p) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Hapus data {{ $p->nama }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-xs font-medium text-red-600 hover:underline">
                                        Hapus
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-stone-400">
                                Belum ada data penghuni.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>