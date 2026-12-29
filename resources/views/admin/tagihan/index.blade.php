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
                                   class="h-9 w-full rounded-full border border-black/20 bg-white pl-9 pr-3.5 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200 sm:w-48">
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
                            <th scope="col" class="w-10 px-2 py-3 text-center">NO</th>
                            <th scope="col" class="px-2.5 py-3">PENYEWA</th>
                            <th scope="col" class="px-2.5 py-3">UNIT</th>
                            <th scope="col" class="px-2.5 py-3">PERIODE SEWA</th>
                            <th scope="col" class="px-2.5 py-3">JATUH TEMPO</th>
                            <th scope="col" class="px-2.5 py-3">NOMINAL</th>
                            <th scope="col" class="px-2.5 py-3">STATUS</th>
                            <th scope="col" class="px-2.5 py-3 text-right">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
                        @forelse($tagihan as $index => $itemTagihan)
                            @php
                                $penyewaan = $itemTagihan->penyewaan;
                                $penghuni = $penyewaan?->penghuni;
                                $kamar = $penyewaan?->kamar;
                                $pembayaranMenunggu = $itemTagihan->pembayaran->firstWhere('status', 'menunggu');
                                $labelStatus = match ($itemTagihan->status_hitung) {
                                    'lunas' => 'Lunas',
                                    'menunggak' => 'Menunggak',
                                    'menunggu_verifikasi' => 'Menunggu Verifikasi',
                                    default => 'Belum Bayar',
                                };
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-2 py-3 text-center font-semibold text-neutral-500">{{ $tagihan->firstItem() + $index }}</td>
                                <td class="px-2.5 py-3 whitespace-nowrap">
                                    <p class="font-medium">{{ $penghuni?->nama ?? 'Penghuni dihapus' }}</p>
                                    @if(!empty($penghuni?->kontak))
                                        <p class="mt-0.5 text-xs text-neutral-500">{{ $penghuni->kontak }}</p>
                                    @endif
                                </td>
                                <td class="px-2.5 py-3 whitespace-nowrap font-medium">{{ $kamar?->kode ?? '—' }}</td>
                                <td class="px-2.5 py-3 whitespace-nowrap text-neutral-700">
                                    {{ $itemTagihan->periode_mulai->locale('id')->translatedFormat('d M') }} – {{ $itemTagihan->periode_akhir->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-2.5 py-3 whitespace-nowrap text-neutral-700">{{ $itemTagihan->jatuh_tempo->locale('id')->translatedFormat('d M Y') }}</td>
                                <td class="px-2.5 py-3 whitespace-nowrap font-medium">Rp{{ number_format($itemTagihan->nominal ?? 0, 0, ',', '.') }}</td>
                                <td class="px-2.5 py-3 whitespace-nowrap"><x-status-badge :status="$labelStatus" /></td>
                                <td class="px-2.5 py-3 text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" aria-label="Lihat detail tagihan" title="Lihat detail"
                                                data-penghuni="{{ $penghuni?->nama ?? 'Penghuni dihapus' }}"
                                                data-unit="{{ $kamar?->kode ?? '—' }}"
                                                data-periode="{{ $itemTagihan->periode_mulai->locale('id')->translatedFormat('d M Y').' – '.$itemTagihan->periode_akhir->locale('id')->translatedFormat('d M Y') }}"
                                                data-jatuh-tempo="{{ $itemTagihan->jatuh_tempo->locale('id')->translatedFormat('d M Y') }}"
                                                data-nominal="Rp{{ number_format($itemTagihan->nominal ?? 0, 0, ',', '.') }}"
                                                data-status="{{ $labelStatus }}"
                                                data-delete-url="{{ route('tagihan.destroy', $itemTagihan) }}"
                                                @click="selectedTagihan = { penghuni: $el.dataset.penghuni, unit: $el.dataset.unit, periode: $el.dataset.periode, jatuhTempo: $el.dataset.jatuhTempo, nominal: $el.dataset.nominal, status: $el.dataset.status, deleteUrl: $el.dataset.deleteUrl }"
                                                class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#B0B0B0] text-white shadow-sm transition hover:bg-neutral-500">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                            </svg>
                                        </button>
                                        @if($itemTagihan->status_hitung !== 'lunas')
                                            <a href="{{ route('tagihan.wa', $itemTagihan) }}" target="_blank" rel="noopener" aria-label="Kirim pengingat WhatsApp" title="Kirim WhatsApp"
                                               class="flex h-8 w-8 items-center justify-center rounded-lg bg-black text-white shadow-sm transition hover:bg-neutral-800">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M5 2.8h6l4 4v10.4H5V2.8Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                                                    <path d="M11 2.8v4h4M7.5 11h5M7.5 13.5h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                                                </svg>
                                            </a>
                                        @else
                                            <button type="button" aria-label="Tagihan lunas" title="Tagihan sudah lunas" disabled class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="m4.5 10 3.5 3.5 7.5-7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        @endif
                                        @if($pembayaranMenunggu)
                                            <a href="{{ route('verifikasi.detail', $pembayaranMenunggu->id) }}" aria-label="Verifikasi pembayaran" title="Periksa pembayaran"
                                               class="flex h-8 w-8 items-center justify-center rounded-lg bg-lime-600 text-white shadow-sm transition hover:bg-lime-700">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="m4.5 10 3.5 3.5 7.5-7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </a>
                                        @else
                                            <button type="button" aria-label="Tidak ada pembayaran menunggu" title="Tidak ada pembayaran yang perlu diverifikasi" disabled class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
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

            <div class="mt-4 flex flex-col gap-3 border-t border-neutral-200 pt-3 sm:flex-row sm:items-center sm:justify-between">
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

        <div x-cloak x-show="selectedTagihan" x-transition.opacity @click.self="selectedTagihan = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <section role="dialog" aria-modal="true" aria-labelledby="detail-tagihan-title" class="w-full max-w-lg rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-neutral-200 pb-4">
                    <div>
                        <h2 id="detail-tagihan-title" class="font-display text-xl font-semibold text-stone-950">Detail Tagihan</h2>
                        <p class="mt-1 text-sm text-neutral-500" x-text="selectedTagihan?.penghuni"></p>
                    </div>
                    <button type="button" @click="selectedTagihan = null" aria-label="Tutup detail" class="flex h-8 w-8 items-center justify-center rounded-full text-xl text-neutral-600 hover:bg-neutral-100">&times;</button>
                </div>
                <dl class="grid grid-cols-2 gap-4 py-5 text-sm">
                    <div><dt class="text-xs text-neutral-500">Unit</dt><dd class="mt-1 font-medium" x-text="selectedTagihan?.unit"></dd></div>
                    <div><dt class="text-xs text-neutral-500">Nominal</dt><dd class="mt-1 font-medium" x-text="selectedTagihan?.nominal"></dd></div>
                    <div><dt class="text-xs text-neutral-500">Periode</dt><dd class="mt-1 font-medium" x-text="selectedTagihan?.periode"></dd></div>
                    <div><dt class="text-xs text-neutral-500">Jatuh tempo</dt><dd class="mt-1 font-medium" x-text="selectedTagihan?.jatuhTempo"></dd></div>
                    <div><dt class="text-xs text-neutral-500">Status</dt><dd class="mt-1 font-semibold" x-text="selectedTagihan?.status"></dd></div>
                </dl>
                <div class="flex justify-between gap-3 border-t border-neutral-200 pt-4">
                    <form :action="selectedTagihan?.deleteUrl" method="POST" onsubmit="return confirm('Hapus tagihan ini?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-full border border-red-200 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Hapus tagihan</button>
                    </form>
                    <button type="button" @click="selectedTagihan = null" class="rounded-full bg-black px-5 py-2 text-sm font-medium text-white hover:bg-neutral-800">Tutup</button>
                </div>
            </section>
        </div>
    </div>
@endsection