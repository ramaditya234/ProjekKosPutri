<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Penyewaan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-50 text-stone-900 p-6 md:p-10">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Data Penyewaan</h1>
                <p class="text-sm text-stone-500">Catat penyewaan baru dan selesaikan masa sewa penghuni.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('penghuni.index') }}" class="text-sm text-stone-600 hover:text-stone-900">
                    Data Penghuni
                </a>
                <a href="{{ route('penyewaan.create') }}"
                   class="px-4 py-2 text-sm font-medium bg-stone-900 text-white rounded-md hover:bg-stone-700">
                    + Catat Sewa
                </a>
            </div>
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
                        <th class="px-4 py-3 font-medium">Kamar</th>
                        <th class="px-4 py-3 font-medium">Penghuni</th>
                        <th class="px-4 py-3 font-medium">Periode</th>
                        <th class="px-4 py-3 font-medium">Harga Sewa</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse($penyewaan as $s)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $s->kamar->kode ?? '-' }}</div>
                                <div class="text-xs text-stone-500">{{ $s->kamar->kelasKamar->nama ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $s->penghuni->nama ?? '-' }}</div>
                                <div class="text-xs text-stone-500">{{ $s->penghuni->kontak ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3 text-stone-600">
                                <div>Masuk: {{ \Carbon\Carbon::parse($s->mulai)->format('d M Y') }}</div>
                                @if($s->selesai)
                                    <div class="text-xs text-stone-500">Keluar: {{ \Carbon\Carbon::parse($s->selesai)->format('d M Y') }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                Rp {{ number_format($s->harga_sewa ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-3">
                                @if($s->status === 'aktif')
                                    <span class="px-2 py-0.5 text-xs bg-emerald-50 border border-emerald-200 text-emerald-700 rounded">
                                        Aktif
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-xs bg-stone-100 border border-stone-200 text-stone-600 rounded">
                                        Selesai
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($s->status === 'aktif')
                                    <form action="{{ route('penyewaan.selesaikan', $s) }}" method="POST" class="inline mr-3"
                                          onsubmit="return confirm('Selesaikan sewa kamar {{ $s->kamar->kode ?? '' }} oleh {{ $s->penghuni->nama ?? '' }}?')">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="text-xs font-medium text-emerald-700 hover:underline">
                                            Selesaikan
                                        </button>
                                    </form>
                                @endif
                                <form action="{{ route('penyewaan.destroy', $s) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Hapus catatan penyewaan ini?')">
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
                            <td colspan="6" class="px-4 py-8 text-center text-stone-400">
                                Belum ada data penyewaan.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>