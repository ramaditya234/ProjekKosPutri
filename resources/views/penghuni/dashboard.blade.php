@extends('layouts.penyewa')

@section('title', 'Dashboard')

@section('content')
    @php
        $user = auth()->user();
        $namaPengguna = trim((string) ($user?->nama ?? 'Nabila'));
        $namaTampil = $namaPengguna !== '' ? $namaPengguna : 'Nabila';

        // Placeholder sementara sampai dikirim dari controller portal penyewa
        $kamar = $kamar ?? [
            'kode' => 'K-02',
            'tipe' => 'Non-AC 14 m²',
            'lantai' => 'Lantai Bawah',
            'foto' => null, // Isi URL/asset foto kamar bila sudah tersedia
        ];

        $sewa = $sewa ?? [
            'status' => 'Aktif',
            'mulai' => '12 Nov 2026',
        ];

        $tagihanTerbaru = $tagihanTerbaru ?? [
            'periode' => 'Desember 2026',
            'jatuh_tempo' => '12 Des 2026',
            'keterangan_tempo' => 'Tagihan periode Desember',
            'status' => 'BELUM DIBAYAR',
            'total' => 800000,
            'dibayar' => 0,
            'sisa' => 800000,
            'url' => null,
        ];

        $periodeRiwayatLabel = $periodeRiwayatLabel ?? 'Periode Tahun 2026';

        $riwayatPembayaran = $riwayatPembayaran ?? [
            [
                'periode' => 'November 2026',
                'tanggal_transfer' => '12 Nov 2026',
                'nominal' => 800000,
                'status' => 'DISETUJUI',
                'bukti_url' => null,
            ],
            [
                'periode' => 'Oktober 2026',
                'tanggal_transfer' => '11 Okt 2026',
                'nominal' => 800000,
                'status' => 'DISETUJUI',
                'bukti_url' => null,
            ],
        ];

        $tagihanRouteExists = \Illuminate\Support\Facades\Route::has('penyewa.tagihan.index');
        $kamarRouteExists = \Illuminate\Support\Facades\Route::has('penyewa.kamar.index');

        $tagihanUrl = $tagihanTerbaru['url'] ?? ($tagihanRouteExists ? route('penyewa.tagihan.index') : '#');
        $riwayatUrl = $tagihanRouteExists ? route('penyewa.tagihan.index') : '#';
        $kamarUrl = $kamarRouteExists ? route('penyewa.kamar.index') : '#';
    @endphp

    <div class="space-y-6">
        {{-- Sapaan --}}
        <div>
            <h2 class="font-display text-2xl font-normal tracking-tight text-stone-950 sm:text-3xl lg:text-4xl">
                Selamat datang, {{ $namaTampil }}
            </h2>
            <p class="mt-2 text-sm text-neutral-600 sm:text-base">
                Pantau informasi kamar, masa sewa, dan tagihan di sini.
            </p>
        </div>

        {{-- 3 Kartu Ringkasan KPI --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:gap-5">
            <div class="flex min-h-[140px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">KAMAR SAYA</p>
                    <p class="mt-3 font-display text-2xl font-semibold text-stone-950">{{ $kamar['kode'] }}</p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">{{ $kamar['tipe'] }}</p>
            </div>

            <div class="flex min-h-[140px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">SEWA BERJALAN</p>
                    <p class="mt-3 font-display text-2xl font-semibold text-stone-950">{{ $sewa['status'] }}</p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">Mulai {{ $sewa['mulai'] }}</p>
            </div>

            <div class="flex min-h-[140px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5 sm:col-span-2 lg:col-span-1">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">JATUH TEMPO TAGIHAN</p>
                    <p class="mt-3 font-display text-2xl font-semibold text-stone-950">{{ $tagihanTerbaru['jatuh_tempo'] }}</p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">{{ $tagihanTerbaru['keterangan_tempo'] }}</p>
            </div>
        </div>

        {{-- Tagihan Terbaru & Kamar Saya --}}
        <div class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            {{-- Kartu Tagihan Terbaru --}}
            <section class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5 xl:col-span-8">
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-neutral-200 pb-4">
                        <div>
                            <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                                Tagihan terbaru
                            </h3>
                            <p class="mt-0.5 text-xs text-neutral-500">
                                Periode {{ $tagihanTerbaru['periode'] }}
                            </p>
                        </div>

                        <x-status-badge :status="$tagihanTerbaru['status']" />
                    </div>

                    <div class="grid grid-cols-1 gap-4 py-5 sm:grid-cols-3">
                        <div>
                            <p class="text-xs font-semibold tracking-wide text-neutral-500">TOTAL TAGIHAN</p>
                            <p class="mt-2 font-display text-xl font-semibold text-stone-950">
                                Rp{{ number_format((int) $tagihanTerbaru['total'], 0, ',', '.') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold tracking-wide text-neutral-500">DIBAYAR</p>
                            <p class="mt-2 font-display text-xl font-semibold text-stone-950">
                                Rp{{ number_format((int) $tagihanTerbaru['dibayar'], 0, ',', '.') }}
                            </p>
                        </div>

                        <div>
                            <p class="text-xs font-semibold tracking-wide text-neutral-500">SISA TAGIHAN</p>
                            <p class="mt-2 font-display text-xl font-semibold text-stone-950">
                                Rp{{ number_format((int) $tagihanTerbaru['sisa'], 0, ',', '.') }}
                            </p>
                        </div>
                    </div>
                </div>

                <div class="pt-1">
                    <a
                        href="{{ $tagihanUrl }}"
                        @if($tagihanUrl === '#') title="Route penyewa.tagihan.index belum dibuat" @endif
                        class="btn-aisya-dark inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-7 text-sm font-medium text-white transition hover:opacity-90 sm:w-auto"
                    >
                        Lihat Tagihan
                    </a>
                </div>
            </section>

            {{-- Kartu Kamar Saya --}}
            <section class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5 xl:col-span-4">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Kamar saya
                    </h3>

                    <div class="mt-4 flex items-center gap-4">
                        <div class="flex h-28 w-24 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-neutral-100 text-neutral-400 sm:h-32 sm:w-28">
                            @if(!empty($kamar['foto']))
                                <img
                                    src="{{ $kamar['foto'] }}"
                                    alt="Foto kamar {{ $kamar['kode'] }}"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                                </svg>
                            @endif
                        </div>

                        <div class="min-w-0 flex-1 space-y-1.5">
                            <p class="font-display text-base font-semibold leading-snug text-stone-950">
                                {{ $kamar['tipe'] }} {{ $kamar['kode'] }}
                            </p>
                            <p class="text-sm text-neutral-600">
                                Status Sewa: {{ $sewa['status'] }}
                            </p>
                            <p class="text-sm text-neutral-600">
                                {{ $kamar['lantai'] }}
                            </p>
                        </div>
                    </div>
                </div>

                <a
                    href="{{ $kamarUrl }}"
                    @if($kamarUrl === '#') title="Route penyewa.kamar.index belum dibuat" @endif
                    class="btn-aisya-dark mt-5 inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90"
                >
                    Lihat Detail
                </a>
            </section>
        </div>

        {{-- Riwayat Pembayaran --}}
        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Riwayat Pembayaran
                    </h3>
                    <p class="mt-0.5 text-xs text-neutral-500">{{ $periodeRiwayatLabel }}</p>
                </div>

                <a
                    href="{{ $riwayatUrl }}"
                    @if($riwayatUrl === '#') title="Route penyewa.tagihan.index belum dibuat" @endif
                    class="text-sm font-medium text-stone-950 underline underline-offset-4 transition hover:text-neutral-600"
                >
                    Lihat semua
                </a>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[680px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th class="w-12 px-3 py-3 text-center">NO</th>
                            <th class="px-3 py-3">PERIODE</th>
                            <th class="px-3 py-3">TANGGAL TRANSFER</th>
                            <th class="px-3 py-3">NOMINAL</th>
                            <th class="px-3 py-3">VERIFIKASI</th>
                            <th class="px-3 py-3">BUKTI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
                        @forelse($riwayatPembayaran as $index => $item)
                            @php
                                $buktiUrl = !empty($item['bukti_url']) ? $item['bukti_url'] : '#';
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-3 py-3.5 text-center font-semibold text-neutral-500">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    {{ $item['periode'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-neutral-700">
                                    {{ $item['tanggal_transfer'] }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap font-medium">
                                    Rp{{ number_format((int) $item['nominal'], 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <x-status-badge :status="$item['status']" />
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <a
                                        href="{{ $buktiUrl }}"
                                        @if($buktiUrl === '#') title="Route bukti pembayaran belum dibuat" @endif
                                        class="text-sm font-medium text-stone-950 underline underline-offset-4 transition hover:text-neutral-600"
                                    >
                                        Lihat bukti
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-3 py-8 text-center text-sm text-neutral-500">
                                    Belum ada riwayat pembayaran.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </div>
@endsection