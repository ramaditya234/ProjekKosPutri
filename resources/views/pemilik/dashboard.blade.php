@extends('layouts.app')

@section('title', 'Dashboard Pemilik')

@section('content')
    @php
        $namaPengguna = auth()->user()?->nama ?? 'Pemilik Kos';

        // Placeholder sementara — siap diganti data asli dari Controller
        $periodeLabel = $periodeLabel ?? 'Periode Berjalan';
        $kamarTersedia = $kamarTersedia ?? 6;
        $kamarTerisi = $kamarTerisi ?? 15;
        $totalKamar = $totalKamar ?? ($kamarTersedia + $kamarTerisi);
        $persenHunian = $totalKamar > 0 ? round(($kamarTerisi / $totalKamar) * 100, 1) : 0;
        $menungguVerifikasi = $menungguVerifikasi ?? 2;
        $jumlahMenunggak = $jumlahMenunggak ?? 3;
        $nominalMenunggak = $nominalMenunggak ?? 2700000;
        $penerimaanBerjalan = $penerimaanBerjalan ?? 9600000;

        $sewaSegeraBerakhir = $sewaSegeraBerakhir ?? [
            [
                'nama' => 'Contoh Penghuni A',
                'unit' => 'K-03',
                'berakhir' => '5 hari lagi',
                'status' => 'Segera Berakhir',
            ],
            [
                'nama' => 'Contoh Penghuni B',
                'unit' => 'K-11',
                'berakhir' => '12 hari lagi',
                'status' => 'Aktif',
            ],
        ];

        $penyewaanUrl = \Illuminate\Support\Facades\Route::has('penyewaan.index')
            ? route('penyewaan.index')
            : '#';
        $laporanUrl = \Illuminate\Support\Facades\Route::has('pemilik.laporan.index')
            ? route('pemilik.laporan.index')
            : '#';
    @endphp

    <div class="space-y-6">
        {{-- Sapaan --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl lg:text-4xl">
                    Dashboard Pemilik
                </h2>
                <p class="mt-2 text-sm text-neutral-500">
                    Selamat datang, {{ $namaPengguna }}. Ringkasan kondisi hunian, verifikasi, dan penerimaan saat ini.
                </p>
            </div>

            <a
                href="{{ $laporanUrl }}"
                @if($laporanUrl === '#') title="Route pemilik.laporan.index belum dibuat" @endif
                class="btn-aisya-dark inline-flex h-11 items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90"
            >
                Buka laporan periode
            </a>
        </div>

        {{-- 4 Kartu Ringkasan KPI (FR-20) --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
            <div class="flex min-h-[140px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">
                        KAMAR TERSEDIA
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-stone-950">
                        {{ $kamarTersedia }}
                    </p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">
                    Dari {{ $totalKamar }} total unit kamar
                </p>
            </div>

            <div class="flex min-h-[140px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">
                        KAMAR TERISI
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-stone-950">
                        {{ $kamarTerisi }}
                    </p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">
                    Tingkat hunian {{ number_format($persenHunian, 1, ',', '.') }}%
                </p>
            </div>

            <div class="flex min-h-[140px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">
                        MENUNGGU VERIFIKASI
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-amber-800">
                        {{ $menungguVerifikasi }}
                    </p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">
                    Bukti transfer dalam antrean Admin
                </p>
            </div>

            <div class="flex min-h-[140px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">
                        TAGIHAN MENUNGGAK
                    </p>
                    <p class="mt-3 font-display text-3xl font-semibold text-red-700">
                        {{ $jumlahMenunggak }}
                    </p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">
                    Total Rp{{ number_format($nominalMenunggak, 0, ',', '.') }} belum lunas
                </p>
            </div>
        </div>

        {{-- Ringkasan Masa Sewa Aktif & Segera Berakhir --}}
        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Pemantauan Masa Sewa
                    </h3>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        Daftar penyewaan aktif yang mendekati batas masa sewa (baca saja).
                    </p>
                </div>

                <a
                    href="{{ $penyewaanUrl }}"
                    @if($penyewaanUrl === '#') title="Route penyewaan.index belum dibuat" @endif
                    class="text-sm font-medium text-stone-950 underline underline-offset-4 transition hover:text-neutral-600"
                >
                    Lihat semua penyewaan
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th class="w-12 px-3 py-3 text-center">NO</th>
                            <th class="px-3 py-3">PENGHUNI</th>
                            <th class="px-3 py-3">UNIT</th>
                            <th class="px-3 py-3">SISA MASA SEWA</th>
                            <th class="px-3 py-3">STATUS</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
                        @forelse($sewaSegeraBerakhir as $index => $sewa)
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-3 py-3.5 text-center font-semibold text-neutral-500">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-3 py-3.5 font-medium whitespace-nowrap">
                                    {{ $sewa['nama'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    {{ $sewa['unit'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-neutral-700">
                                    {{ $sewa['berakhir'] }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $sewa['status'] === 'Segera Berakhir' ? 'bg-amber-100 text-amber-800' : 'bg-emerald-100 text-emerald-800' }}">
                                        {{ $sewa['status'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-8 text-center text-sm text-neutral-500">
                                    Belum ada data penyewaan yang perlu dipantau.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2 Kartu Aksi Bawah (hanya menuju rute aman bagi Pemilik) --}}
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <section class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Penerimaan Pembayaran
                    </h3>
                    <p class="mt-0.5 text-xs text-neutral-500">{{ $periodeLabel }}</p>

                    <div class="mt-4 border-y border-neutral-200 py-4">
                        <p class="text-xs font-semibold tracking-wide text-neutral-500">
                            PEMBAYARAN TERVERIFIKASI
                        </p>
                        <p class="mt-2 font-display text-2xl font-semibold text-emerald-700">
                            Rp{{ number_format($penerimaanBerjalan, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <a
                    href="{{ $laporanUrl }}"
                    @if($laporanUrl === '#') title="Route pemilik.laporan.index belum dibuat" @endif
                    class="btn-aisya-dark mt-5 inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90"
                >
                    Lihat laporan keuangan &amp; ekspor
                </a>
            </section>

            <section class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Tunggakan &amp; Okupansi
                    </h3>
                    <p class="mt-0.5 text-xs text-neutral-500">Pantau rincian penuh per periode di halaman Laporan</p>

                    <div class="mt-4 border-y border-neutral-200 py-4">
                        <p class="text-xs font-semibold tracking-wide text-neutral-500">
                            RINGKASAN TUNGGAKAN
                        </p>
                        <p class="mt-2 font-display text-2xl font-semibold text-red-700">
                            {{ $jumlahMenunggak }} Tagihan · Rp{{ number_format($nominalMenunggak, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <a
                    href="{{ $penyewaanUrl }}"
                    @if($penyewaanUrl === '#') title="Route penyewaan.index belum dibuat" @endif
                    class="btn-aisya-dark mt-5 inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90"
                >
                    Pantau daftar penyewaan
                </a>
            </section>
        </div>
    </div>
@endsection