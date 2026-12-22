<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Tagihan</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-stone-50 text-stone-900 p-6 md:p-10">
    <div class="max-w-6xl mx-auto">
        <div class="flex flex-wrap items-center justify-between gap-4 mb-6">
            <div>
                <h1 class="text-2xl font-semibold tracking-tight">Data Tagihan</h1>
                <p class="text-sm text-stone-500">
                    Generate tagihan otomatis, pantau tunggakan, dan kirim pengingat WhatsApp.
                    @if($totalMenunggak > 0)
                        <span class="text-red-600 font-medium">({{ $totalMenunggak }} menunggak)</span>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('penyewaan.index') }}" class="text-sm text-stone-600 hover:text-stone-900 mr-2">
                    Data Penyewaan
                </a>
                <form action="{{ route('tagihan.cek-tunggakan') }}" method="POST" class="inline">
                    @csrf
                    @method('PATCH')
                    <button type="submit"
                            class="px-3 py-2 text-sm font-medium bg-amber-100 border border-amber-300 text-amber-900 rounded-md hover:bg-amber-200">
                        Cek Tunggakan
                    </button>
                </form>
                <form action="{{ route('tagihan.generate') }}" method="POST" class="inline">
                    @csrf
                    <button type="submit"
                            class="px-4 py-2 text-sm font-medium bg-stone-900 text-white rounded-md hover:bg-stone-700">
                        + Generate Tagihan Bulan Ini
                    </button>
                </form>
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
                        <th class="px-4 py-3 font-medium">Kamar & Penghuni</th>
                        <th class="px-4 py-3 font-medium">Periode</th>
                        <th class="px-4 py-3 font-medium">Nominal</th>
                        <th class="px-4 py-3 font-medium">Jatuh Tempo</th>
                        <th class="px-4 py-3 font-medium">Status</th>
                        <th class="px-4 py-3 font-medium text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-200">
                    @forelse($tagihan as $t)
                        <tr>
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $t->penyewaan->kamar->kode ?? '-' }} — {{ $t->penyewaan->penghuni->nama ?? '-' }}</div>
                                <div class="text-xs text-stone-500">{{ $t->penyewaan->penghuni->kontak ?? '' }}</div>
                            </td>
                            <td class="px-4 py-3">
                                {{ \Carbon\Carbon::parse($t->periode_mulai)->format('d M Y') }} – {{ \Carbon\Carbon::parse($t->periode_akhir)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3">Rp {{ number_format($t->nominal ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-3 text-stone-600">
                                {{ \Carbon\Carbon::parse($t->jatuh_tempo)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-3">
                                @if($t->status_hitung === 'lunas')
                                    <span class="px-2 py-0.5 text-xs bg-emerald-50 border border-emerald-200 text-emerald-700 rounded">
                                        Lunas
                                    </span>
                                @elseif($t->status_hitung === 'menunggak')
                                    <span class="px-2 py-0.5 text-xs bg-red-50 border border-red-200 text-red-700 rounded">
                                        Menunggak
                                    </span>
                                @elseif($t->status_hitung === 'menunggu_verifikasi')
                                    <span class="px-2 py-0.5 text-xs bg-sky-50 border border-sky-200 text-sky-700 rounded">
                                        Menunggu Verifikasi
                                    </span>
                                @else
                                    <span class="px-2 py-0.5 text-xs bg-amber-50 border border-amber-200 text-amber-700 rounded">
                                        Belum Bayar
                                    </span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                @if($t->status_hitung !== 'lunas')
                                    <a href="{{ route('tagihan.wa', $t) }}" target="_blank"
                                       class="text-xs font-medium text-emerald-700 hover:underline mr-3">
                                        Kirim WA
                                    </a>
                                @endif
                                <form action="{{ route('tagihan.destroy', $t) }}" method="POST" class="inline"
                                      onsubmit="return confirm('Hapus tagihan ini?')">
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
                                Belum ada data tagihan. Klik <strong>+ Generate Tagihan Bulan Ini</strong> untuk memulai.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>