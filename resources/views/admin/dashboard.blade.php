@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    @php
        $namaPengguna = auth()->user()?->nama ?? 'Admin Kos';

        // Placeholder sementara sampai dikirim dari DashboardController
        $stats = $stats ?? [
            ['label' => 'KAMAR TERSEDIA', 'value' => 10, 'desc' => 'Kamar siap disewakan'],
            ['label' => 'KAMAR TERISI', 'value' => 12, 'desc' => 'Kamar sedang ditempati'],
            ['label' => 'MENUNGGU VERIFIKASI', 'value' => 2, 'desc' => 'Bukti pembayaran masuk'],
            ['label' => 'TAGIHAN MENUNGGAK', 'value' => 3, 'desc' => 'Lewat jatuh tempo'],
        ];

        $recentPayments = $recentPayments ?? [
            [
                'nama' => 'Oki',
                'unit' => 'K-03',
                'periode' => '22 Okt – 22 Nov 2026',
                'tanggal_transfer' => '21 Nov 2026',
                'nominal' => 1000000,
                'status' => 'MENUNGGU',
            ],
            [
                'nama' => 'Kaliya Zonati',
                'unit' => 'K-20',
                'periode' => '22 Okt – 22 Nov 2026',
                'tanggal_transfer' => '21 Nov 2026',
                'nominal' => 1000000,
                'status' => 'MENUNGGU',
            ],
            [
                'nama' => 'Irma',
                'unit' => 'K-19',
                'periode' => '19 Nov – 19 Des 2026',
                'tanggal_transfer' => '20 Nov 2026',
                'nominal' => 800000,
                'status' => 'DISETUJUI',
            ],
            [
                'nama' => 'Putri Nabila',
                'unit' => 'K-02',
                'periode' => '12 Nov – 12 Des 2026',
                'tanggal_transfer' => '12 Nov 2026',
                'nominal' => 800000,
                'status' => 'DISETUJUI',
            ],
        ];

        $periodeLabel = $periodeLabel ?? 'Periode Desember 2026';
        $totalPenerimaan = $totalPenerimaan ?? 9600000;
        $jumlahMenunggak = $jumlahMenunggak ?? 3;

        $pembayaranUrl = \Illuminate\Support\Facades\Route::has('verifikasi.index')
            ? route('verifikasi.index')
            : '#';
        $penerimaanUrl = \Illuminate\Support\Facades\Route::has('admin.laporan.index')
            ? route('admin.laporan.index')
            : $pembayaranUrl;
        $penerimaanLabel = 'Lihat laporan keuangan';
        $tagihanUrl = \Illuminate\Support\Facades\Route::has('tagihan.index')
            ? route('tagihan.index')
            : '#';
    @endphp

    <div class="space-y-6">
        {{-- Sapaan --}}
        <div>
            <h2 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">
                Selamat datang, {{ $namaPengguna }}
            </h2>
            <p class="mt-1.5 text-sm text-neutral-500">
                Pantau kamar, tagihan, dan pembayaran dalam satu tempat.
            </p>
        </div>

        {{-- 4 Kartu Ringkasan KPI --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
            @foreach($stats as $item)
                <div class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                    <div>
                        <p class="text-xs font-semibold tracking-wide text-neutral-500">
                            {{ $item['label'] }}
                        </p>
                        <p class="mt-2.5 font-display text-2xl font-semibold text-stone-950">
                            {{ $item['value'] }}
                        </p>
                    </div>
                    <p class="mt-3 text-xs text-neutral-500">
                        {{ $item['desc'] }}
                    </p>
                </div>
            @endforeach
        </div>

        {{-- Ringkasan Bukti Pembayaran Terbaru --}}
        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Daftar Bukti Pembayaran
                    </h3>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        Pengajuan transfer terbaru — prioritas status menunggu verifikasi.
                    </p>
                </div>

                <a
                    href="{{ $pembayaranUrl }}"
                    @if($pembayaranUrl === '#') title="Route verifikasi.index belum dibuat" @endif
                    class="text-sm font-medium text-stone-950 underline underline-offset-4 transition hover:text-neutral-600"
                >
                    Lihat semua
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[720px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th class="w-12 px-3 py-3 text-center">NO</th>
                            <th class="px-3 py-3">PENYEWA</th>
                            <th class="px-3 py-3">UNIT</th>
                            <th class="px-3 py-3">PERIODE SEWA</th>
                            <th class="px-3 py-3">TANGGAL TRANSFER</th>
                            <th class="px-3 py-3">NOMINAL</th>
                            <th class="px-3 py-3">STATUS</th>
                            <th class="px-3 py-3 text-right">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
                        @forelse($recentPayments as $index => $payment)
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-3 py-3.5 text-center text-neutral-500 font-semibold">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-3 py-3.5 font-medium whitespace-nowrap">
                                    {{ $payment['nama'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    {{ $payment['unit'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-neutral-700">
                                    {{ $payment['periode'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-neutral-700">
                                    {{ $payment['tanggal_transfer'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap font-medium">
                                    Rp{{ number_format($payment['nominal'], 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <x-status-badge :status="$payment['status']" />
                                </td>
                                <td class="px-3 py-3.5 text-right">
                                    <a
                                        href="{{ $pembayaranUrl }}"
                                        @if($pembayaranUrl === '#') title="Route verifikasi.index belum dibuat" @endif
                                        class="text-sm font-medium text-stone-950 underline underline-offset-4 transition hover:text-neutral-600"
                                    >
                                        Periksa
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-8 text-center text-sm text-neutral-500">
                                    Belum ada bukti pembayaran masuk.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        {{-- 2 Kartu Aksi Bawah --}}
        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            {{-- Penerimaan Pembayaran --}}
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
                            Rp{{ number_format($totalPenerimaan, 0, ',', '.') }}
                        </p>
                    </div>
                </div>

                <a
                    href="{{ $penerimaanUrl }}"
                    @if($penerimaanUrl === '#') title="Route tujuan belum dibuat" @endif
                    class="btn-aisya-dark mt-5 inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90"
                >
                    {{ $penerimaanLabel }}
                </a>
            </section>

            {{-- Tagihan Menunggak --}}
            <section class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Tagihan Menunggak
                    </h3>
                    <p class="mt-0.5 text-xs text-neutral-500">Tagihan yang melewati jatuh tempo</p>

                    <div class="mt-4 border-y border-neutral-200 py-4">
                        <p class="text-xs font-semibold tracking-wide text-neutral-500">
                            JUMLAH TAGIHAN
                        </p>
                        <p class="mt-2 font-display text-2xl font-semibold text-red-700">
                            {{ $jumlahMenunggak }} Tagihan
                        </p>
                    </div>
                </div>

                <a
                    href="{{ $tagihanUrl }}"
                    @if($tagihanUrl === '#') title="Route tagihan.index belum dibuat" @endif
                    class="btn-aisya-dark mt-5 inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90"
                >
                    Lihat tagihan
                </a>
            </section>
        </div>
    </div>
@endsection