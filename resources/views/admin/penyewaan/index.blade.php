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
                    <form method="GET" action="{{ route('penyewaan.index') }}"
                        class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label for="q" class="sr-only">Cari nama penghuni atau unit</label>
                        <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari penghuni atau unit"
                            class="h-10 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200 sm:w-64">

                        <label id="status-label" class="sr-only">Filter status penyewaan</label>
                        <div x-data="{ open: false, value: @js($status) }" @click.outside="open = false"
                            @keydown.escape.window="if (open) { open = false; $refs.statusTrigger.focus() }"
                            class="relative shrink-0">
                            <input type="hidden" name="status" :value="value">
                            <button x-ref="statusTrigger" type="button" aria-haspopup="listbox"
                                aria-labelledby="status-label" aria-controls="status-options"
                                :aria-expanded="open.toString()" @click="open = !open"
                                @keydown.arrow-down.prevent="open = true; $nextTick(() => $refs.optionSemua.focus())"
                                class="box-border inline-flex h-10 w-[156px] shrink-0 items-center justify-between gap-6 whitespace-nowrap rounded-full border border-neutral-400 bg-white py-2 pl-4 pr-3 text-left text-sm text-stone-800 outline-none transition focus:ring-2 focus:ring-neutral-200">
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
                        <a href="{{ route('penyewaan.create') }}"
                            class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full bg-black px-5 text-sm font-medium text-white shadow-sm transition hover:bg-neutral-800">
                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                            </svg>
                            Tambah Sewa
                        </a>
                    @endif
                </div>
            </div>

          <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-sm" style="min-width: 960px;">
                    <colgroup>
                        <col style="width: 5%;">
                        <col style="width: 18%;">
                        <col style="width: 15%;">
                        <col style="width: 9%;">
                        <col style="width: 12%;">
                        <col style="width: 17%;">
                        <col style="width: 10%;">
                        <col style="width: 14%;">
                    </colgroup>
                    <thead>
                        <tr class="border-b border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th scope="col" class="px-4 py-4 text-center">NO</th>
                            <th scope="col" class="px-4 py-4">PENYEWA</th>
                            <th scope="col" class="px-4 py-4">UNIT</th>
                            <th scope="col" class="px-4 py-4 text-center">DURASI</th>
                            <th scope="col" class="px-4 py-4">NOMINAL</th>
                            <th scope="col" class="px-4 py-4">PERIODE SEWA</th>
                            <th scope="col" class="px-4 py-4 text-center">STATUS</th>
                            <th scope="col" class="px-4 py-4 text-center">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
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
                                <td class="px-4 py-4 text-center text-sm font-semibold text-neutral-500">
                                    {{ $penyewaan->firstItem() + $index }}
                                </td>
                                <td class="px-4 py-4">
                                    <p class="font-medium">{{ $sewa->penghuni->nama ?? 'Penghuni dihapus' }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $sewa->penghuni->kontak ?? '' }}</p>
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap">
                                    <p class="font-medium">{{ $sewa->kamar->kode ?? '-' }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $sewa->kamar->kelasKamar->nama ?? '' }}</p>
                                </td>
                                <td class="px-4 py-4 text-center whitespace-nowrap">{{ $sewa->masa_sewa }} bln</td>
                                <td class="px-4 py-4 whitespace-nowrap font-medium">
                                    Rp{{ number_format($sewa->tarif, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-4 whitespace-nowrap text-neutral-700">
                                    {{ $tanggalMulai->locale('id')->translatedFormat('d M') }} -
                                    {{ $tanggalAkhir->locale('id')->translatedFormat('d M Y') }}
                                </td>
                                <td class="px-4 py-4 text-center whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-3 py-1.5 text-xs font-bold {{ $kelasStatus }}"
                                        @if($akanHabis) title="Masa sewa berakhir dalam 7 hari" @endif>
                                        {{ $labelStatus }}
                                    </span>
                                </td>
                                <td class="px-4 py-4">
                                    <div class="flex items-center justify-center gap-2">
                                        @if($isAdmin && $sewa->status === 'aktif')
                                            {{-- TODO: Aktifkan tombol detail dan edit setelah route/handler tersedia. --}}
                                            <button type="button" aria-label="Lihat detail penyewaan"
                                                title="TODO: Route detail penyewaan belum tersedia" disabled
                                                class="flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg bg-[#B0B0B0] text-white shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z"
                                                        stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                    <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                                </svg>
                                            </button>
                                            <button type="button" aria-label="Edit penyewaan"
                                                title="TODO: Route edit penyewaan belum tersedia" disabled
                                                class="flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg bg-black text-white shadow-sm">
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
                                                    class="flex h-9 w-9 items-center justify-center rounded-lg bg-[#CC0000] text-white shadow-sm transition hover:bg-red-800">
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                        <path
                                                            d="M8 4H4.5A1.5 1.5 0 0 0 3 5.5v9A1.5 1.5 0 0 0 4.5 16H8M10 6l4 4-4 4m4-4H7"
                                                            stroke="currentColor" stroke-width="1.6" stroke-linecap="round"
                                                            stroke-linejoin="round" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" aria-label="Lihat detail penyewaan"
                                                title="{{ $alasanNonaktif }}" disabled
                                                class="flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z"
                                                        stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                    <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                                </svg>
                                            </button>
                                            <button type="button" aria-label="Edit penyewaan"
                                                title="{{ $alasanNonaktif }}" disabled
                                                class="flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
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
                                                class="flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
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

            <div
                class="flex flex-col gap-3 border-t border-neutral-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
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
    </div>
@endsection