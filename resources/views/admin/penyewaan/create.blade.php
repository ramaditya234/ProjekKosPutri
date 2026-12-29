@extends('layouts.app')

@section('title', 'Tambah Penyewaan')

@section('content')
    @php
        $kamarKosongData = $kamar->isEmpty();
        $penghuniKosongData = $penghuni->isEmpty();

        $semuaKamarTerisi = !$kamarKosongData
            && $kamar->whereNotIn('id', $kamarTerpakai)->isEmpty();

        $semuaPenghuniAktif = !$penghuniKosongData
            && $penghuni->whereNotIn('id', $penghuniAktif)->isEmpty();

        $tidakBisaBuatSewa = $kamarKosongData || $penghuniKosongData || $semuaKamarTerisi || $semuaPenghuniAktif;
    @endphp

    <div
        x-data="{
            closeModal() {
                window.location.href = @js(route('penyewaan.index'));
            },
        }"
        @keydown.escape.window="closeModal()"
        @click.self="closeModal()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-6"
    >
        <section
            role="dialog"
            aria-modal="true"
            aria-labelledby="tambah-penyewaan-title"
            class="max-h-[90vh] w-full max-w-[620px] overflow-y-auto rounded-2xl border border-neutral-200 bg-white shadow-2xl"
        >
            <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                <div>
                    <h1 id="tambah-penyewaan-title" class="font-display text-lg font-semibold text-stone-950">Tambah Sewa</h1>
                    <p class="mt-0.5 text-xs text-neutral-500">Catat penyewaan baru untuk penghuni dan kamar.</p>
                </div>
                <a
                    href="{{ route('penyewaan.index') }}"
                    aria-label="Tutup modal tambah sewa"
                    class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                >
                    <span aria-hidden="true">&times;</span>
                </a>
            </header>

            <form action="{{ route('penyewaan.store') }}" method="POST" class="space-y-4 px-5 py-4 sm:px-6">
                @csrf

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
                    <label for="kamar_id" class="mb-1.5 block text-xs font-semibold text-stone-800">Kamar <span class="text-red-600">*</span></label>
                    <select id="kamar_id" name="kamar_id" required
                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                        <option value="">Pilih kamar</option>
                        @foreach($kamar as $itemKamar)
                            @php $terpakai = in_array($itemKamar->id, $kamarTerpakai); @endphp
                            <option value="{{ $itemKamar->id }}" @selected(old('kamar_id') == $itemKamar->id) @disabled($terpakai)>
                                {{ $itemKamar->kode }} — {{ $itemKamar->kelasKamar->nama ?? '-' }} ·
                                Rp{{ number_format($itemKamar->kelasKamar->harga_kamar ?? 0, 0, ',', '.') }}{{ $terpakai ? ' (Sedang ditempati)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('kamar_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="penghuni_id" class="mb-1.5 block text-xs font-semibold text-stone-800">Penghuni <span class="text-red-600">*</span></label>
                    <select id="penghuni_id" name="penghuni_id" required
                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                        <option value="">Pilih penghuni</option>
                        @foreach($penghuni as $itemPenghuni)
                            @php $sedangSewa = in_array($itemPenghuni->id, $penghuniAktif); @endphp
                            <option value="{{ $itemPenghuni->id }}" @selected(old('penghuni_id') == $itemPenghuni->id) @disabled($sedangSewa)>
                                {{ $itemPenghuni->nama }} —
                                {{ $itemPenghuni->kontak }}{{ $sedangSewa ? ' (Memiliki sewa aktif)' : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('penghuni_id')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <label for="mulai" class="mb-1.5 block text-xs font-semibold text-stone-800">Tanggal mulai <span class="text-red-600">*</span></label>
                        <input id="mulai" type="date" name="mulai" value="{{ old('mulai', today()->toDateString()) }}" required
                            class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                        @error('mulai')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                    <div>
                        <label for="masa_sewa" class="mb-1.5 block text-xs font-semibold text-stone-800">Siklus awal sewa (bulan) <span class="text-red-600">*</span></label>
                        <input id="masa_sewa" name="masa_sewa" type="number" min="1" value="{{ old('masa_sewa', 1) }}" required
                            class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                        @error('masa_sewa')
                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div>
                    <label for="tarif" class="mb-1.5 block text-xs font-semibold text-stone-800">Tarif per bulan <span class="font-normal text-neutral-400">(opsional)</span></label>
                    <input id="tarif" type="number" name="tarif" min="0" step="1000" value="{{ old('tarif') }}"
                        placeholder="Otomatis dari kelas kamar"
                        class="h-11 w-full rounded-full border border-neutral-300 px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                    <p class="mt-1 text-xs text-neutral-500">
                        Siklus awal hanya durasi awal; sewa bulanan berjalan terus hingga aksi Selesaikan Sewa.
                    </p>
                    @error('tarif')
                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                    @enderror
                </div>

                <div class="flex flex-col-reverse gap-2.5 border-t border-neutral-200 pt-4 sm:flex-row sm:justify-end">
                    <a href="{{ route('penyewaan.index') }}"
                        class="inline-flex h-10 items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100">
                        Batalkan
                    </a>
                    <button type="submit" @disabled($tidakBisaBuatSewa)
                        class="btn-aisya-dark inline-flex h-10 items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">
                        Simpan Penyewaan
                    </button>
                </div>
            </form>
        </section>
    </div>
@endsection