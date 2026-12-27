@extends('layouts.penyewa')

@section('title', 'Konfirmasi Pembayaran')

@section('content')
    @php
        $kembali = route('penyewa.tagihan.index', ['tagihan' => $data['id']]);
        $nominal = 'Rp'.number_format($data['nominal'], 0, ',', '.');
        $input = 'mt-2 h-12 w-full rounded-full border border-black/20 bg-white px-4 text-sm focus:ring-2 focus:ring-black/20';
    @endphp
    <div class="space-y-6">
        <a class="text-sm hover:underline" href="{{ $kembali }}">← Kembali ke Tagihan &amp; Pembayaran</a>
        <div>
            <h1 class="font-display text-2xl font-medium tracking-tight sm:text-3xl">Konfirmasi Pembayaran</h1>
            <p class="mt-2 text-sm text-neutral-600">Isi data pembayaran dan unggah bukti transfer untuk diverifikasi.</p>
        </div>
        <div class="grid items-start gap-5 lg:grid-cols-3">
            <aside class="space-y-4 rounded-2xl border border-neutral-200 bg-white p-5 lg:order-last">
                <h2 class="font-display text-lg font-semibold">Rincian Tagihan</h2>
                <p class="text-sm">{{ $data['periode_label'] }}</p>
                <x-status-badge :status="$data['status'] === 'terlambat' ? 'menunggak' : 'belum bayar'" />
                <dl class="space-y-4 border-t border-neutral-200 pt-4 text-sm">
                    <div><dt class="text-neutral-500">Kamar</dt><dd>{{ $data['kamar'] }}</dd></div>
                    <div><dt class="text-neutral-500">Jatuh tempo</dt><dd>{{ $data['jatuh_tempo'] }}</dd></div>
                    <div><dt class="text-neutral-500">Sisa tagihan</dt><dd class="font-display text-2xl">{{ $nominal }}</dd></div>
                </dl>
                <p class="border-t border-neutral-200 pt-4 text-sm text-neutral-600">Setelah dikirim, status pemeriksaan Admin dapat dilihat di Riwayat Pembayaran.</p>
            </aside>
            <form method="post" enctype="multipart/form-data" action="{{ route('penyewa.pembayaran.store', $data['id']) }}"
                class="min-w-0 space-y-5 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-7 lg:col-span-2">
                @csrf
                <h2 class="font-display text-lg font-semibold">Data Pembayaran</h2>
                <div class="grid gap-5 text-sm sm:grid-cols-2">
                    <label class="min-w-0">Nama lengkap
                        <input class="{{ $input }}" readonly value="{{ auth()->user()->nama }}">
                    </label>
                    <label class="min-w-0">Tanggal transfer
                        <input class="{{ $input }}" type="date" name="tgl_transfer" required max="{{ now('Asia/Jakarta')->toDateString() }}" value="{{ old('tgl_transfer') }}">
                    </label>
                    <label class="min-w-0">Nominal tagihan
                        <input class="{{ $input }}" readonly value="{{ $nominal }}">
                    </label>
                    <input type="hidden" name="nominal" value="{{ $data['nominal'] }}">
                    <label class="min-w-0">Bank / metode pembayaran
                        <input class="{{ $input }}" required name="metode_pembayaran" maxlength="40" value="{{ old('metode_pembayaran') }}" placeholder="Contoh BCA atau BRI">
                    </label>
                </div>
                <div class="rounded-xl border border-dashed border-neutral-300 bg-neutral-50 p-4">
                    <label for="bukti_tf" class="text-sm font-medium">Unggah bukti transfer</label>
                    <p id="format-bukti" class="mt-1 text-xs text-neutral-600">JPG, PNG, WebP atau PDF hingga 5 MB. Pastikan tanggal dan nominal terbaca.</p>
                    <input id="bukti_tf" aria-describedby="format-bukti" name="bukti_tf" required type="file" accept="image/jpeg,image/png,image/webp,application/pdf"
                        class="mt-4 w-full text-sm file:mr-3 file:rounded-full file:border file:border-neutral-300 file:bg-white file:px-4 file:py-2">
                </div>
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <span class="text-sm text-neutral-600">Bayar penuh dalam satu transfer.</span>
                    <button class="btn-aisya-dark min-h-11 rounded-full px-5 py-2 text-sm font-medium text-white" type="submit">Konfirmasi Pembayaran</button>
                </div>
            </form>
        </div>
    </div>
@endsection
