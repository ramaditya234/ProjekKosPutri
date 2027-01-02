@extends('layouts.app')

@section('title', 'Dashboard Pemilik')

@section('content')
    @php
        // Data placeholder sementara — siap diganti dari Controller
        $periodeLabel = $periodeLabel ?? 'November 2026';
        $daftarPeriode = $daftarPeriode ?? [
            'November 2026',
            'Oktober 2026',
            'September 2026',
            'Agustus 2026',
        ];

        $totalPemasukan = $totalPemasukan ?? 9600000;
        $totalMenunggak = $totalMenunggak ?? 2700000;
        $jumlahTagihanMenunggak = $jumlahTagihanMenunggak ?? 3;

        $kamarTerisi = $kamarTerisi ?? 15;
        $kamarNonaktif = $kamarNonaktif ?? 0;
        $kamarTersedia = $kamarTersedia ?? 6;
        $totalKamar = $kamarTerisi + $kamarNonaktif + $kamarTersedia;
        $persenHunian = $totalKamar > 0 ? round(($kamarTerisi / $totalKamar) * 100, 1) : 0;
        $persenHunianText = number_format($persenHunian, 1, ',', '.').'%';

        $trenPemasukan = $trenPemasukan ?? [
            ['bulan' => 'Jun', 'nominal' => 7200000, 'aktif' => false],
            ['bulan' => 'Jul', 'nominal' => 8000000, 'aktif' => false],
            ['bulan' => 'Agu', 'nominal' => 8400000, 'aktif' => false],
            ['bulan' => 'Sep', 'nominal' => 8800000, 'aktif' => false],
            ['bulan' => 'Okt', 'nominal' => 9200000, 'aktif' => false],
            ['bulan' => 'Nov', 'nominal' => 9600000, 'aktif' => true],
        ];
        $maxRaw = max(array_column($trenPemasukan, 'nominal') ?: [0]);
        $maxChart = max(12000000, (int) (ceil($maxRaw / 3000000) * 3000000));
        $yTicks = [];
        for ($i = 4; $i >= 0; $i--) {
            $val = ($maxChart / 4) * $i;
            $yTicks[] = $val > 0
                ? 'Rp'.rtrim(rtrim(number_format($val / 1000000, 1, ',', '.'), '0'), ',').' jt'
                : 'Rp0';
        }

        // Perhitungan segmen donut SVG (r = 56)
        $donutRadius = 56;
        $circumference = 2 * M_PI * $donutRadius;
        $lenTerisi = $totalKamar > 0 ? ($kamarTerisi / $totalKamar) * $circumference : 0;
        $lenNonaktif = $totalKamar > 0 ? ($kamarNonaktif / $totalKamar) * $circumference : 0;
        $lenTersedia = $totalKamar > 0 ? ($kamarTersedia / $totalKamar) * $circumference : 0;

        $ringkasanMetode = $ringkasanMetode ?? '8 transfer disetujui dan 4 pembayaran tunai';
        $totalTransaksi = $totalTransaksi ?? 12;

        $rincianPemasukan = $rincianPemasukan ?? [
            [
                'invoice' => '#INV-202611-001',
                'tanggal' => '20 Nov 2026',
                'penyewa' => 'Rani (demo)',
                'unit' => 'K-19',
                'nominal' => 800000,
                'metode' => 'Transfer BCA',
                'kategori' => 'transfer',
                'url' => '#',
            ],
            [
                'invoice' => '#INV-202611-002',
                'tanggal' => '12 Nov 2026',
                'penyewa' => 'Nabila (demo)',
                'unit' => 'K-02',
                'nominal' => 800000,
                'metode' => 'Transfer Mandiri',
                'kategori' => 'transfer',
                'url' => '#',
            ],
            [
                'invoice' => '#INV-202611-006',
                'tanggal' => '18 Nov 2026',
                'penyewa' => 'Maya (demo)',
                'unit' => 'K-05',
                'nominal' => 800000,
                'metode' => 'Tunai',
                'kategori' => 'tunai',
                'url' => '#',
            ],
            [
                'invoice' => '#INV-202611-008',
                'tanggal' => '11 Nov 2026',
                'penyewa' => 'Intan (demo)',
                'unit' => 'K-04',
                'nominal' => 800000,
                'metode' => 'Transfer BRI',
                'kategori' => 'transfer',
                'url' => '#',
            ],
            [
                'invoice' => '#INV-202611-009',
                'tanggal' => '13 Nov 2026',
                'penyewa' => 'Dara (demo)',
                'unit' => 'K-08',
                'nominal' => 800000,
                'metode' => 'Transfer BCA',
                'kategori' => 'transfer',
                'url' => '#',
            ],
        ];

        $filterRows = array_map(
            fn (array $row): array => [
                'penyewa' => mb_strtolower($row['penyewa']),
                'invoice' => mb_strtolower($row['invoice']),
                'kategori' => $row['kategori'],
            ],
            $rincianPemasukan,
        );
    @endphp

    <div class="space-y-6">
        {{-- Header Halaman & Aksi --}}
        <header class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <h2 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">
                    Dashboard Pemilik
                </h2>
                <p class="mt-1.5 text-sm text-neutral-500">
                    Ringkasan keuangan, hunian, dan aktivitas operasional kos
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Dropdown Periode --}}
                <div
                    x-data="{ open: false, selected: @js($periodeLabel) }"
                    @click.outside="open = false"
                    @keydown.escape.window="open = false"
                    class="relative"
                >
                    <button
                        type="button"
                        @click="open = !open"
                        :aria-expanded="open.toString()"
                        class="inline-flex h-10 items-center gap-2 rounded-full border border-neutral-200 bg-white px-4 text-sm font-medium text-stone-950 shadow-sm transition hover:bg-neutral-50"
                    >
                        <span x-text="selected"></span>
                        <svg class="h-4 w-4 text-neutral-600 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                        </svg>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition.opacity.duration.150ms
                        class="absolute right-0 z-20 mt-2 w-48 overflow-hidden rounded-2xl border border-neutral-200 bg-white py-1 shadow-lg"
                    >
                        @foreach($daftarPeriode as $periode)
                            <button
                                type="button"
                                @click="selected = @js($periode); open = false"
                                class="flex w-full items-center px-4 py-2 text-left text-sm text-stone-800 transition hover:bg-neutral-100"
                                :class="selected === @js($periode) ? 'bg-neutral-50 font-semibold text-stone-950' : ''"
                            >
                                {{ $periode }}
                            </button>
                        @endforeach
                    </div>
                </div>

                {{-- Ekspor XLSX --}}
                <a
                    href="#"
                    title="Fitur ekspor XLSX belum terhubung"
                    class="inline-flex h-10 items-center gap-2 rounded-full border border-neutral-200 bg-white px-4 text-sm font-medium text-stone-950 shadow-sm transition hover:bg-neutral-50"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 2v6h6M8 13h8M8 17h8M10 9H8" />
                    </svg>
                    <span>Ekspor XLSX</span>
                </a>

                {{-- Ekspor PDF --}}
                <a
                    href="#"
                    title="Fitur ekspor PDF belum terhubung"
                    class="btn-aisya-dark inline-flex h-10 items-center gap-2 rounded-full border border-black/20 px-4 text-sm font-medium text-white transition hover:opacity-90"
                >
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                    </svg>
                    <span>Ekspor PDF</span>
                </a>
            </div>
        </header>

        {{-- 3 Kartu Ringkasan KPI --}}
        <section aria-label="Ringkasan utama" class="grid grid-cols-1 gap-4 md:grid-cols-3 xl:gap-5">
            <article class="flex min-h-[136px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h3 class="text-xs font-semibold tracking-wide text-neutral-500">TOTAL PEMASUKAN</h3>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-green-600">
                        Rp{{ number_format($totalPemasukan, 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Periode {{ $periodeLabel }}</p>
            </article>

            <article class="flex min-h-[136px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h3 class="text-xs font-semibold tracking-wide text-neutral-500">TAGIHAN MENUNGGAK</h3>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-red-600">
                        Rp{{ number_format($totalMenunggak, 0, ',', '.') }}
                    </p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Dari {{ $jumlahTagihanMenunggak }} tagihan belum lunas</p>
            </article>

            <article class="flex min-h-[136px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h3 class="text-xs font-semibold tracking-wide text-neutral-500">TINGKAT HUNIAN</h3>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-stone-950">
                        {{ $persenHunianText }}
                    </p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">{{ $kamarTerisi }} dari {{ $totalKamar }} kamar terisi</p>
            </article>
        </section>

        {{-- Baris Grafik: Tren Pemasukan & Okupansi Kamar --}}
        <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
            {{-- Grafik Batang Tren Pemasukan Bulanan --}}
            <section class="flex flex-col rounded-2xl border border-neutral-200 bg-white p-5 lg:col-span-8">
                <div class="mb-6 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base font-semibold leading-6 text-gray-900">
                            Tren Pemasukan Bulanan
                        </h3>
                        <p class="mt-0.5 text-xs text-gray-500">
                            Grafik pendapatan 6 bulan terakhir ({{ $trenPemasukan[0]['bulan'] ?? '' }} - {{ $trenPemasukan[count($trenPemasukan) - 1]['bulan'] ?? '' }} 2026)
                        </p>
                    </div>

                    <div class="flex items-center gap-4 text-xs font-medium text-gray-500">
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-gray-300"></span>
                            Bulan Lalu
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <span class="h-2.5 w-2.5 rounded-full bg-black"></span>
                            Bulan Aktif
                        </span>
                    </div>
                </div>

                <div class="mt-auto pt-4">
                    <div class="relative">
                        {{-- Grid Y-Axis --}}
                        <div class="flex h-60 flex-col justify-between">
                            @foreach($yTicks as $tick)
                                <div class="flex items-center gap-3">
                                    <span class="w-14 shrink-0 text-right text-xs leading-4 text-gray-400">{{ $tick }}</span>
                                    <div class="h-px flex-1 border-b border-gray-200"></div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Batang: sejajar tepat dari garis Rp12 jt (top-2) ke Rp0 (bottom-2) --}}
                        <div class="absolute inset-x-0 bottom-2 top-2 flex items-end pl-[68px]">
                            @foreach($trenPemasukan as $item)
                                @php
                                    $barPercent = $maxChart > 0 ? min(100, max(2, round(($item['nominal'] / $maxChart) * 100, 1))) : 0;
                                    $labelJuta = rtrim(rtrim(number_format($item['nominal'] / 1000000, 1, ',', '.'), '0'), ',').' jt';
                                @endphp
                                <div class="group flex h-full flex-1 flex-col items-center justify-end">
                                    <div
                                        @class([
                                            'relative w-7 rounded-t-md transition-all sm:w-10',
                                            'bg-black shadow-sm' => $item['aktif'],
                                            'bg-gray-200 group-hover:bg-gray-300' => ! $item['aktif'],
                                        ])
                                        style="height: {{ $barPercent }}%;"
                                        title="{{ $item['bulan'] }}: Rp{{ number_format($item['nominal'], 0, ',', '.') }}"
                                    >
                                        <span @class([
                                            'absolute bottom-full left-1/2 mb-1.5 -translate-x-1/2 whitespace-nowrap rounded-sm px-1.5 py-0.5 text-[10px] leading-4 transition-opacity',
                                            'bg-gray-100 font-bold text-gray-900 opacity-100' => $item['aktif'],
                                            'font-semibold text-gray-500 opacity-0 group-hover:opacity-100' => ! $item['aktif'],
                                        ])>
                                            {{ $labelJuta }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Label Bulan (X-Axis) --}}
                    <div class="mt-2 flex pl-[68px]">
                        @foreach($trenPemasukan as $item)
                            <div class="flex-1 text-center">
                                <span @class([
                                    'text-xs leading-4',
                                    'font-bold text-gray-950' => $item['aktif'],
                                    'font-medium text-gray-600' => ! $item['aktif'],
                                ])>
                                    {{ $item['bulan'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Donut Okupansi Kamar --}}
            <section class="flex flex-col rounded-2xl border border-neutral-200 bg-white p-5 lg:col-span-4">
                <div class="mb-4">
                    <h3 class="font-display text-base font-semibold leading-6 text-gray-900">
                        Tingkat Okupansi Kamar
                    </h3>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Distribusi hunian aktif kos
                    </p>
                </div>

                {{-- Donut SVG --}}
                <div class="relative mx-auto my-auto flex h-48 w-48 items-center justify-center">
                    <svg class="h-full w-full -rotate-90" viewBox="0 0 144 144" aria-label="Grafik tingkat okupansi kamar">
                        <circle
                            cx="72"
                            cy="72"
                            r="{{ $donutRadius }}"
                            fill="none"
                            stroke="#f3f4f6"
                            stroke-width="18"
                        />
                        @if($lenTerisi > 0)
                            <circle
                                cx="72"
                                cy="72"
                                r="{{ $donutRadius }}"
                                fill="none"
                                stroke="#10b981"
                                stroke-width="18"
                                stroke-dasharray="{{ $lenTerisi }} {{ $circumference }}"
                                stroke-dashoffset="0"
                            />
                        @endif
                        @if($lenNonaktif > 0)
                            <circle
                                cx="72"
                                cy="72"
                                r="{{ $donutRadius }}"
                                fill="none"
                                stroke="#f59e0b"
                                stroke-width="18"
                                stroke-dasharray="{{ $lenNonaktif }} {{ $circumference }}"
                                stroke-dashoffset="-{{ $lenTerisi }}"
                            />
                        @endif
                        @if($lenTersedia > 0)
                            <circle
                                cx="72"
                                cy="72"
                                r="{{ $donutRadius }}"
                                fill="none"
                                stroke="#f43f5e"
                                stroke-width="18"
                                stroke-dasharray="{{ $lenTersedia }} {{ $circumference }}"
                                stroke-dashoffset="-{{ $lenTerisi + $lenNonaktif }}"
                            />
                        @endif
                    </svg>

                    <div class="pointer-events-none absolute inset-0 flex flex-col items-center justify-center text-center">
                        <span class="text-xs font-medium text-gray-400">Total Unit</span>
                        <span class="mt-0.5 font-display text-xl font-bold leading-7 text-gray-900">
                            {{ $kamarTerisi }} / {{ $totalKamar }}
                        </span>
                        <span class="mt-1 rounded-sm bg-emerald-50 px-1.5 py-0.5 text-[10px] font-semibold text-emerald-600">
                            {{ $persenHunianText }} Terisi
                        </span>
                    </div>
                </div>

                {{-- Legenda --}}
                <div class="mt-4 grid grid-cols-3 gap-2 border-t border-neutral-200 pt-3.5">
                    <div class="flex items-center gap-2">
                        <span class="h-7 w-1 shrink-0 rounded-full bg-emerald-500"></span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-gray-900">{{ $kamarTerisi }}/{{ $totalKamar }}</p>
                            <p class="truncate text-xs font-medium text-gray-500">Terisi</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-7 w-1 shrink-0 rounded-full bg-amber-500"></span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-gray-900">{{ $kamarNonaktif }}/{{ $totalKamar }}</p>
                            <p class="truncate text-xs font-medium text-gray-500">Nonaktif</p>
                        </div>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="h-7 w-1 shrink-0 rounded-full bg-rose-500"></span>
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-gray-900">{{ $kamarTersedia }}/{{ $totalKamar }}</p>
                            <p class="truncate text-xs font-medium text-gray-500">Tersedia</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        {{-- Tabel Rincian Pemasukan Sewa --}}
        <section
            x-data="{
                search: '',
                metodeFilter: 'semua',
                filterOpen: false,
                rows: @js($filterRows),
                labelMetode() {
                    return { semua: 'Semua', transfer: 'Transfer', tunai: 'Tunai' }[this.metodeFilter];
                },
                matchRow(penyewa, invoice, kategori) {
                    const q = this.search.trim().toLowerCase();
                    const matchSearch = q === '' || penyewa.includes(q) || invoice.includes(q);
                    const matchMethod = this.metodeFilter === 'semua' || kategori === this.metodeFilter;
                    return matchSearch && matchMethod;
                },
                visibleCount() {
                    return this.rows.filter(r => this.matchRow(r.penyewa, r.invoice, r.kategori)).length;
                }
            }"
            class="rounded-2xl border border-neutral-200 bg-white p-5"
        >
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <h3 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Rincian Pemasukan Sewa
                    </h3>
                    <p class="mt-0.5 text-xs text-zinc-500">
                        {{ $ringkasanMetode }}
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    {{-- Input Pencarian --}}
                    <label for="cari-penyewa" class="sr-only">Cari nama penghuni</label>
                    <div class="relative w-full sm:w-64">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <circle cx="8.7" cy="8.7" r="5.7" stroke="currentColor" stroke-width="1.5" />
                            <path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                        </svg>
                        <input
                            id="cari-penyewa"
                            type="search"
                            x-model="search"
                            placeholder="Cari nama penghuni"
                            class="h-10 w-full rounded-full border border-black/20 bg-white pl-9 pr-4 text-xs text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                        >
                    </div>

                    {{-- Filter Metode --}}
                    <div @click.outside="filterOpen = false" @keydown.escape.window="filterOpen = false" class="relative">
                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            :aria-expanded="filterOpen.toString()"
                            class="inline-flex h-8 items-center gap-2 rounded-full border border-neutral-500 bg-white px-3.5 text-sm font-medium text-stone-950 shadow-sm transition hover:bg-neutral-50"
                        >
                            <span x-text="labelMetode()"></span>
                            <svg class="h-3.5 w-3.5 text-stone-950 transition-transform" :class="filterOpen ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                        </button>

                        <div
                            x-show="filterOpen"
                            x-cloak
                            x-transition.opacity.duration.150ms
                            class="absolute right-0 z-20 mt-2 w-36 overflow-hidden rounded-2xl border border-neutral-200 bg-white py-1 shadow-lg"
                        >
                            <button type="button" @click="metodeFilter = 'semua'; filterOpen = false" class="flex w-full items-center px-3.5 py-2 text-left text-xs text-stone-800 hover:bg-neutral-100">Semua</button>
                            <button type="button" @click="metodeFilter = 'transfer'; filterOpen = false" class="flex w-full items-center px-3.5 py-2 text-left text-xs text-stone-800 hover:bg-neutral-100">Transfer</button>
                            <button type="button" @click="metodeFilter = 'tunai'; filterOpen = false" class="flex w-full items-center px-3.5 py-2 text-left text-xs text-stone-800 hover:bg-neutral-100">Tunai</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th class="w-12 px-3 py-3 text-center">NO</th>
                            <th class="px-3 py-3">NO. INVOICE</th>
                            <th class="px-3 py-3">TANGGAL BAYAR</th>
                            <th class="px-3 py-3">PENYEWA</th>
                            <th class="px-3 py-3">UNIT</th>
                            <th class="px-3 py-3">NOMINAL</th>
                            <th class="px-3 py-3">METODE</th>
                            <th class="px-3 py-3 text-right">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
                        @forelse($rincianPemasukan as $index => $row)
                            <tr
                                x-show="matchRow(@js(mb_strtolower($row['penyewa'])), @js(mb_strtolower($row['invoice'])), @js($row['kategori']))"
                                class="transition hover:bg-neutral-50"
                            >
                                <td class="px-3 py-3.5 text-center font-semibold text-neutral-500">
                                    {{ $index + 1 }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 font-mono text-gray-900">
                                    {{ $row['invoice'] }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    {{ $row['tanggal'] }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    {{ $row['penyewa'] }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    {{ $row['unit'] }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    Rp{{ number_format($row['nominal'], 0, ',', '.') }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5">
                                    {{ $row['metode'] }}
                                </td>
                                <td class="whitespace-nowrap px-3 py-3.5 text-right">
                                    <a
                                        href="{{ $row['url'] }}"
                                        class="text-sm text-black underline underline-offset-4 transition hover:text-neutral-600"
                                    >
                                        Detail
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-8 text-center text-sm text-neutral-500">
                                    Belum ada data pemasukan sewa pada periode ini.
                                </td>
                            </tr>
                        @endforelse

                        @if(count($rincianPemasukan) > 0)
                            <tr x-show="visibleCount() === 0" x-cloak>
                                <td colspan="8" class="px-3 py-8 text-center text-sm text-neutral-500">
                                    Tidak ada transaksi yang cocok dengan pencarian atau filter.
                                </td>
                            </tr>
                        @endif
                    </tbody>
                </table>
            </div>

            {{-- Footer / Pagination --}}
            <div class="mt-3 flex items-center justify-between gap-3 px-2 pt-1">
                <p class="text-xs font-light text-neutral-500">
                    <span x-text="visibleCount()">{{ count($rincianPemasukan) }}</span> dari {{ $totalTransaksi }} transaksi
                </p>

                <div class="flex items-center gap-1.5">
                    <button
                        type="button"
                        aria-current="page"
                        class="btn-aisya-dark flex h-6 w-6 items-center justify-center rounded-[3px] border border-black/20 text-xs font-light text-white"
                    >
                        1
                    </button>
                    <button
                        type="button"
                        class="flex h-6 w-6 items-center justify-center rounded-[3px] border border-neutral-200 bg-white text-xs font-light text-neutral-500 transition hover:bg-neutral-50"
                    >
                        2
                    </button>
                </div>
            </div>
        </section>
    </div>
@endsection
