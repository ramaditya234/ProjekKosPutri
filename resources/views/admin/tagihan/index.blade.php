@extends('layouts.app')

@section('title', 'Manajemen Tagihan')

@section('content')
    <div x-data="{ selectedTagihan: null }" @keydown.escape.window="selectedTagihan = null" class="space-y-6">
        <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">Manajemen Tagihan</h1>
                <p class="mt-1.5 text-sm text-neutral-500">
                    Kelola tagihan penyewa
                    @if($totalMenunggak > 0)
                        <span class="font-medium text-red-600">· {{ $totalMenunggak }} menunggak</span>
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <form action="{{ route('tagihan.cek-tunggakan') }}" method="POST">
                    @csrf
                    @method('PATCH')
                    <button type="submit" class="inline-flex h-9 items-center justify-center rounded-full border border-amber-200 bg-amber-50 px-4 text-sm font-medium text-amber-900 transition hover:bg-amber-100">
                        Cek Tunggakan
                    </button>
                </form>
                <form action="{{ route('tagihan.generate') }}" method="POST">
                    @csrf
                    <button type="submit" class="btn-aisya-dark inline-flex h-9 items-center justify-center gap-1.5 rounded-full border border-black/20 px-4 text-sm font-medium text-white shadow-sm transition hover:opacity-90">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                        Generate Tagihan
                    </button>
                </form>
            </div>
        </header>

        <section aria-label="Ringkasan tagihan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
            <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">TOTAL TAGIHAN</h2>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-stone-950">{{ $totalTagihan }}</p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Per {{ now('Asia/Jakarta')->startOfMonth()->addDays(9)->locale('id')->translatedFormat('d M Y') }}</p>
            </article>
            <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">BELUM DIBAYAR</h2>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-orange-500">{{ $totalBelumDibayar }}</p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Belum jatuh tempo</p>
            </article>
            <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">MENUNGGAK</h2>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-red-600">{{ $totalMenunggak }}</p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Lewat jatuh tempo</p>
            </article>
            <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">SUDAH LUNAS</h2>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-green-600">{{ $totalLunas }}</p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Periode {{ now('Asia/Jakarta')->locale('id')->translatedFormat('F') }}</p>
            </article>
        </section>

        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Daftar Tagihan</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">Kelola tagihan penyewa</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route('tagihan.index') }}" class="flex flex-wrap items-center gap-2">
                        <label for="q" class="sr-only">Cari nama penghuni atau unit</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <circle cx="8.7" cy="8.7" r="5.7" stroke="currentColor" stroke-width="1.5" />
                                <path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                            </svg>
                            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari nama penghuni"
                                   class="h-9 w-full rounded-full border border-black/20 bg-white pl-9 pr-3.5 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200 sm:w-56">
                        </div>

                        <label id="status-label" class="sr-only">Filter status tagihan</label>
                        <div
                            x-data="{ open: false, value: @js($status) }"
                            @click.outside="open = false"
                            @keydown.escape.window="if (open) { open = false; $refs.statusTrigger.focus() }"
                            class="relative w-[164px] shrink-0"
                        >
                            <input type="hidden" name="status" :value="value">
                            <button x-ref="statusTrigger" type="button" aria-haspopup="listbox" aria-labelledby="status-label" aria-controls="status-options"
                                    :aria-expanded="open.toString()" @click="open = !open"
                                    @keydown.arrow-down.prevent="open = true; $nextTick(() => $refs.optionSemua.focus())"
                                    class="box-border flex h-9 w-full items-center justify-between gap-2 whitespace-nowrap rounded-full border border-neutral-400 bg-white py-1.5 pl-3.5 pr-3 text-left text-sm font-normal text-stone-800 outline-none transition focus:ring-2 focus:ring-neutral-200">
                                <span class="min-w-0 flex-1 truncate" x-text="({ semua: 'Semua', belum_bayar: 'Belum Dibayar', menunggak: 'Menunggak', menunggu_verifikasi: 'Menunggu Verifikasi', lunas: 'Lunas' })[value]"></span>
                                <svg class="h-4 w-4 shrink-0 text-neutral-600 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                            <ul id="status-options" x-cloak x-show="open" x-transition role="listbox" aria-labelledby="status-label"
                                @keydown.escape.stop.prevent="open = false; $refs.statusTrigger.focus()"
                                class="absolute left-0 top-full z-50 mt-2 w-full overflow-hidden rounded-xl border border-neutral-300 bg-white p-1 shadow-md">
                                @foreach(['semua' => 'Semua', 'belum_bayar' => 'Belum Dibayar', 'menunggak' => 'Menunggak', 'menunggu_verifikasi' => 'Menunggu Verifikasi', 'lunas' => 'Lunas'] as $statusValue => $statusLabel)
                                    <li role="presentation">
                                        <button @if($loop->first) x-ref="optionSemua" @endif type="button" role="option" :aria-selected="value === @js($statusValue)"
                                                @click="value = @js($statusValue); open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                                :class="value === @js($statusValue) ? 'bg-neutral-200' : ''"
                                                class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm font-normal text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                            {{ $statusLabel }}
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                        <button type="submit" class="sr-only">Cari tagihan</button>
                    </form>
                </div>
            </div>

            @if($errors->any())
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-[740px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th scope="col" class="w-10 px-2 py-3.5 text-center align-middle leading-none">NO</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PENYEWA</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">UNIT</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PERIODE SEWA</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">JATUH TEMPO</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">NOMINAL</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">STATUS</th>
                            <th scope="col" class="px-2.5 py-3.5 text-right align-middle leading-none">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 border-b border-neutral-200 text-stone-950">
                        @forelse($tagihan as $index => $itemTagihan)
                            @php
                                $penyewaan = $itemTagihan->penyewaan;
                                $penghuni = $penyewaan?->penghuni;
                                $kamar = $penyewaan?->kamar;
                                $pembayaranMenunggu = $itemTagihan->pembayaran->firstWhere('status', 'menunggu');
                                $hasPembayaran = $itemTagihan->pembayaran->isNotEmpty();
                                $canWa = in_array($itemTagihan->status_hitung, ['belum_bayar', 'menunggak'], true);
                                $canDelete = $canWa && ! $hasPembayaran;
                                $alasanWaNonaktif = match ($itemTagihan->status_hitung) {
                                    'lunas' => 'Tagihan sudah lunas',
                                    'menunggu_verifikasi' => 'Pembayaran sedang menunggu verifikasi',
                                    default => 'Pengingat WhatsApp tidak tersedia',
                                };
                                $labelStatus = match ($itemTagihan->status_hitung) {
                                    'lunas' => 'Lunas',
                                    'menunggak' => 'Menunggak',
                                    'menunggu_verifikasi' => 'Menunggu Verifikasi',
                                    default => 'Belum Bayar',
                                };
                                $pillStatusLabel = match ($itemTagihan->status_hitung) {
                                    'lunas' => 'LUNAS',
                                    'menunggak' => 'MENUNGGAK',
                                    'menunggu_verifikasi' => 'MENUNGGU VERIFIKASI',
                                    default => 'BELUM BAYAR',
                                };
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-2 py-3.5 text-center align-middle font-semibold text-neutral-500">{{ $tagihan->firstItem() + $index }}</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap">
                                    <p class="font-medium">{{ $penghuni?->nama ?? 'Penghuni dihapus' }}</p>
                                    @if(!empty($penghuni?->kontak))
                                        <p class="mt-0.5 text-xs text-neutral-500">{{ $penghuni->kontak }}</p>
                                    @endif
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap font-medium">{{ $kamar?->kode ?? '—' }}</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700">
                                    {{ $itemTagihan->periode_mulai->locale('id')->translatedFormat('d M') }} – {{ $itemTagihan->periode_akhir->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700">{{ $itemTagihan->jatuh_tempo->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap font-medium tabular-nums">Rp{{ number_format($itemTagihan->nominal ?? 0, 0, ',', '.') }}</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap"><x-status-badge :status="$labelStatus" /></td>
                                <td class="px-2.5 py-3.5 align-middle text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" aria-label="Lihat detail tagihan" title="Lihat detail"
                                                data-invoice="{{ $itemTagihan->nomor_invoice }}"
                                                data-penghuni="{{ $penghuni?->nama ?? 'Penghuni dihapus' }}"
                                                data-kontak="{{ $penghuni?->kontak ?: '-' }}"
                                                data-unit="{{ $kamar?->kode ?? '-' }}"
                                                data-periode="{{ $itemTagihan->periode_mulai->locale('id')->translatedFormat('d M Y').' – '.$itemTagihan->periode_akhir->locale('id')->translatedFormat('d M Y') }}"
                                                data-jatuh-tempo="{{ $itemTagihan->jatuh_tempo->locale('id')->translatedFormat('d M Y') }}"
                                                data-nominal="Rp{{ number_format($itemTagihan->nominal ?? 0, 0, ',', '.') }}"
                                                data-status="{{ $itemTagihan->status_hitung }}"
                                                data-status-label="{{ $pillStatusLabel }}"
                                                data-has-pembayaran="{{ $hasPembayaran ? '1' : '0' }}"
                                                data-can-wa="{{ $canWa ? '1' : '0' }}"
                                                data-can-delete="{{ $canDelete ? '1' : '0' }}"
                                                data-wa-url="{{ route('tagihan.wa', $itemTagihan) }}"
                                                data-delete-url="{{ route('tagihan.destroy', $itemTagihan) }}"
                                                @click="selectedTagihan = {
                                                    invoice: $el.dataset.invoice,
                                                    penghuni: $el.dataset.penghuni,
                                                    kontak: $el.dataset.kontak,
                                                    unit: $el.dataset.unit,
                                                    periode: $el.dataset.periode,
                                                    jatuhTempo: $el.dataset.jatuhTempo,
                                                    nominal: $el.dataset.nominal,
                                                    status: $el.dataset.status,
                                                    statusLabel: $el.dataset.statusLabel,
                                                    hasPembayaran: $el.dataset.hasPembayaran === '1',
                                                    canWa: $el.dataset.canWa === '1',
                                                    canDelete: $el.dataset.canDelete === '1',
                                                    waUrl: $el.dataset.waUrl,
                                                    deleteUrl: $el.dataset.deleteUrl,
                                                }"
                                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg bg-neutral-500 text-white shadow-sm transition hover:bg-neutral-600 active:bg-neutral-700">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                            </svg>
                                        </button>
                                       @if($canWa)
                                            <a href="{{ route('tagihan.wa', $itemTagihan) }}" aria-label="Kirim pengingat WhatsApp" title="Kirim WhatsApp"
                                               class="flex h-8 w-8 items-center justify-center rounded-lg bg-black text-white shadow-sm transition hover:bg-neutral-800 active:bg-neutral-900">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M5 2.8h6l4 4v10.4H5V2.8Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                                                    <path d="M11 2.8v4h4M7.5 11h5M7.5 13.5h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                                                </svg>
                                            </a>
                                        @else
                                            <span aria-label="{{ $alasanWaNonaktif }}" title="{{ $alasanWaNonaktif }}"
                                                  class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-200 text-neutral-400 shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M5 2.8h6l4 4v10.4H5V2.8Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                                                    <path d="M11 2.8v4h4M7.5 11h5M7.5 13.5h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                                                </svg>
                                            </span>
                                        @endif
                                        @if($pembayaranMenunggu)
                                            <a href="{{ route('verifikasi.detail', $pembayaranMenunggu->id) }}" aria-label="Verifikasi pembayaran" title="Periksa pembayaran"
                                               class="flex h-8 w-8 items-center justify-center rounded-lg bg-green-700 text-white shadow-sm transition hover:bg-green-800 active:bg-green-900">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="m4.5 10 3.5 3.5 7.5-7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </a>
                                        @else
                                            <button type="button" aria-label="Tidak ada pembayaran menunggu" title="Tidak ada pembayaran yang perlu diverifikasi" disabled
                                                    class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-200 text-neutral-400 shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="m4.5 10 3.5 3.5 7.5-7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-14 text-center">
                                    <p class="font-medium text-stone-800">Belum ada data tagihan</p>
                                    <p class="mt-1 text-sm text-neutral-500">Coba ubah pencarian/filter atau generate tagihan periode ini.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 pt-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-neutral-500">Menampilkan {{ $tagihan->count() }} dari {{ $tagihan->total() }} tagihan</p>
                @if($tagihan->hasPages())
                    <nav aria-label="Pagination" class="flex items-center justify-end gap-1">
                        @foreach($tagihan->onEachSide(1)->linkCollection() as $tautan)
                            @if($tautan['label'] === '...')
                                <span aria-hidden="true" class="px-1 text-sm text-neutral-400">...</span>
                            @elseif(isset($tautan['page']))
                                @if($tautan['active'])
                                    <span aria-current="page" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-black px-2 text-sm font-medium text-white shadow-sm">{{ $tautan['label'] }}</span>
                                @else
                                    <a href="{{ $tautan['url'] }}" class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-neutral-200 bg-white px-2 text-sm text-neutral-600 transition hover:bg-neutral-50">{{ $tautan['label'] }}</a>
                                @endif
                            @endif
                        @endforeach
                    </nav>
                @endif
            </div>
        </section>

        {{-- Modal Detail Tagihan --}}
        <div
            x-cloak
            x-show="selectedTagihan"
            x-transition.opacity
            @click.self="selectedTagihan = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="detail-tagihan-title"
                class="flex max-h-[90vh] w-full max-w-[520px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xl"
            >
                {{-- Header --}}
                <div class="flex shrink-0 items-start justify-between gap-3 border-b border-neutral-200 px-2 pb-3 pt-1">
                    <div>
                        <h2 id="detail-tagihan-title" class="font-display text-lg font-semibold leading-tight text-stone-950">
                            Detail Tagihan
                        </h2>
                        <p class="mt-0.5 font-sans text-xs font-normal text-neutral-500">
                            Detail tagihan penyewa
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="selectedTagihan = null"
                        aria-label="Tutup detail tagihan"
                        class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-neutral-700 transition hover:bg-neutral-100"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                {{-- Isi modal --}}
                <div class="min-h-0 flex-1 divide-y divide-neutral-200 overflow-y-auto">
                    {{-- STATUS --}}
                    <div class="px-2 py-3">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">STATUS</p>
                        <div
                            :data-status-detail-tagihan="selectedTagihan?.status || ''"
                            class="mt-2 flex h-7 w-full items-center justify-center rounded-full px-3 font-sans text-[11px] font-bold tracking-wide"
                            :class="{
                                'bg-emerald-300 text-emerald-800': selectedTagihan?.status === 'lunas',
                                'bg-amber-100 text-yellow-800': selectedTagihan?.status === 'menunggu_verifikasi',
                                'bg-rose-100 text-rose-700': selectedTagihan?.status === 'menunggak',
                                'bg-neutral-200 text-neutral-700': !['lunas', 'menunggu_verifikasi', 'menunggak'].includes(selectedTagihan?.status),
                            }"
                            x-text="selectedTagihan?.statusLabel || '-'"
                        ></div>
                    </div>

                    {{-- INVOICE --}}
                    <div class="px-2 py-2.5">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">INVOICE</p>
                        <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedTagihan?.invoice || '-'"></p>
                    </div>

                    {{-- NAMA & NOMOR HP --}}
                    <div class="grid grid-cols-1 gap-3 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NAMA</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedTagihan?.penghuni || '-'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NOMOR HP</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedTagihan?.kontak || '-'"></p>
                        </div>
                    </div>

                    {{-- UNIT & NOMINAL --}}
                    <div class="grid grid-cols-1 gap-3 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">UNIT</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedTagihan?.unit || '-'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NOMINAL</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedTagihan?.nominal || '-'"></p>
                        </div>
                    </div>

                    {{-- PERIODE SEWA & JATUH TEMPO --}}
                    <div class="grid grid-cols-1 gap-3 px-2 pb-2 pt-2.5 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">PERIODE SEWA</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedTagihan?.periode || '-'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">JATUH TEMPO</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedTagihan?.jatuhTempo || '-'"></p>
                        </div>
                    </div>
                </div>

                {{-- Footer kondisional: HANYA tampil jika canWa atau canDelete bernilai true --}}
                <div
                    x-cloak
                    x-show="Boolean(selectedTagihan && (selectedTagihan.canWa || selectedTagihan.canDelete))"
                    class="mt-2 flex shrink-0 flex-wrap items-center justify-end gap-2.5 border-t border-neutral-200 px-2 pt-3"
                >
                    <form
                        x-show="Boolean(selectedTagihan?.canDelete)"
                        :action="selectedTagihan?.deleteUrl"
                        method="POST"
                        onsubmit="return confirm('Hapus tagihan ini?')"
                    >
                        @csrf
                        @method('DELETE')
                        <button
                            type="submit"
                            class="inline-flex h-9 cursor-pointer items-center justify-center rounded-full border border-rose-200 bg-white px-4 font-sans text-xs font-semibold text-rose-600 transition hover:bg-rose-50"
                        >
                            Hapus tagihan
                        </button>
                    </form>

                    <a
                        x-show="Boolean(selectedTagihan?.canWa)"
                        :href="selectedTagihan?.waUrl || '#'"
                        class="btn-aisya-dark inline-flex h-9 cursor-pointer items-center justify-center gap-1.5 rounded-full border border-black/20 px-4 font-sans text-xs font-semibold text-white transition hover:opacity-90"
                    >
                        Chat Whatsapp
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection