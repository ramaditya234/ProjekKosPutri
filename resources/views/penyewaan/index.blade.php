@extends('layouts.app')

@section('title', 'Manajemen Penyewaan')

@section('content')
    @php
        $totalPendapatanLabel = $totalPendapatan >= 1000000
            ? 'Rp'.number_format($totalPendapatan / 1000000, 1, ',', '.').' Jt'
            : 'Rp'.number_format($totalPendapatan, 0, ',', '.');

        $kartuRingkasan = [
            [
                'label' => 'KAMAR TERISI',
                'nilai' => $jumlahKamarTerisi,
                'deskripsi' => 'Kamar sedang ditempati',
                'warna' => 'text-stone-950',
            ],
            [
                'label' => 'KAMAR TERSEDIA',
                'nilai' => $jumlahKamarTersedia,
                'deskripsi' => 'Kamar siap disewakan',
                'warna' => 'text-stone-950',
            ],
            [
                'label' => 'SEGERA JATUH TEMPO',
                'nilai' => $segeraJatuhTempo.' Orang',
                'deskripsi' => 'Masa sewa berakhir dalam 7 hari',
                'warna' => 'text-red-600',
            ],
            [
                'label' => 'TOTAL PENDAPATAN',
                'nilai' => $totalPendapatanLabel,
                'deskripsi' => 'Pembayaran terverifikasi bulan ini',
                'warna' => 'text-emerald-700',
            ],
        ];
    @endphp

    <div class="space-y-6">
        <header>
            <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl lg:text-4xl">
                Manajemen Penyewaan
            </h1>
            <p class="mt-2 text-sm text-neutral-500">Kelola data penyewaan dan masa tinggal penghuni.</p>
        </header>

        <section aria-label="Ringkasan penyewaan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 2xl:grid-cols-4">
            @foreach($kartuRingkasan as $kartu)
                <article class="flex min-h-36 flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                    <div>
                        <h2 class="text-xs font-semibold tracking-wide text-neutral-500">{{ $kartu['label'] }}</h2>
                        <p class="mt-3 font-display text-2xl font-semibold {{ $kartu['warna'] }}">{{ $kartu['nilai'] }}</p>
                    </div>
                    <p class="mt-4 text-xs text-neutral-500">{{ $kartu['deskripsi'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white">
            <div class="flex flex-col gap-4 border-b border-neutral-200 p-5 xl:flex-row xl:items-center xl:justify-between">
                <div>
                    <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Daftar Penyewaan</h2>
                    <p class="mt-1 text-xs text-neutral-500">Cari penyewa atau unit, lalu saring berdasarkan status.</p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <form method="GET" action="{{ route('penyewaan.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label for="q" class="sr-only">Cari nama penghuni atau unit</label>
                        <input
                            id="q"
                            name="q"
                            type="search"
                            value="{{ $search }}"
                            placeholder="Cari penghuni atau unit"
                            class="h-10 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200 sm:w-64"
                        >

                        <label for="status" class="sr-only">Filter status penyewaan</label>
                        <select
                            id="status"
                            name="status"
                            class="h-10 rounded-full border border-black/20 bg-white px-4 text-sm text-stone-800 outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                        >
                            <option value="semua" @selected($status === 'semua')>Semua status</option>
                            <option value="aktif" @selected($status === 'aktif')>Aktif</option>
                            <option value="selesai" @selected($status === 'selesai')>Selesai</option>
                            <option value="dibatalkan" @selected($status === 'dibatalkan')>Dibatalkan</option>
                        </select>

                        <button type="submit" class="h-10 rounded-full border border-neutral-300 px-4 text-sm font-medium text-stone-800 transition hover:bg-neutral-100">
                            Terapkan
                        </button>
                    </form>

                    <a href="{{ route('penyewaan.create') }}" class="btn-aisya-dark inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full border border-black/20 px-5 text-sm font-medium text-white transition hover:opacity-90">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                        Tambah Sewa
                    </a>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-b border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th scope="col" class="w-14 px-3 py-4 text-center">NO</th>
                            <th scope="col" class="min-w-36 px-3 py-4">PENYEWA</th>
                            <th scope="col" class="w-24 px-3 py-4">UNIT</th>
                            <th scope="col" class="w-24 px-3 py-4 text-center">DURASI</th>
                            <th scope="col" class="w-36 px-3 py-4">NOMINAL</th>
                            <th scope="col" class="min-w-48 px-3 py-4">PERIODE SEWA</th>
                            <th scope="col" class="w-36 px-3 py-4">STATUS</th>
                            <th scope="col" class="w-32 px-3 py-4 text-center">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
                        @forelse($penyewaan as $index => $sewa)
                            @php
                                $tanggalMulai = $sewa->mulai->copy();
                                $tanggalAkhir = $sewa->selesai?->copy()
                                    ?? $tanggalMulai->copy()->addMonthsNoOverflow((int) $sewa->masa_sewa);
                                $tanggalAkhirKontrak = $tanggalMulai->copy()->addMonthsNoOverflow((int) $sewa->masa_sewa);
                                $akanHabis = $sewa->status === 'aktif'
                                    && $tanggalAkhirKontrak->greaterThanOrEqualTo(today())
                                    && $tanggalAkhirKontrak->lessThanOrEqualTo(today()->addDays(7));
                                $labelStatus = match ($sewa->status) {
                                    'aktif' => $akanHabis ? 'AKAN HABIS' : 'AKTIF',
                                    'selesai' => 'SELESAI',
                                    default => 'DIBATALKAN',
                                };
                                $kelasStatus = match ($sewa->status) {
                                    'aktif' => $akanHabis ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800',
                                    'selesai' => 'bg-neutral-100 text-neutral-600',
                                    default => 'bg-rose-100 text-rose-700',
                                };
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-3 py-4 text-center text-sm font-semibold text-neutral-500">
                                    {{ $penyewaan->firstItem() + $index }}
                                </td>
                                <td class="px-3 py-4">
                                    <p class="font-medium">{{ $sewa->penghuni->nama ?? 'Penghuni dihapus' }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $sewa->penghuni->kontak ?? '' }}</p>
                                </td>
                                <td class="px-3 py-4">
                                    <p class="font-medium">{{ $sewa->kamar->kode ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $sewa->kamar->kelasKamar->nama ?? '' }}</p>
                                </td>
                                <td class="px-3 py-4 text-center">{{ $sewa->masa_sewa }} bln</td>
                                <td class="px-3 py-4 whitespace-nowrap font-medium">Rp{{ number_format($sewa->tarif, 0, ',', '.') }}</td>
                                <td class="px-3 py-4 whitespace-nowrap text-neutral-700">
                                    {{ $tanggalMulai->locale('id')->translatedFormat('d M') }} - {{ $tanggalAkhir->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-3 py-4">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-[11px] font-bold {{ $kelasStatus }}">
                                        {{ $labelStatus }}
                                    </span>
                                </td>
                                <td class="px-3 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($sewa->status === 'aktif')
                                            <form action="{{ route('penyewaan.selesaikan', $sewa) }}" method="POST" onsubmit="return confirm('Selesaikan penyewaan kamar {{ $sewa->kamar->kode ?? '' }} oleh {{ $sewa->penghuni->nama ?? '' }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" aria-label="Selesaikan penyewaan" title="Selesaikan penyewaan" class="flex h-8 w-8 items-center justify-center rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 transition hover:bg-emerald-100">
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                        <path d="m5 10 3.2 3.2L15.5 6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @endif

                                        @if($sewa->tagihan_count === 0)
                                            <form action="{{ route('penyewaan.destroy', $sewa) }}" method="POST" onsubmit="return confirm('Hapus catatan penyewaan ini?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" aria-label="Hapus penyewaan" title="Hapus penyewaan" class="flex h-8 w-8 items-center justify-center rounded-lg border border-rose-200 bg-rose-50 text-rose-700 transition hover:bg-rose-100">
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                        <path d="M4.5 6h11m-9.5 0 .6 10h7.8L15 6M8 6V4h4v2m-3 3v4m2-4v4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" aria-label="Penyewaan memiliki tagihan" title="Tidak dapat dihapus karena memiliki riwayat tagihan" disabled class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg border border-neutral-200 bg-neutral-100 text-neutral-400">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M4.5 6h11m-9.5 0 .6 10h7.8L15 6M8 6V4h4v2m-3 3v4m2-4v4" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-14 text-center">
                                    <p class="font-medium text-stone-800">Belum ada data penyewaan</p>
                                    <p class="mt-1 text-sm text-neutral-500">Coba ubah pencarian atau tambahkan penyewaan baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-neutral-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-neutral-500">
                    Menampilkan {{ $penyewaan->count() }} dari {{ $penyewaan->total() }} penyewaan
                </p>
                <div>{{ $penyewaan->onEachSide(1)->links() }}</div>
            </div>
        </section>
    </div>
@endsection