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

    <div class="mx-auto max-w-3xl space-y-6">
        <div>
            <a href="{{ route('penyewaan.index') }}"
                class="text-sm font-medium text-neutral-500 transition hover:text-stone-950">← Kembali ke penyewaan</a>
            <h1 class="mt-3 font-display text-2xl font-semibold tracking-tight text-stone-950 sm:text-3xl">Catat Penyewaan
                Baru</h1>
            <p class="mt-2 text-sm text-neutral-500">Pilih kamar dan penghuni, lalu tentukan tanggal mulai serta tarif sewa.
            </p>
        </div>

        @if($tidakBisaBuatSewa)
            <div role="alert" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                <p class="font-semibold">Penyewaan baru belum dapat dicatat</p>
                <ul class="mt-1 list-disc space-y-1 pl-5 text-xs">
                    @if($kamarKosongData)
                        <li>Belum ada kamar aktif yang terdaftar di sistem.</li>
                    @elseif($semuaKamarTerisi)
                        <li>Semua kamar aktif saat ini sedang terisi. Selesaikan sewa yang ada atau tambah/aktifkan kamar terlebih
                            dahulu.</li>
                    @endif

                    @if($penghuniKosongData)
                        <li>Belum ada data penghuni yang terdaftar di sistem.</li>
                    @elseif($semuaPenghuniAktif)
                        <li>Semua penghuni terdaftar sudah memiliki penyewaan aktif. Tambahkan data penghuni baru terlebih dahulu.
                        </li>
                    @endif
                </ul>
            </div>
        @endif

        <form action="{{ route('penyewaan.store') }}" method="POST"
            class="space-y-6 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-8">
            @csrf

            <div>
                <label for="kamar_id" class="mb-2 block text-sm font-medium text-stone-800">Kamar <span
                        class="text-red-600">*</span></label>
                <select id="kamar_id" name="kamar_id" required
                    class="w-full rounded-xl border border-neutral-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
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
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div>
                <label for="penghuni_id" class="mb-2 block text-sm font-medium text-stone-800">Penghuni <span
                        class="text-red-600">*</span></label>
                <select id="penghuni_id" name="penghuni_id" required
                    class="w-full rounded-xl border border-neutral-300 bg-white px-4 py-3 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                    <option value="">Pilih penghuni</option>
                    @foreach($penghuni as $itemPenghuni)
                        @php $sedangSewa = in_array($itemPenghuni->id, $penghuniAktif); @endphp
                        <option value="{{ $itemPenghuni->id }}" @selected(old('penghuni_id') == $itemPenghuni->id)
                            @disabled($sedangSewa)>
                            {{ $itemPenghuni->nama }} —
                            {{ $itemPenghuni->kontak }}{{ $sedangSewa ? ' (Memiliki sewa aktif)' : '' }}
                        </option>
                    @endforeach
                </select>
                @error('penghuni_id')
                <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="mulai" class="mb-2 block text-sm font-medium text-stone-800">Tanggal mulai <span
                            class="text-red-600">*</span></label>
                    <input id="mulai" type="date" name="mulai" value="{{ old('mulai', today()->toDateString()) }}" required
                        class="w-full rounded-xl border border-neutral-300 px-4 py-3 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                    @error('mulai')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="masa_sewa" class="mb-2 block text-sm font-medium text-stone-800">Siklus awal sewa (bulan)
                        <span class="text-red-600">*</span></label>
                    <input id="masa_sewa" name="masa_sewa" type="number" min="1" value="{{ old('masa_sewa', 1) }}" required
                        class="w-full rounded-xl border border-neutral-300 px-4 py-3 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                    <p class="mt-1 text-xs text-neutral-500">
                        Hanya durasi siklus awal. Sewa bulanan berjalan terus hingga aksi Selesaikan Sewa.
                    </p>
                    @error('masa_sewa')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="tarif" class="mb-2 block text-sm font-medium text-stone-800">Tarif per bulan</label>
                    <input id="tarif" type="number" name="tarif" min="0" step="1000" value="{{ old('tarif') }}"
                        placeholder="Otomatis dari kelas kamar"
                        class="w-full rounded-xl border border-neutral-300 px-4 py-3 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200">
                    @error('tarif')
                    <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-neutral-200 pt-5 sm:flex-row sm:justify-end">
                <a href="{{ route('penyewaan.index') }}"
                    class="inline-flex h-11 items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100">Batal</a>
                <button type="submit" @disabled($tidakBisaBuatSewa)
                    class="btn-aisya-dark inline-flex h-11 items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50">Simpan
                    Penyewaan</button>
            </div>
        </form>
    </div>
@endsection