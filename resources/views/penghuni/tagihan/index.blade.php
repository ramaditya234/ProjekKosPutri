@extends('layouts.penyewa')

@section('title', 'Tagihan & Pembayaran')

@section('content')
    @php
        // Placeholder sementara sampai dikirim dari controller khusus penghuni (terfilter penghuni_id login)
        $tagihanTerbaru = $tagihanTerbaru ?? [
            'id' => null,
            'periode_label' => 'Periode Desember 2026',
            'kamar' => 'Non-AC 14 m² K-02',
            'periode_sewa' => '12 Nov – 12 Des 2026',
            'jatuh_tempo' => '12 Desember 2026',
            'nominal' => 800000,
            'sudah_dibayar' => 0,
            'sisa_tagihan' => 800000,
            'status' => 'menunggak',
        ];

        $tahunLabel = $tahunLabel ?? 'Periode Tahun 2026';

        $riwayatPembayaran = $riwayatPembayaran ?? [
            [
                'id' => null,
                'periode' => 'November 2026',
                'tanggal_transfer' => '12 Nov 2026',
                'nominal' => 800000,
                'status' => 'disetujui',
                'alasan' => null,
            ],
            [
                'id' => null,
                'periode' => 'Oktober 2026',
                'tanggal_transfer' => '11 Okt 2026',
                'nominal' => 800000,
                'status' => 'disetujui',
                'alasan' => null,
            ],
        ];

        $normalisasiStatus = static function (?string $status): string {
            $kunci = strtolower(trim(str_replace('_', ' ', (string) $status)));

            return $kunci === 'terlambat' ? 'menunggak' : $kunci;
        };

        $totalTagihan = (int) ($tagihanTerbaru['nominal'] ?? 0);
        $sudahDibayar = (int) ($tagihanTerbaru['sudah_dibayar'] ?? 0);
        $sisaTagihan = (int) ($tagihanTerbaru['sisa_tagihan'] ?? max(0, $totalTagihan - $sudahDibayar));
        $statusTagihan = $tagihanTerbaru ? $normalisasiStatus($tagihanTerbaru['status'] ?? '') : '';

        $createBuktiRouteExists = \Illuminate\Support\Facades\Route::has('penyewa.pembayaran.create');
        $konfirmasiUrl = ($createBuktiRouteExists && ! empty($tagihanTerbaru['id']))
            ? route('penyewa.pembayaran.create', $tagihanTerbaru['id'])
            : '#';

        $lihatBuktiRouteExists = \Illuminate\Support\Facades\Route::has('penyewa.pembayaran.bukti');
    @endphp

    <div class="space-y-6">
        {{-- Judul Halaman --}}
        <div>
            <h2 class="font-display text-2xl font-semibold tracking-tight text-stone-950 sm:text-3xl lg:text-4xl">
                Tagihan & Pembayaran
            </h2>
            <p class="mt-2 text-sm text-zinc-500">
                Pantau tagihan dan riwayat pembayaran sewa kamar kamu
            </p>
        </div>

        {{-- 3 Kartu Ringkasan KPI --}}
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-3 lg:gap-5">
            <div class="flex min-h-[136px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">
                        TOTAL TAGIHAN
                    </p>
                    <p class="mt-3 font-display text-2xl font-semibold text-stone-950">
                        Rp{{ number_format($totalTagihan, 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">
                    {{ $tagihanTerbaru['periode_label'] ?? 'Belum ada tagihan' }}
                </p>
            </div>

            <div class="flex min-h-[136px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">
                        SUDAH DIBAYAR
                    </p>
                    <p class="mt-3 font-display text-2xl font-semibold text-stone-950">
                        Rp{{ number_format($sudahDibayar, 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">
                    Pembayaran terverifikasi
                </p>
            </div>

            <div class="flex min-h-[136px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <p class="text-xs font-semibold tracking-wide text-neutral-500">
                        SISA TAGIHAN
                    </p>
                    <p class="mt-3 font-display text-2xl font-semibold text-stone-950">
                        Rp{{ number_format($sisaTagihan, 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">
                    {{ ! empty($tagihanTerbaru['jatuh_tempo']) ? 'Jatuh tempo ' . $tagihanTerbaru['jatuh_tempo'] : 'Tidak ada jatuh tempo aktif' }}
                </p>
            </div>
        </div>

        {{-- Kartu Tagihan Terbaru --}}
        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4">
                <div>
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Tagihan terbaru
                    </h3>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        {{ $tagihanTerbaru['periode_label'] ?? 'Belum ada tagihan diterbitkan' }}
                    </p>
                </div>

                @if($tagihanTerbaru && $statusTagihan !== '')
                    <x-status-badge :status="$statusTagihan" class="px-4 py-1.5" />
                @endif
            </div>

            @if($tagihanTerbaru)
                {{-- Header Kolom Desktop --}}
                <div class="hidden grid-cols-4 gap-6 border-y border-neutral-200 py-3 text-xs font-semibold tracking-wide text-neutral-500 sm:grid">
                    <div>KAMAR</div>
                    <div>PERIODE SEWA</div>
                    <div>JATUH TEMPO</div>
                    <div>TOTAL TAGIHAN</div>
                </div>

                {{-- Nilai Tagihan (Responsif: 2 kolom di ponsel, 4 kolom di desktop) --}}
                <dl class="grid grid-cols-2 gap-4 border-y border-neutral-200 py-4 text-sm sm:grid-cols-4 sm:gap-6 sm:border-t-0">
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-neutral-500 sm:hidden">KAMAR</dt>
                        <dd class="mt-1 font-semibold text-stone-950 sm:mt-0">{{ $tagihanTerbaru['kamar'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-neutral-500 sm:hidden">PERIODE SEWA</dt>
                        <dd class="mt-1 font-semibold text-stone-950 sm:mt-0">{{ $tagihanTerbaru['periode_sewa'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-neutral-500 sm:hidden">JATUH TEMPO</dt>
                        <dd class="mt-1 font-semibold text-stone-950 sm:mt-0">{{ $tagihanTerbaru['jatuh_tempo'] ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-[11px] font-semibold tracking-wide text-neutral-500 sm:hidden">TOTAL TAGIHAN</dt>
                        <dd class="mt-1 font-semibold text-stone-950 sm:mt-0">
                            Rp{{ number_format($totalTagihan, 0, ',', '.') }}
                        </dd>
                    </div>
                </dl>

                {{-- Baris Aksi Konfirmasi Pembayaran --}}
                <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-zinc-500">
                        @if($statusTagihan === 'lunas' || $sisaTagihan <= 0)
                            Tagihan periode ini sudah lunas dan terverifikasi.
                        @elseif($statusTagihan === 'menunggu verifikasi')
                            Bukti pembayaran sudah dikirim dan sedang menunggu verifikasi Admin.
                        @else
                            Sudah melakukan transfer? Kirim bukti pembayaran untuk diverifikasi
                        @endif
                    </p>

                    @if($statusTagihan !== 'lunas' && $sisaTagihan > 0)
                        <a
                            href="{{ $konfirmasiUrl }}"
                            @if($konfirmasiUrl === '#') title="Route penyewa.pembayaran.create belum dibuat" @endif
                            class="btn-aisya-dark inline-flex h-11 shrink-0 items-center justify-center rounded-full border border-black/60 px-6 text-sm font-medium text-white transition hover:opacity-90"
                        >
                            Konfirmasi Pembayaran
                        </a>
                    @endif
                </div>
            @else
                <div class="border-t border-neutral-200 py-8 text-center text-sm text-neutral-500">
                    Belum ada tagihan aktif untuk kamar kamu saat ini.
                </div>
            @endif
        </section>

        {{-- Kartu Riwayat Pembayaran --}}
        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4">
                <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                    Riwayat Pembayaran
                </h3>
                <p class="mt-0.5 text-xs text-neutral-500">
                    {{ $tahunLabel }}
                </p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[640px] border-collapse text-left text-sm">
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
                        @forelse($riwayatPembayaran as $index => $pembayaran)
                            @php
                                $statusBayar = $normalisasiStatus($pembayaran['status'] ?? '');
                                $buktiUrl = ($lihatBuktiRouteExists && ! empty($pembayaran['id']))
                                    ? route('penyewa.pembayaran.bukti', $pembayaran['id'])
                                    : '#';
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-3 py-3.5 text-center font-semibold">
                                    {{ $index + 1 }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    {{ $pembayaran['periode'] ?? '-' }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    {{ $pembayaran['tanggal_transfer'] ?? '-' }}
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    Rp{{ number_format((int) ($pembayaran['nominal'] ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-3 py-3.5">
                                    <x-status-badge :status="$statusBayar" />
                                    @if(! empty($pembayaran['alasan']))
                                        <p class="mt-1 text-xs text-rose-700">{{ $pembayaran['alasan'] }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap">
                                    <a
                                        href="{{ $buktiUrl }}"
                                        @if($buktiUrl === '#') title="Route penyewa.pembayaran.bukti belum dibuat" @endif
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