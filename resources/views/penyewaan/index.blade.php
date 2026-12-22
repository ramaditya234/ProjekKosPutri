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

    <div
        class="space-y-6"
        x-data="{
            tambahSewaTerbuka: @js($errors->getBag('default')->any()),
            editSewaTerbuka: @js($errors->getBag('updateRental')->any()),
            detailSewaTerbuka: false,
            tarifKamar: @js(old('tarif', '')),
            updateUrl: @js(route('penyewaan.update', ['penyewaan' => '__ID__'])),
            completionUrl: @js(route('penyewaan.selesaikan', ['penyewaan' => '__ID__'])),
            penghuniAktifIds: @js($penghuniAktif),
            kamarTerpakaiIds: @js($kamarTerpakai),
            detailSewa: {},
            editSewa: {
                id: @js(old('penyewaan_id', '')),
                penghuniId: @js(old('penghuni_id', '')),
                kamarId: @js(old('kamar_id', '')),
                mulai: @js(old('mulai', '')),
                masaSewa: @js(old('masa_sewa', 1)),
                tarif: @js(old('tarif', '')),
            },
            bukaEditSewa(data) {
                this.editSewa = data;
                this.editSewaTerbuka = true;
            },
            bukaDetailSewa(data) {
                this.detailSewa = data;
                this.detailSewaTerbuka = true;
            },
        }"
        x-init="if (!tarifKamar) tarifKamar = $refs.kamar?.selectedOptions[0]?.dataset.tarif || ''; if (editSewa.id) editSewaTerbuka = true"
        @keydown.escape.window="tambahSewaTerbuka = false; editSewaTerbuka = false; detailSewaTerbuka = false"
    >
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

                    <button type="button" @click="tambahSewaTerbuka = true" class="btn-aisya-dark inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full border border-black/20 px-5 text-sm font-medium text-white transition hover:opacity-90">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                        Tambah Sewa
                    </button>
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
                            <th scope="col" class="w-40 px-3 py-4 text-center">TINDAKAN</th>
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
                                    'aktif' => 'AKTIF',
                                    'selesai' => 'KELUAR',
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
                                        <button
                                            type="button"
                                            aria-label="Lihat detail penyewaan {{ $sewa->penghuni->nama ?? '' }}"
                                            title="{{ $sewa->status === 'aktif' ? 'Lihat detail penyewaan' : 'Penyewaan sudah berakhir' }}"
                                            @disabled($sewa->status !== 'aktif')
                                            @if($sewa->status === 'aktif')
                                                data-nama="{{ $sewa->penghuni->nama ?? 'Penghuni dihapus' }}"
                                                data-unit="{{ $sewa->kamar->kode ?? '-' }}"
                                                data-status="Aktif"
                                                data-status-class="{{ $kelasStatus }}"
                                                data-mulai="{{ $tanggalMulai->locale('id')->translatedFormat('d M Y') }}"
                                                data-tarif="{{ number_format($sewa->tarif, 0, ',', '.') }}"
                                                @click="bukaDetailSewa({ id: {{ $sewa->id }}, nama: $el.dataset.nama, unit: $el.dataset.unit, status: $el.dataset.status, statusClass: $el.dataset.statusClass, mulai: $el.dataset.mulai, tarif: $el.dataset.tarif, active: true })"
                                            @endif
                                            @class([
                                                'flex h-8 w-8 items-center justify-center rounded-lg border transition',
                                                'border-neutral-300 bg-white text-neutral-700 hover:bg-neutral-100' => $sewa->status === 'aktif',
                                                'cursor-not-allowed border-neutral-200 bg-neutral-100 text-neutral-400' => $sewa->status !== 'aktif',
                                            ])
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                                                <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.4" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Edit penyewaan {{ $sewa->penghuni->nama ?? '' }}"
                                            title="{{ $sewa->status === 'aktif' ? 'Edit penyewaan' : 'Penyewaan sudah berakhir' }}"
                                            @disabled($sewa->status !== 'aktif')
                                            @if($sewa->status === 'aktif')
                                                @click="bukaEditSewa({ id: {{ $sewa->id }}, penghuniId: '{{ $sewa->penghuni_id }}', kamarId: '{{ $sewa->kamar_id }}', mulai: '{{ $sewa->mulai->format('Y-m-d') }}', masaSewa: {{ (int) $sewa->masa_sewa }}, tarif: '{{ $sewa->tarif }}' })"
                                            @endif
                                            @class([
                                                'flex h-8 w-8 items-center justify-center rounded-lg border transition',
                                                'btn-aisya-dark border-black/20 text-white hover:opacity-90' => $sewa->status === 'aktif',
                                                'cursor-not-allowed border-neutral-200 bg-neutral-100 text-neutral-400' => $sewa->status !== 'aktif',
                                            ])
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="m12.9 3.6 3.5 3.5M4 16l3.3-.7L16 6.6a1.4 1.4 0 0 0-2-2L5.3 13.3 4 16Z" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>

                                        @if($sewa->status === 'aktif' && $sewa->tagihan_count === 0)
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

        <div
            x-cloak
            x-show="tambahSewaTerbuka"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[1px] sm:p-6"
            @click.self="tambahSewaTerbuka = false"
        >
            <section
                x-show="tambahSewaTerbuka"
                x-transition
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-tambah-sewa-title"
                class="my-auto w-full max-w-xl rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xl sm:p-6"
            >
                <header class="flex items-start justify-between gap-4 border-b border-neutral-200 pb-4">
                    <div>
                        <h2 id="modal-tambah-sewa-title" class="px-2.5 pt-2.5 font-display text-xl font-semibold text-stone-950">Catat Sewa Baru</h2>
                        <p class="px-2.5 pb-2.5 pt-1 text-xs text-neutral-500">Tambahkan penyewa dan tentukan detail sewanya.</p>
                    </div>
                    <button type="button" @click="tambahSewaTerbuka = false" aria-label="Tutup dialog" class="mt-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-neutral-500 transition hover:bg-neutral-100 hover:text-stone-950">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                    </button>
                </header>

                @if($errors->getBag('default')->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form action="{{ route('penyewaan.store') }}" method="POST" class="flex flex-col gap-3.5 pt-3">
                    @csrf
                    <div class="flex flex-col gap-1.5">
                        <label for="modal_penghuni_id" class="px-2.5 py-1 text-sm font-medium text-stone-900">Pilih Penyewa</label>
                        <select id="modal_penghuni_id" name="penghuni_id" required class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                            <option value="">Pilih nama penyewa</option>
                            @foreach($penghuni as $itemPenghuni)
                                @php $sedangSewa = in_array($itemPenghuni->id, $penghuniAktif); @endphp
                                <option value="{{ $itemPenghuni->id }}" @selected(old('penghuni_id') == $itemPenghuni->id) @disabled($sedangSewa)>
                                    {{ $itemPenghuni->nama }}{{ $sedangSewa ? ' (Sudah memiliki sewa aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('penghuni_id')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="modal_kamar_id" class="px-2.5 py-1 text-sm font-medium text-stone-900">Pilih Unit Kamar</label>
                        <select id="modal_kamar_id" name="kamar_id" x-ref="kamar" @change="tarifKamar = $event.target.selectedOptions[0]?.dataset.tarif || ''" required class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                            <option value="" data-tarif="">Pilih unit kamar</option>
                            @foreach($kamar as $itemKamar)
                                @php
                                    $terpakai = in_array($itemKamar->id, $kamarTerpakai);
                                    $hargaKamar = $itemKamar->kelasKamar->harga_kamar ?? 0;
                                @endphp
                                <option value="{{ $itemKamar->id }}" data-tarif="{{ $hargaKamar }}" @selected(old('kamar_id') == $itemKamar->id) @disabled($terpakai)>
                                    {{ $itemKamar->kode }} — {{ $itemKamar->kelasKamar->nama ?? '-' }}{{ $terpakai ? ' (Sedang ditempati)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('kamar_id')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <span class="px-2.5 py-1 text-sm font-medium text-stone-900">Periode tagihan</span>
                        <div class="flex h-12 items-center justify-between rounded-full border border-black/20 bg-white px-4 text-sm">
                            <span>Setiap</span>
                            <span class="border-l border-black/20 py-1 pl-4 text-neutral-600">Bulanan</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="modal_mulai" class="px-2.5 py-1 text-sm font-medium text-stone-900">Tanggal Masuk</label>
                        <input id="modal_mulai" type="date" name="mulai" value="{{ old('mulai', today()->toDateString()) }}" required class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                        @error('mulai')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <input type="hidden" name="masa_sewa" value="1">
                    <div class="flex flex-col gap-1.5">
                        <label for="modal_tarif" class="px-2.5 py-1 text-sm font-medium text-stone-900">Harga Sewa per Bulan</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm text-neutral-500">Rp</span>
                            <input id="modal_tarif" type="number" name="tarif" min="0" step="1000" x-model="tarifKamar" readonly placeholder="Pilih kamar untuk melihat harga" class="h-12 w-full rounded-full border border-black/20 bg-neutral-50 pl-11 pr-4 text-sm text-stone-900 outline-none placeholder:text-neutral-400">
                        </div>
                        @error('tarif')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <footer class="mt-3 flex flex-col-reverse gap-3 border-t border-neutral-200 pt-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="tambahSewaTerbuka = false" class="inline-flex h-11 items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-800 transition hover:bg-neutral-100">Batalkan</button>
                        <button type="submit" class="btn-aisya-dark inline-flex h-11 items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90">Simpan Penyewaan</button>
                    </footer>
                </form>
            </section>
        </div>

        <div
            x-cloak
            x-show="editSewaTerbuka"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[1px] sm:p-6"
            @click.self="editSewaTerbuka = false"
        >
            <section
                x-show="editSewaTerbuka"
                x-transition
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-edit-sewa-title"
                class="my-auto w-full max-w-xl rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xl sm:p-6"
            >
                <header class="flex items-start justify-between gap-4 border-b border-neutral-200 pb-4">
                    <div>
                        <h2 id="modal-edit-sewa-title" class="px-2.5 pt-2.5 font-display text-xl font-semibold text-stone-950">Edit Penyewaan</h2>
                        <p class="px-2.5 pb-2.5 pt-1 text-xs text-neutral-500">Perbarui penyewaan aktif.</p>
                    </div>
                    <button type="button" @click="editSewaTerbuka = false" aria-label="Tutup dialog" class="mt-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-neutral-500 transition hover:bg-neutral-100 hover:text-stone-950">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                    </button>
                </header>

                @if($errors->getBag('updateRental')->any())
                    <div class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800" role="alert">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach($errors->getBag('updateRental')->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form x-bind:action="updateUrl.replace('__ID__', editSewa.id)" method="POST" class="flex flex-col gap-3.5 pt-3">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="penyewaan_id" x-model="editSewa.id">
                    <input type="hidden" name="masa_sewa" x-model="editSewa.masaSewa">

                    <div class="flex flex-col gap-1.5">
                        <label for="edit_penghuni_id" class="px-2.5 py-1 text-sm font-medium text-stone-900">Pilih Penyewa</label>
                        <select id="edit_penghuni_id" name="penghuni_id" x-model="editSewa.penghuniId" required class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                            <option value="">Pilih nama penyewa</option>
                            @foreach($penghuni as $itemPenghuni)
                                <option value="{{ $itemPenghuni->id }}" :disabled="penghuniAktifIds.includes({{ $itemPenghuni->id }}) && Number(editSewa.penghuniId) !== {{ $itemPenghuni->id }}">
                                    {{ $itemPenghuni->nama }}{{ in_array($itemPenghuni->id, $penghuniAktif) ? ' (Sudah memiliki sewa aktif)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('penghuni_id', 'updateRental')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="edit_kamar_id" class="px-2.5 py-1 text-sm font-medium text-stone-900">Pilih Unit Kamar</label>
                        <select id="edit_kamar_id" name="kamar_id" x-model="editSewa.kamarId" @change="editSewa.tarif = $event.target.selectedOptions[0]?.dataset.tarif || ''" required class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                            <option value="" data-tarif="">Pilih unit kamar</option>
                            @foreach($kamar as $itemKamar)
                                @php $hargaKamar = $itemKamar->kelasKamar->harga_kamar ?? 0; @endphp
                                <option value="{{ $itemKamar->id }}" data-tarif="{{ $hargaKamar }}" :disabled="kamarTerpakaiIds.includes({{ $itemKamar->id }}) && Number(editSewa.kamarId) !== {{ $itemKamar->id }}">
                                    {{ $itemKamar->kode }} — {{ $itemKamar->kelasKamar->nama ?? '-' }}{{ in_array($itemKamar->id, $kamarTerpakai) ? ' (Sedang ditempati)' : '' }}
                                </option>
                            @endforeach
                        </select>
                        @error('kamar_id', 'updateRental')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <span class="px-2.5 py-1 text-sm font-medium text-stone-900">Periode tagihan</span>
                        <div class="flex h-12 items-center justify-between rounded-full border border-black/20 bg-white px-4 text-sm">
                            <span>Setiap</span>
                            <span class="border-l border-black/20 py-1 pl-4 text-neutral-600">Bulanan</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="edit_mulai" class="px-2.5 py-1 text-sm font-medium text-stone-900">Tanggal Masuk</label>
                        <input id="edit_mulai" type="date" name="mulai" x-model="editSewa.mulai" required class="h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                        @error('mulai', 'updateRental')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="edit_tarif" class="px-2.5 py-1 text-sm font-medium text-stone-900">Harga Sewa</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-4 flex items-center text-sm text-neutral-500">Rp</span>
                            <input id="edit_tarif" type="number" name="tarif" min="0" step="1000" x-model="editSewa.tarif" class="h-12 w-full rounded-full border border-black/20 bg-white pl-11 pr-4 text-sm text-stone-900 outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                        </div>
                        @error('tarif', 'updateRental')<p class="px-2.5 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <footer class="mt-3 flex flex-col-reverse gap-3 border-t border-neutral-200 pt-4 sm:flex-row sm:justify-end">
                        <button type="button" @click="editSewaTerbuka = false" class="inline-flex h-11 items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-800 transition hover:bg-neutral-100">Batalkan</button>
                        <button type="submit" class="btn-aisya-dark inline-flex h-11 items-center justify-center rounded-full border border-black/60 px-5 text-sm font-medium text-white transition hover:opacity-90">Simpan perubahan</button>
                    </footer>
                </form>
            </section>
        </div>

        <div
            x-cloak
            x-show="detailSewaTerbuka"
            x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-black/50 p-4 backdrop-blur-[1px] sm:p-6"
            @click.self="detailSewaTerbuka = false"
        >
            <section
                x-show="detailSewaTerbuka"
                x-transition
                role="dialog"
                aria-modal="true"
                aria-labelledby="modal-detail-sewa-title"
                class="my-auto w-full max-w-xl rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xl sm:p-6"
            >
                <header class="flex items-start justify-between gap-4 border-b border-neutral-200 pb-4">
                    <div>
                        <h2 id="modal-detail-sewa-title" class="px-2.5 pt-2.5 font-display text-xl font-semibold text-stone-950">Detail Penyewaan</h2>
                        <p class="px-2.5 pb-2.5 pt-1 text-xs text-neutral-500">Informasi penyewa dan masa sewa.</p>
                    </div>
                    <button type="button" @click="detailSewaTerbuka = false" aria-label="Tutup detail penyewaan" class="mt-2 flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-neutral-500 transition hover:bg-neutral-100 hover:text-stone-950">
                        <svg class="h-5 w-5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                    </button>
                </header>

                <div class="mt-4 flex flex-col gap-3.5">
                    <div class="border-b border-neutral-200 pb-3">
                        <p class="border-t border-neutral-200 px-2.5 py-2 text-xs font-semibold tracking-wide text-neutral-500">STATUS</p>
                        <span x-text="detailSewa.status" :class="detailSewa.statusClass" class="inline-flex rounded-full px-3 py-1 text-[10px] font-bold"></span>
                    </div>

                    <dl class="divide-y divide-neutral-200">
                        <div class="py-3">
                            <dt class="border-t border-neutral-200 px-2.5 py-2 text-xs font-semibold tracking-wide text-neutral-500">NAMA</dt>
                            <dd x-text="detailSewa.nama" class="px-2.5 text-sm font-semibold text-stone-950"></dd>
                        </div>
                        <div class="py-3">
                            <dt class="border-t border-neutral-200 px-2.5 py-2 text-xs font-semibold tracking-wide text-neutral-500">UNIT</dt>
                            <dd x-text="detailSewa.unit" class="px-2.5 text-sm font-semibold text-stone-950"></dd>
                        </div>
                        <div class="py-3">
                            <dt class="border-t border-neutral-200 px-2.5 py-2 text-xs font-semibold tracking-wide text-neutral-500">PERIODE TAGIHAN</dt>
                            <dd class="px-2.5 text-sm font-semibold text-stone-950">Bulanan</dd>
                        </div>
                        <div class="grid grid-cols-2 divide-x divide-neutral-200 border-t border-neutral-200 py-2">
                            <div class="px-2.5 py-2">
                                <dt class="text-xs font-semibold tracking-wide text-neutral-500">NOMINAL</dt>
                                <dd class="mt-2 text-sm font-semibold text-stone-950">Rp<span x-text="detailSewa.tarif"></span></dd>
                            </div>
                            <div class="px-2.5 py-2">
                                <dt class="text-xs font-semibold tracking-wide text-neutral-500">MULAI SEWA</dt>
                                <dd class="mt-2 text-sm font-semibold text-stone-950"><span x-text="detailSewa.mulai"></span> · <span x-text="detailSewa.status"></span></dd>
                            </div>
                        </div>
                    </dl>

                    <div class="rounded-lg bg-neutral-100 px-3 py-3 text-xs leading-5 text-neutral-500">
                        Tagihan terbit bulanan otomatis selama sewa aktif.
                    </div>

                    <form
                        x-show="detailSewa.active"
                        x-bind:action="completionUrl.replace('__ID__', detailSewa.id)"
                        method="POST"
                        onsubmit="return confirm('Akhiri penyewaan ini? Kamar akan tersedia kembali.')"
                    >
                        @csrf
                        @method('PATCH')
                        <button type="submit" class="inline-flex h-11 w-full items-center justify-center rounded-lg bg-red-800 px-4 text-sm font-semibold text-white transition hover:bg-red-900">
                            Akhiri sewa
                        </button>
                    </form>
                </div>
            </section>
        </div>
    </div>
@endsection