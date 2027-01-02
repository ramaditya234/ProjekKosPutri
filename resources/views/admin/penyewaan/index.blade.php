@extends('layouts.app')

@section('title', 'Manajemen Penyewaan')

@section('content')
    @php
        $userAktif = auth()->user();
        $isAdmin = $userAktif !== null
            && \App\Http\Middleware\RequireKosRole::role($userAktif) === 'admin';

        $totalPendapatanLabel = $totalPendapatan >= 1000000
            ? 'Rp' . number_format($totalPendapatan / 1000000, 1, ',', '.') . ' Jt'
            : 'Rp' . number_format($totalPendapatan, 0, ',', '.');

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
                'nilai' => $segeraJatuhTempo . ' Orang',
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

    <div x-data="{ selectedPenyewaan: null }" @keydown.escape.window="selectedPenyewaan = null" class="space-y-6">
        <header>
            <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">
                Manajemen Penyewaan
            </h1>
            <p class="mt-1.5 text-sm text-neutral-500">Kelola data penyewaan dan masa tinggal penghuni.</p>
        </header>

        <section aria-label="Ringkasan penyewaan" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
            @foreach($kartuRingkasan as $kartu)
                <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                    <div>
                        <h2 class="text-xs font-semibold tracking-wide text-neutral-500">{{ $kartu['label'] }}</h2>
                        <p class="mt-2.5 font-display text-2xl font-semibold {{ $kartu['warna'] }}">{{ $kartu['nilai'] }}</p>
                    </div>
                    <p class="mt-3 text-xs text-neutral-500">{{ $kartu['deskripsi'] }}</p>
                </article>
            @endforeach
        </section>

        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Daftar Penyewaan</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">Cari penyewa atau unit, lalu saring berdasarkan status.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route('penyewaan.index') }}"
                        class="flex flex-wrap items-center gap-2">
                        <label for="q" class="sr-only">Cari nama penghuni atau unit</label>
                        <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari penghuni atau unit"
                            class="h-9 w-full rounded-full border border-black/20 bg-white px-3.5 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200 sm:w-48">

                        <label id="status-label" class="sr-only">Filter status penyewaan</label>
                        <div x-data="{ open: false, value: @js($status) }" @click.outside="open = false"
                            @keydown.escape.window="if (open) { open = false; $refs.statusTrigger.focus() }"
                            class="relative shrink-0">
                            <input type="hidden" name="status" :value="value">
                            <button x-ref="statusTrigger" type="button" aria-haspopup="listbox"
                                aria-labelledby="status-label" aria-controls="status-options"
                                :aria-expanded="open.toString()" @click="open = !open"
                                @keydown.arrow-down.prevent="open = true; $nextTick(() => $refs.optionSemua.focus())"
                                class="box-border inline-flex h-9 w-[132px] shrink-0 items-center justify-between gap-3 whitespace-nowrap rounded-full border border-neutral-400 bg-white py-1.5 pl-3.5 pr-3 text-left text-sm text-stone-800 outline-none transition focus:ring-2 focus:ring-neutral-200">
                                <span
                                    x-text="({ semua: 'Semua', aktif: 'Aktif', selesai: 'Selesai', dibatalkan: 'Dibatalkan' })[value]"
                                    class="min-w-0 flex-1 truncate"></span>
                                <svg class="h-4 w-4 shrink-0 text-neutral-600 transition-transform"
                                    :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                                        stroke-linejoin="round" />
                                </svg>
                            </button>

                            <ul id="status-options" x-cloak x-show="open" x-transition role="listbox"
                                aria-labelledby="status-label"
                                @keydown.escape.stop.prevent="open = false; $refs.statusTrigger.focus()"
                                class="absolute left-0 top-full z-50 mt-2 w-full overflow-hidden rounded-xl border border-neutral-300 bg-white p-1 shadow-md">
                                <li role="presentation">
                                    <button x-ref="optionSemua" type="button" role="option"
                                        :aria-selected="value === 'semua'"
                                        @click="value = 'semua'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'semua' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                        Semua
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button type="button" role="option" :aria-selected="value === 'aktif'"
                                        @click="value = 'aktif'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'aktif' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                        Aktif
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button type="button" role="option" :aria-selected="value === 'selesai'"
                                        @click="value = 'selesai'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'selesai' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                        Selesai
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button type="button" role="option" :aria-selected="value === 'dibatalkan'"
                                        @click="value = 'dibatalkan'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'dibatalkan' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                        Dibatalkan
                                    </button>
                                </li>
                            </ul>
                        </div>
                        <button type="submit" class="sr-only">Cari penyewaan</button>
                    </form>
                    @if($isAdmin)
                        <button type="button" @click="$dispatch('open-tambah-sewa')" class="btn-aisya-dark inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-full border border-black/20 px-4 text-sm font-medium text-white shadow-sm transition hover:opacity-90">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                            Tambah Sewa
                        </button>
                    @endif
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[740px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th scope="col" class="w-10 px-2 py-3.5 text-center align-middle leading-none">NO</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PENYEWA</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">UNIT</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">DURASI</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">NOMINAL</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PERIODE SEWA</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">STATUS</th>
                            <th scope="col" class="px-2.5 py-3.5 text-right align-middle leading-none">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 border-b border-neutral-200 text-stone-950">
                        @php
                            $hariIni = \Carbon\Carbon::today('Asia/Jakarta');
                        @endphp
                        @forelse($penyewaan as $index => $sewa)
                            @php
                                if ($sewa->status === 'aktif') {
                                    $siklusBerjalan = $sewa->siklusBerjalan($hariIni);
                                    $tanggalMulai = $siklusBerjalan['mulai'];
                                    $tanggalAkhir = $siklusBerjalan['akhir'];
                                    $akanHabis = $sewa->segeraJatuhTempo($hariIni);
                                } else {
                                    $tanggalMulai = \Carbon\Carbon::parse($sewa->mulai->toDateString(), 'Asia/Jakarta')->startOfDay();
                                    $tanggalAkhir = $sewa->selesai !== null
                                        ? \Carbon\Carbon::parse($sewa->selesai->toDateString(), 'Asia/Jakarta')->startOfDay()
                                        : $tanggalMulai->copy()->addMonthsNoOverflow(max(1, (int) $sewa->masa_sewa));
                                    $akanHabis = false;
                                }
                                $labelStatus = match ($sewa->status) {
                                    'aktif' => 'AKTIF',
                                    'selesai' => 'KELUAR',
                                    default => 'DIBATALKAN',
                                };
                                $kelasStatus = match ($sewa->status) {
                                    'aktif' => $akanHabis ? 'bg-[#FFF7CC] text-[#633D2F]' : 'bg-[#6EFFA8] text-[#064E3B]',
                                    default => 'bg-[#C4C4C4] text-[#333333]',
                                };
                                $alasanNonaktif = !$isAdmin
                                    ? 'Hanya Admin yang dapat melakukan tindakan penyewaan'
                                    : 'Aksi tidak tersedia untuk penyewaan yang sudah keluar';
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-2 py-3.5 text-center align-middle font-semibold text-neutral-500">
                                    {{ $penyewaan->firstItem() + $index }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap">
                                    <p class="font-medium">{{ $sewa->penghuni->nama ?? 'Penghuni dihapus' }}</p>
                                    @if(!empty($sewa->penghuni->kontak))
                                        <p class="mt-0.5 text-xs text-neutral-500">{{ $sewa->penghuni->kontak }}</p>
                                    @endif
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap">
                                    <p class="font-medium">{{ $sewa->kamar->kode ?? '-' }}</p>
                                    @if(!empty($sewa->kamar->kelasKamar->nama))
                                        <p class="mt-0.5 text-xs text-neutral-500">{{ $sewa->kamar->kelasKamar->nama }}</p>
                                    @endif
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700">{{ $sewa->masa_sewa }} bln</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap font-medium">
                                    Rp{{ number_format($sewa->tarif, 0, ',', '.') }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700">
                                    {{ $tanggalMulai->locale('id')->translatedFormat('d M') }} –
                                    {{ $tanggalAkhir->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $kelasStatus }}"
                                        @if($akanHabis) title="Masa sewa berakhir dalam 7 hari" @endif>
                                        {{ $labelStatus }}
                                    </span>
                                </td>
                                <td class="px-2.5 py-3.5 align-middle text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button type="button" aria-label="Lihat detail penyewaan"
                                            title="Lihat detail penyewaan"
                                            data-nama="{{ $sewa->penghuni->nama ?? 'Penghuni dihapus' }}"
                                            data-kontak="{{ $sewa->penghuni->kontak ?? '—' }}"
                                            data-unit="{{ $sewa->kamar->kode ?? '-' }}"
                                            data-kelas="{{ $sewa->kamar->kelasKamar->nama ?? '—' }}"
                                            data-durasi="{{ $sewa->masa_sewa }} Bulan"
                                            data-nominal="Rp{{ number_format($sewa->tarif, 0, ',', '.') }}"
                                            data-periode="{{ $tanggalMulai->locale('id')->translatedFormat('d M Y').' – '.$tanggalAkhir->locale('id')->translatedFormat('d M Y') }}"
                                            data-status="{{ $labelStatus }}"
                                            data-akan-habis="{{ $akanHabis ? '1' : '0' }}"
                                            @click="selectedPenyewaan = {
                                                nama: $el.dataset.nama,
                                                kontak: $el.dataset.kontak,
                                                unit: $el.dataset.unit,
                                                kelas: $el.dataset.kelas,
                                                durasi: $el.dataset.durasi,
                                                nominal: $el.dataset.nominal,
                                                periode: $el.dataset.periode,
                                                status: $el.dataset.status,
                                                akanHabis: $el.dataset.akanHabis === '1',
                                            }"
                                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg bg-neutral-500 text-white shadow-sm transition hover:bg-neutral-600 active:bg-neutral-700">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z"
                                                    stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                            </svg>
                                        </button>
                                        @if($isAdmin && $sewa->status === 'aktif')
                                            <button type="button" aria-label="Edit penyewaan"
                                                title="Edit penyewaan"
                                                data-id="{{ $sewa->id }}"
                                                data-update-url="{{ route('penyewaan.update', $sewa) }}"
                                                data-kamar-id="{{ $sewa->kamar_id }}"
                                                data-kamar-label="{{ ($sewa->kamar->kode ?? '-').' — '.($sewa->kamar->kelasKamar->nama ?? '-').' · Rp'.number_format($sewa->kamar->kelasKamar->harga_kamar ?? 0, 0, ',', '.') }}"
                                                data-penghuni-id="{{ $sewa->penghuni_id }}"
                                                data-penghuni-label="{{ ($sewa->penghuni->nama ?? 'Penghuni dihapus').' — '.($sewa->penghuni->kontak ?? '') }}"
                                                data-mulai="{{ $sewa->mulai->toDateString() }}"
                                                data-masa-sewa="{{ (int) $sewa->masa_sewa }}"
                                                data-tarif="{{ (int) round((float) $sewa->tarif) }}"
                                                data-tagihan-exists="{{ $sewa->tagihan_exists ? '1' : '0' }}"
                                                @click="$dispatch('open-edit-sewa', {
                                                    id: Number($el.dataset.id),
                                                    update_url: $el.dataset.updateUrl,
                                                    kamar_id: Number($el.dataset.kamarId),
                                                    kamar_label: $el.dataset.kamarLabel,
                                                    penghuni_id: Number($el.dataset.penghuniId),
                                                    penghuni_label: $el.dataset.penghuniLabel,
                                                    mulai: $el.dataset.mulai,
                                                    masa_sewa: Number($el.dataset.masaSewa),
                                                    tarif: $el.dataset.tarif,
                                                    tagihan_exists: $el.dataset.tagihanExists === '1',
                                                })"
                                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg bg-black text-white shadow-sm transition hover:bg-neutral-800">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M5 2.8h6l4 4v5.1M11 2.8v4h4M5 2.8v14.4h4.2" stroke="currentColor"
                                                        stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                    <path d="m10.4 15.9 4.7-4.7a1.4 1.4 0 0 1 2 2l-4.7 4.7-2.7.7.7-2.7Z"
                                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                            <form action="{{ route('penyewaan.selesaikan', $sewa) }}" method="POST"
                                                onsubmit="return confirm('Selesaikan penyewaan kamar {{ $sewa->kamar->kode ?? '' }} oleh {{ $sewa->penghuni->nama ?? '' }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" aria-label="Checkout penyewaan" title="Checkout penyewaan"
                                                    class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#CC0000] text-white shadow-sm transition hover:bg-red-800">
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                        <path
                                                            d="M8 4H4.5A1.5 1.5 0 0 0 3 5.5v9A1.5 1.5 0 0 0 4.5 16H8M10 6l4 4-4 4m4-4H7"
                                                            stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" aria-label="Edit penyewaan"
                                                title="{{ $alasanNonaktif }}" disabled
                                                class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M5 2.8h6l4 4v5.1M11 2.8v4h4M5 2.8v14.4h4.2" stroke="currentColor"
                                                        stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                    <path d="m10.4 15.9 4.7-4.7a1.4 1.4 0 0 1 2 2l-4.7 4.7-2.7.7.7-2.7Z"
                                                        stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                        stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                            <button type="button" aria-label="Checkout penyewaan"
                                                title="{{ $alasanNonaktif }}" disabled
                                                class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path
                                                        d="M8 4H4.5A1.5 1.5 0 0 0 3 5.5v9A1.5 1.5 0 0 0 4.5 16H8M10 6l4 4-4 4m4-4H7"
                                                        stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                                        stroke-linejoin="round" />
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
                                    <p class="mt-1 text-sm text-neutral-500">
                                        {{ $isAdmin ? 'Coba ubah pencarian atau tambahkan penyewaan baru.' : 'Coba ubah kata kunci pencarian atau filter status.' }}
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flex flex-col gap-3 pt-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-neutral-500">
                    Menampilkan {{ $penyewaan->count() }} dari {{ $penyewaan->total() }} penyewaan
                </p>
                @if($penyewaan->hasPages())
                    <nav aria-label="Pagination" class="flex items-center justify-end gap-1">
                        @foreach($penyewaan->onEachSide(1)->linkCollection() as $tautan)
                            @if($tautan['label'] === '...')
                                <span aria-hidden="true" class="px-1 text-sm text-neutral-400">...</span>
                            @elseif(isset($tautan['page']))
                                @if($tautan['active'])
                                    <span aria-current="page"
                                        class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-black px-2 text-sm font-medium text-white shadow-sm">
                                        {{ $tautan['label'] }}
                                    </span>
                                @else
                                    <a href="{{ $tautan['url'] }}"
                                        class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-neutral-200 bg-white px-2 text-sm text-neutral-600 transition hover:bg-neutral-50">
                                        {{ $tautan['label'] }}
                                    </a>
                                @endif
                            @endif
                        @endforeach
                    </nav>
                @endif
            </div>
        </section>

        {{-- Modal Detail Penyewaan --}}
        <div
            x-cloak
            x-show="selectedPenyewaan"
            x-transition.opacity
            @click.self="selectedPenyewaan = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="detail-penyewaan-title"
                class="flex max-h-[92vh] w-full max-w-[520px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xl"
            >
                {{-- Header --}}
                <div class="flex shrink-0 items-start justify-between gap-3 border-b border-neutral-200 px-2 pb-3 pt-1">
                    <div>
                        <h2 id="detail-penyewaan-title" class="font-display text-lg font-semibold leading-tight text-stone-950">
                            Detail Penyewaan
                        </h2>
                        <p class="mt-0.5 font-sans text-xs font-normal text-neutral-500">
                            Detail penyewaan
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="selectedPenyewaan = null"
                        aria-label="Tutup detail penyewaan"
                        class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-neutral-700 transition hover:bg-neutral-100"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                {{-- Isi modal --}}
                <div class="min-h-0 flex-1 overflow-y-auto pt-3">
                    {{-- STATUS --}}
                    <div class="border-b border-neutral-200 px-2 pb-3">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">STATUS</p>
                        <div
                            :data-status-detail-penyewa="(selectedPenyewaan?.status || '').toLowerCase()"
                            class="mt-2 flex h-7 w-full items-center justify-center rounded-full px-3 font-sans text-[11px] font-bold tracking-wide"
                            :class="{
                                'bg-[#FFF7CC] text-[#633D2F]': selectedPenyewaan?.status === 'AKTIF' && selectedPenyewaan?.akanHabis,
                                'bg-[#6EFFA8] text-[#064E3B]': selectedPenyewaan?.status === 'AKTIF' && !selectedPenyewaan?.akanHabis,
                                'bg-[#C4C4C4] text-[#333333]': selectedPenyewaan?.status !== 'AKTIF',
                            }"
                            x-text="selectedPenyewaan?.status || '—'"
                        ></div>
                    </div>

                    {{-- NAMA & NOMOR HP --}}
                    <div class="grid grid-cols-1 gap-3 border-b border-neutral-200 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NAMA</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPenyewaan?.nama || '—'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NOMOR HP</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedPenyewaan?.kontak || '—'"></p>
                        </div>
                    </div>

                    {{-- UNIT & KELAS KAMAR --}}
                    <div class="grid grid-cols-1 gap-3 border-b border-neutral-200 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">UNIT</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPenyewaan?.unit || '—'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">KELAS KAMAR</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPenyewaan?.kelas || '—'"></p>
                        </div>
                    </div>

                    {{-- DURASI SEWA --}}
                    <div class="border-b border-neutral-200 px-2 py-2.5">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">DURASI SEWA</p>
                        <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPenyewaan?.durasi || '—'"></p>
                    </div>

                    {{-- NOMINAL & PERIODE SEWA --}}
                    <div class="grid grid-cols-1 gap-3 px-2 pb-2 pt-2.5 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NOMINAL</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPenyewaan?.nominal || '—'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">PERIODE SEWA</p>
                            <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPenyewaan?.periode || '—'"></p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @if($isAdmin)
        @push('modals')
            @php
                $kamarKosongData = !($adaKamarAktif ?? false);
                $penghuniKosongData = !($adaPenghuni ?? false);

                $semuaKamarTerisi = !$kamarKosongData && $kamar->isEmpty();
                $semuaPenghuniAktif = !$penghuniKosongData && $penghuni->isEmpty();

                $tidakBisaBuatSewa = $kamarKosongData || $penghuniKosongData || $semuaKamarTerisi || $semuaPenghuniAktif;

                $bukaModalTambahSewa = session('open_modal') === 'tambah-sewa'
                    || ($errors->any() && old('form_modal') === 'tambah-sewa');
            @endphp
            <div
                x-data="{
                    show: @js($bukaModalTambahSewa),
                    close() {
                        this.show = false;
                    },
                }"
                x-init="
                    $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                    if (show) { document.body.classList.add('overflow-hidden'); }
                "
                x-on:open-tambah-sewa.window="show = true"
                x-on:keydown.escape.window="if (show) close()"
                x-cloak
                x-show="show"
                x-transition.opacity
                @click.self="close()"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-6"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="tambah-penyewaan-title"
                    class="flex max-h-[90vh] w-full max-w-[620px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
                >
                    <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="tambah-penyewaan-title" class="font-display text-lg font-semibold text-stone-950">Tambah Sewa</h2>
                            <p class="mt-0.5 text-xs text-neutral-500">Catat penyewaan baru untuk penghuni dan kamar.</p>
                        </div>
                        <button
                            type="button"
                            @click="close()"
                            aria-label="Tutup modal tambah sewa"
                            class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                        >
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </header>

                    <form action="{{ route('penyewaan.store') }}" method="POST" class="flex min-h-0 flex-1 flex-col">
                        @csrf
                        <input type="hidden" name="form_modal" value="tambah-sewa">

                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                            @if($tidakBisaBuatSewa)
                                <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-sm text-amber-800">
                                    <p class="font-semibold">Penyewaan baru belum dapat dicatat</p>
                                    <ul class="mt-1 list-disc space-y-1 pl-5 text-xs">
                                        @if($kamarKosongData)
                                            <li>Belum ada kamar aktif yang terdaftar di sistem.</li>
                                        @elseif($semuaKamarTerisi)
                                            <li>Semua kamar aktif saat ini sedang terisi. Selesaikan sewa yang ada atau tambah/aktifkan kamar terlebih dahulu.</li>
                                        @endif

                                        @if($penghuniKosongData)
                                            <li>Belum ada data penghuni yang terdaftar di sistem.</li>
                                        @elseif($semuaPenghuniAktif)
                                            <li>Semua penghuni terdaftar sudah memiliki penyewaan aktif. Tambahkan data penghuni baru terlebih dahulu.</li>
                                        @endif
                                    </ul>
                                </div>
                            @endif

                            <div>
                                <label for="tambah_kamar_id" class="mb-1.5 block text-xs font-semibold text-stone-800">Kamar <span class="text-red-600">*</span></label>
                                <select id="tambah_kamar_id" name="kamar_id" required
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                    <option value="">Pilih kamar</option>
                                    @foreach($kamar as $itemKamar)
                                        <option value="{{ $itemKamar->id }}" @selected(old('form_modal') === 'tambah-sewa' && old('kamar_id') == $itemKamar->id)>
                                            {{ $itemKamar->kode }} — {{ $itemKamar->kelasKamar->nama ?? '-' }} ·
                                            Rp{{ number_format($itemKamar->kelasKamar->harga_kamar ?? 0, 0, ',', '.') }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($bukaModalTambahSewa)
                                    @error('kamar_id')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="tambah_penghuni_id" class="mb-1.5 block text-xs font-semibold text-stone-800">Penghuni <span class="text-red-600">*</span></label>
                                <select id="tambah_penghuni_id" name="penghuni_id" required
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                    <option value="">Pilih penghuni</option>
                                    @foreach($penghuni as $itemPenghuni)
                                        <option value="{{ $itemPenghuni->id }}" @selected(old('form_modal') === 'tambah-sewa' && old('penghuni_id') == $itemPenghuni->id)>
                                            {{ $itemPenghuni->nama }} — {{ $itemPenghuni->kontak }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($bukaModalTambahSewa)
                                    @error('penghuni_id')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="tambah_mulai" class="mb-1.5 block text-xs font-semibold text-stone-800">Tanggal mulai <span class="text-red-600">*</span></label>
                                    <input id="tambah_mulai" type="date" name="mulai" value="{{ old('form_modal') === 'tambah-sewa' ? old('mulai', today()->toDateString()) : today()->toDateString() }}" required
                                        class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                    @if($bukaModalTambahSewa)
                                        @error('mulai')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                                <div>
                                    <label for="tambah_masa_sewa" class="mb-1.5 block text-xs font-semibold text-stone-800">Siklus awal sewa (bulan) <span class="text-red-600">*</span></label>
                                    <input id="tambah_masa_sewa" name="masa_sewa" type="number" min="1" value="{{ old('form_modal') === 'tambah-sewa' ? old('masa_sewa', 1) : 1 }}" required
                                        class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                    @if($bukaModalTambahSewa)
                                        @error('masa_sewa')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                            </div>

                            <div>
                                <label for="tambah_tarif" class="mb-1.5 block text-xs font-semibold text-stone-800">Tarif per bulan <span class="font-normal text-neutral-400">(opsional)</span></label>
                                <input id="tambah_tarif" type="number" name="tarif" min="0" step="1000" value="{{ old('form_modal') === 'tambah-sewa' ? old('tarif') : '' }}"
                                    placeholder="Otomatis dari kelas kamar"
                                    class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                <p class="mt-1 text-xs text-neutral-500">
                                    Siklus awal hanya durasi awal; sewa bulanan berjalan terus hingga aksi Selesaikan Sewa.
                                </p>
                                @if($bukaModalTambahSewa)
                                    @error('tarif')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <footer class="flex shrink-0 flex-col-reverse gap-2.5 border-t border-neutral-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                            <button type="button" @click="close()"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100">
                                Batalkan
                            </button>
                            <button type="submit" @disabled($tidakBisaBuatSewa)
                                class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">
                                Simpan Penyewaan
                            </button>
                        </footer>
                    </form>
                </section>
            </div>

            @php
                $bukaModalEditSewa = session('open_modal') === 'edit-sewa'
                    || ($errors->any() && old('form_modal') === 'edit-sewa');
                $editInitial = $editSewaFallback ?? [
                    'id' => null,
                    'update_url' => '',
                    'kamar_id' => '',
                    'kamar_label' => '',
                    'penghuni_id' => '',
                    'penghuni_label' => '',
                    'mulai' => '',
                    'masa_sewa' => 1,
                    'tarif' => '',
                    'tagihan_exists' => false,
                ];
                if ($bukaModalEditSewa && old('form_modal') === 'edit-sewa') {
                    if (!($editInitial['tagihan_exists'] ?? false)) {
                        $editInitial['kamar_id'] = old('kamar_id', $editInitial['kamar_id']);
                        $editInitial['penghuni_id'] = old('penghuni_id', $editInitial['penghuni_id']);
                        $editInitial['mulai'] = old('mulai', $editInitial['mulai']);
                        $editInitial['masa_sewa'] = old('masa_sewa', $editInitial['masa_sewa']);
                    }
                    $editInitial['tarif'] = old('tarif', $editInitial['tarif']);
                }
            @endphp
            <div
                x-data="{
                    show: @js($bukaModalEditSewa),
                    editSewa: @js($editInitial),
                    availableKamarIds: @js($kamar->pluck('id')->map(fn ($id) => (int) $id)->values()),
                    availablePenghuniIds: @js($penghuni->pluck('id')->map(fn ($id) => (int) $id)->values()),
                    openEdit(data) {
                        this.editSewa = { ...data };
                        this.show = true;
                    },
                    close() {
                        this.show = false;
                    },
                }"
                x-init="
                    $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                    if (show) { document.body.classList.add('overflow-hidden'); }
                "
                x-on:open-edit-sewa.window="openEdit($event.detail)"
                x-on:keydown.escape.window="if (show) close()"
                x-cloak
                x-show="show"
                x-transition.opacity
                @click.self="close()"
                class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-6"
            >
                <section
                    role="dialog"
                    aria-modal="true"
                    aria-labelledby="edit-penyewaan-title"
                    class="flex max-h-[90vh] w-full max-w-[620px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
                >
                    <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="edit-penyewaan-title" class="font-display text-lg font-semibold text-stone-950">Edit Penyewaan</h2>
                            <p class="mt-0.5 text-xs text-neutral-500">Perbarui tarif sewa atau koreksi data sebelum tagihan terbit.</p>
                        </div>
                        <button
                            type="button"
                            @click="close()"
                            aria-label="Tutup modal edit penyewaan"
                            class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                        >
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </header>

                    <form :action="editSewa.update_url" method="POST" class="flex min-h-0 flex-1 flex-col">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_modal" value="edit-sewa">
                        <input type="hidden" name="edit_sewa_id" :value="editSewa.id">

                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                            @if($bukaModalEditSewa && $errors->any())
                                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                    <ul class="list-inside list-disc space-y-1">
                                        @foreach($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div x-show="editSewa.tagihan_exists" x-cloak role="status" class="rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-xs leading-relaxed text-sky-900">
                                Tagihan sudah pernah terbit untuk sewa ini. Kamar, penghuni, tanggal mulai, dan siklus awal dikunci untuk menjaga riwayat. Perubahan tarif hanya berlaku untuk tagihan periode berikutnya.
                            </div>

                            <template x-if="editSewa.tagihan_exists">
                                <div class="space-y-4">
                                    <div>
                                        <p class="mb-1.5 block text-xs font-semibold text-stone-800">Kamar</p>
                                        <div class="flex h-11 w-full items-center rounded-full border border-neutral-200 bg-neutral-100 px-4 text-sm text-neutral-600" x-text="editSewa.kamar_label || '—'"></div>
                                    </div>
                                    <div>
                                        <p class="mb-1.5 block text-xs font-semibold text-stone-800">Penghuni</p>
                                        <div class="flex h-11 w-full items-center rounded-full border border-neutral-200 bg-neutral-100 px-4 text-sm text-neutral-600" x-text="editSewa.penghuni_label || '—'"></div>
                                    </div>
                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <p class="mb-1.5 block text-xs font-semibold text-stone-800">Tanggal mulai</p>
                                            <div class="flex h-11 w-full items-center rounded-full border border-neutral-200 bg-neutral-100 px-4 text-sm text-neutral-600" x-text="editSewa.mulai || '—'"></div>
                                        </div>
                                        <div>
                                            <p class="mb-1.5 block text-xs font-semibold text-stone-800">Siklus awal sewa (bulan)</p>
                                            <div class="flex h-11 w-full items-center rounded-full border border-neutral-200 bg-neutral-100 px-4 text-sm text-neutral-600" x-text="(editSewa.masa_sewa || 1) + ' Bulan'"></div>
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!editSewa.tagihan_exists">
                                <div class="space-y-4">
                                    <div>
                                        <label for="edit_kamar_id" class="mb-1.5 block text-xs font-semibold text-stone-800">Kamar <span class="text-red-600">*</span></label>
                                        <select id="edit_kamar_id" name="kamar_id" required x-model="editSewa.kamar_id"
                                            class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                            <option value="">Pilih kamar</option>
                                            <template x-if="editSewa.kamar_id && !availableKamarIds.includes(Number(editSewa.kamar_id))">
                                                <option :value="editSewa.kamar_id" x-text="editSewa.kamar_label"></option>
                                            </template>
                                            @foreach($kamar as $itemKamar)
                                                <option value="{{ $itemKamar->id }}">
                                                    {{ $itemKamar->kode }} — {{ $itemKamar->kelasKamar->nama ?? '-' }} ·
                                                    Rp{{ number_format($itemKamar->kelasKamar->harga_kamar ?? 0, 0, ',', '.') }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if($bukaModalEditSewa)
                                            @error('kamar_id')
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div>
                                        <label for="edit_penghuni_id" class="mb-1.5 block text-xs font-semibold text-stone-800">Penghuni <span class="text-red-600">*</span></label>
                                        <select id="edit_penghuni_id" name="penghuni_id" required x-model="editSewa.penghuni_id"
                                            class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                            <option value="">Pilih penghuni</option>
                                            <template x-if="editSewa.penghuni_id && !availablePenghuniIds.includes(Number(editSewa.penghuni_id))">
                                                <option :value="editSewa.penghuni_id" x-text="editSewa.penghuni_label"></option>
                                            </template>
                                            @foreach($penghuni as $itemPenghuni)
                                                <option value="{{ $itemPenghuni->id }}">
                                                    {{ $itemPenghuni->nama }} — {{ $itemPenghuni->kontak }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @if($bukaModalEditSewa)
                                            @error('penghuni_id')
                                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                            @enderror
                                        @endif
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                        <div>
                                            <label for="edit_mulai" class="mb-1.5 block text-xs font-semibold text-stone-800">Tanggal mulai <span class="text-red-600">*</span></label>
                                            <input id="edit_mulai" type="date" name="mulai" required x-model="editSewa.mulai"
                                                class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                            @if($bukaModalEditSewa)
                                                @error('mulai')
                                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                        <div>
                                            <label for="edit_masa_sewa" class="mb-1.5 block text-xs font-semibold text-stone-800">Siklus awal sewa (bulan) <span class="text-red-600">*</span></label>
                                            <input id="edit_masa_sewa" name="masa_sewa" type="number" min="1" required x-model="editSewa.masa_sewa"
                                                class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                            @if($bukaModalEditSewa)
                                                @error('masa_sewa')
                                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                                @enderror
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </template>

                            <div>
                                <label for="edit_tarif" class="mb-1.5 block text-xs font-semibold text-stone-800">Tarif per bulan <span class="font-normal text-neutral-400">(opsional)</span></label>
                                <input id="edit_tarif" type="number" name="tarif" min="0" step="1" x-model="editSewa.tarif"
                                    placeholder="Otomatis dari kelas kamar"
                                    class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                                <p class="mt-1 text-xs text-neutral-500">
                                    Siklus awal hanya durasi awal; sewa bulanan berjalan terus hingga aksi Selesaikan Sewa.
                                </p>
                                @if($bukaModalEditSewa)
                                    @error('tarif')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <footer class="flex shrink-0 flex-col-reverse gap-2.5 border-t border-neutral-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                            <button type="button" @click="close()"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100">
                                Batalkan
                            </button>
                            <button type="submit"
                                class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90">
                                Simpan Perubahan
                            </button>
                        </footer>
                    </form>
                </section>
            </div>
        @endpush
    @endif
@endsection