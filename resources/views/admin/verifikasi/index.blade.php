@extends('layouts.app')

@section('title', isset($item) ? 'Detail Verifikasi Pembayaran' : 'Verifikasi Pembayaran')

@section('content')
    @php
        $rp = static fn(mixed $nilai): string => is_numeric($nilai)
            ? 'Rp' . number_format((float) $nilai, 0, ',', '.')
            : '-';

        $tgl = static function (mixed $nilai): string {
            if (blank($nilai)) {
                return '-';
            }

            try {
                return \Illuminate\Support\Carbon::parse($nilai)->locale('id')->translatedFormat('d M Y');
            } catch (\Throwable) {
                return (string) $nilai;
            }
        };

        $tglPeriode = static function (mixed $mulai, mixed $akhir) use ($tgl): string {
            if (blank($mulai) || blank($akhir)) {
                return $tgl($mulai) . ' – ' . $tgl($akhir);
            }

            try {
                $awal = \Illuminate\Support\Carbon::parse($mulai)->locale('id');
                $selesai = \Illuminate\Support\Carbon::parse($akhir)->locale('id');

                if ($awal->year === $selesai->year) {
                    return $awal->translatedFormat('d M') . ' – ' . $selesai->translatedFormat('d M Y');
                }

                return $awal->translatedFormat('d M Y') . ' – ' . $selesai->translatedFormat('d M Y');
            } catch (\Throwable) {
                return $tgl($mulai) . ' – ' . $tgl($akhir);
            }
        };

        $tglWaktuWib = static function (mixed $nilai): string {
            if (blank($nilai)) {
                return 'Waktu tidak tersedia';
            }

            return \Illuminate\Support\Carbon::parse($nilai, 'UTC')
                ->setTimezone('Asia/Jakarta')
                ->format('d/m/Y H:i:s') . ' WIB';
        };
    @endphp

    <div class="space-y-6">
        {{-- Flash key khusus 'sukses' dari VerifikasiPembayaranController::simpan() --}}
        @if (session('sukses'))
            <x-alert type="success">{{ session('sukses') }}</x-alert>
        @endif

        @if (isset($item))
            {{-- ========================================================= --}}
            {{-- MODE DETAIL (VerifikasiPembayaranController@detail)       --}}
            {{-- ========================================================= --}}
            @php
                $isKoreksi = $item->status !== 'menunggu';
                $nominalCocok = (string) $item->nominal === (string) $item->total
                    && preg_match('/^[1-9][0-9]*(?:\.00?)?$/D', (string) $item->total) === 1;
                $akunCocok = $item->pengirim !== null && (int) $item->pengirim === (int) $item->penghuni_id;
                $bisaSetujui = (bool) $bukti && $nominalCocok && $akunCocok;

                $opsiTolak = $item->status !== 'ditolak';
                $opsiSetujui = $item->status !== 'diterima';

                $kendalaSetujui = [];
                if (! $bukti) {
                    $kendalaSetujui[] = 'Berkas bukti transfer tidak tersedia.';
                }
                if (! $nominalCocok) {
                    $kendalaSetujui[] = 'Nominal transfer harus sama persis dengan nominal tagihan.';
                }
                if (! $akunCocok) {
                    $kendalaSetujui[] = 'Akun pengirim belum terkait atau tidak cocok dengan penghuni ini.';
                }

                $defaultKeputusan = $item->status === 'diterima'
                    ? 'ditolak'
                    : ($item->status === 'ditolak' && $bisaSetujui ? 'diterima' : '');

                $keputusanAwal = (string) old('keputusan', $defaultKeputusan);
                if ($keputusanAwal === 'diterima' && (! $opsiSetujui || ! $bisaSetujui)) {
                    $keputusanAwal = '';
                }
                if ($keputusanAwal === 'ditolak' && ! $opsiTolak) {
                    $keputusanAwal = '';
                }
            @endphp

            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <a
                        href="{{ route('verifikasi.index') }}"
                        class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-neutral-600 transition hover:text-stone-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 focus-visible:ring-offset-2 motion-reduce:transition-none sm:min-h-8"
                    >
                        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                        Kembali ke daftar verifikasi
                    </a>
                    <div class="mt-1 flex flex-wrap items-center gap-3">
                        <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">
                            Detail Verifikasi #{{ $item->id }}
                        </h1>
                        <x-status-badge :status="$item->status" />
                    </div>
                    <p class="mt-1.5 text-sm text-neutral-600">
                        {{ $item->kode }} &middot; {{ $item->nama }} &middot; Tagihan #{{ $item->tagihan_id }}
                    </p>
                </div>
            </header>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-12">
                <div class="space-y-5 lg:col-span-7">
                    <section class="rounded-2xl border border-neutral-200 bg-white p-5">
                        <h2 class="font-display text-lg font-semibold text-stone-950">Rincian Pembayaran &amp; Tagihan</h2>
                        <p class="mt-0.5 text-xs text-neutral-500">Perbandingan data transfer penghuni terhadap tagihan sewa</p>

                        <dl class="mt-4 grid grid-cols-1 gap-4 border-t border-neutral-200 pt-4 text-sm sm:grid-cols-2">
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Penghuni</dt>
                                <dd class="mt-1 font-medium text-stone-950">{{ $item->nama }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Unit Kamar</dt>
                                <dd class="mt-1 font-medium text-stone-950">{{ $item->kode }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Nominal Transfer</dt>
                                <dd class="mt-1 font-semibold tabular-nums text-stone-950">{{ $rp($item->nominal) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Nominal Tagihan</dt>
                                <dd class="mt-1 font-medium tabular-nums text-stone-950">{{ $rp($item->total) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Tanggal Transfer</dt>
                                <dd class="mt-1 font-medium text-stone-950">{{ $tgl($item->tgl_transfer) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Metode Pembayaran</dt>
                                <dd class="mt-1 font-medium text-stone-950">{{ filled($item->metode_pembayaran) ? $item->metode_pembayaran : 'Tidak tersedia' }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Periode Tagihan</dt>
                                <dd class="mt-1 font-medium text-stone-950">{{ $tglPeriode($item->periode_mulai, $item->periode_akhir) }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs font-semibold uppercase tracking-wide text-neutral-500">Jatuh Tempo</dt>
                                <dd class="mt-1 font-medium text-stone-950">{{ $tgl($item->jatuh_tempo) }}</dd>
                            </div>
                        </dl>
                    </section>

                    @php
                        $isGambarBukti = $bukti && ! str_ends_with(strtolower($bukti), '.pdf');
                    @endphp
                    <section
                        x-data="{ zoomBukti: false }"
                        @keydown.escape.window="zoomBukti = false"
                        class="rounded-2xl border border-neutral-200 bg-white p-5"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h2 class="font-display text-lg font-semibold text-stone-950">Bukti Transfer #{{ $item->id }}</h2>
                                <p class="mt-0.5 text-xs text-neutral-500">Lampiran bukti pembayaran dari penghuni</p>
                            </div>
                            @if ($bukti)
                                <div class="flex flex-wrap items-center gap-2">
                                    @if ($isGambarBukti)
                                        <button
                                            type="button"
                                            @click="zoomBukti = true"
                                            class="inline-flex h-11 cursor-pointer items-center gap-1.5 rounded-full border border-neutral-300 bg-neutral-50 px-3.5 text-xs font-semibold text-stone-950 transition hover:bg-neutral-100 active:bg-neutral-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 motion-reduce:transition-none sm:h-9"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <circle cx="8.7" cy="8.7" r="5.5" stroke="currentColor" stroke-width="1.6" />
                                                <path d="m13 13 4 4M8.7 6.5v4.4M6.5 8.7h4.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                                            </svg>
                                            <span>Perbesar</span>
                                        </button>
                                    @endif
                                    <a
                                        href="{{ route('verifikasi.bukti', $item->id) }}"
                                        target="_blank"
                                        rel="noopener"
                                        class="inline-flex h-11 cursor-pointer items-center gap-1.5 rounded-full border border-neutral-500 bg-white px-4 text-xs font-semibold text-stone-950 transition hover:bg-neutral-100 active:bg-neutral-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 motion-reduce:transition-none sm:h-9"
                                    >
                                        <span>Buka bukti</span>
                                        <span aria-hidden="true">&#8599;</span>
                                    </a>
                                </div>
                            @endif
                        </div>

                        <div class="mt-4">
                            @if ($bukti)
                                @if ($isGambarBukti)
                                    <button
                                        type="button"
                                        @click="zoomBukti = true"
                                        aria-label="Perbesar bukti transfer #{{ $item->id }}"
                                        class="group relative block w-full cursor-zoom-in overflow-hidden rounded-xl border border-neutral-200 bg-neutral-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950"
                                    >
                                        <img
                                            src="{{ route('verifikasi.bukti', $item->id) }}"
                                            alt="Bukti transfer #{{ $item->id }}"
                                            width="800"
                                            height="600"
                                            class="max-h-[480px] w-full object-contain transition duration-200 group-hover:scale-[1.01] motion-reduce:transition-none"
                                        >
                                        <span class="pointer-events-none absolute right-3 top-3 inline-flex items-center gap-1 rounded-full bg-black/75 px-2.5 py-1 text-[11px] font-medium text-white shadow-sm">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <circle cx="8.7" cy="8.7" r="5.5" stroke="currentColor" stroke-width="1.6" />
                                                <path d="m13 13 4 4M8.7 6.5v4.4M6.5 8.7h4.4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                                            </svg>
                                            <span>Klik untuk perbesar</span>
                                        </span>
                                    </button>

                                    <div
                                        x-cloak
                                        x-show="zoomBukti"
                                        x-transition.opacity
                                        @click.self="zoomBukti = false"
                                        role="dialog"
                                        aria-modal="true"
                                        aria-labelledby="zoom-bukti-title"
                                        class="fixed inset-0 z-50 flex items-center justify-center bg-black/75 p-4"
                                    >
                                        <div class="flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl">
                                            <div class="flex items-center justify-between gap-3 border-b border-neutral-200 px-4 py-3">
                                                <h3 id="zoom-bukti-title" class="font-display text-sm font-semibold text-stone-950">
                                                    Bukti Transfer #{{ $item->id }}
                                                </h3>
                                                <div class="flex items-center gap-2">
                                                    <a
                                                        href="{{ route('verifikasi.bukti', $item->id) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        class="inline-flex h-8 items-center gap-1 rounded-full border border-neutral-300 bg-white px-3 text-xs font-semibold text-stone-950 transition hover:bg-neutral-100"
                                                    >
                                                        <span>Tab baru</span>
                                                        <span aria-hidden="true">&#8599;</span>
                                                    </a>
                                                    <button
                                                        type="button"
                                                        @click="zoomBukti = false"
                                                        aria-label="Tutup pratinjau bukti"
                                                        class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full text-neutral-600 transition hover:bg-neutral-100 hover:text-stone-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                            <path d="m5 5 10 10M15 5 5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="flex min-h-0 flex-1 items-center justify-center overflow-auto bg-neutral-100 p-4">
                                                <img
                                                    src="{{ route('verifikasi.bukti', $item->id) }}"
                                                    alt="Pratinjau penuh bukti transfer #{{ $item->id }}"
                                                    class="max-h-[78vh] w-auto max-w-full rounded-lg object-contain shadow-sm"
                                                >
                                            </div>
                                        </div>
                                    </div>
                                @else
                                    <div class="rounded-xl border border-neutral-200 bg-neutral-50 px-6 py-8 text-center">
                                        <p class="text-sm font-semibold text-stone-950">Bukti transfer &middot; PDF</p>
                                        <p class="mt-1 text-xs text-neutral-600">Buka dokumen di tab baru untuk memeriksa nominal dan tanggal transfer.</p>
                                    </div>
                                @endif
                            @elseif ($item->status === 'menunggu')
                                <div class="rounded-xl border border-dashed border-amber-400 bg-amber-50 px-6 py-10 text-center text-sm font-medium text-amber-900">
                                    Bukti tidak tersedia. Pengajuan ini tidak dapat disetujui.
                                </div>
                            @else
                                <div class="rounded-xl border border-dashed border-neutral-300 bg-neutral-50 px-6 py-10 text-center text-sm text-neutral-600">
                                    Lampiran bukti transfer tidak tersedia.
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <div class="space-y-5 lg:col-span-5">
                    <section id="keputusan-verifikasi" class="rounded-2xl border border-neutral-200 bg-white p-5">
                        <h2 class="font-display text-lg font-semibold text-stone-950">{{ $isKoreksi ? 'Koreksi Keputusan' : 'Keputusan Verifikasi' }}</h2>
                        <p class="mt-0.5 text-xs text-neutral-500">Setiap keputusan atau koreksi status dicatat ke riwayat verifikasi dan tidak menimpa log lama.</p>

                        @if ($item->status === 'menunggu' || config('verifikasi.koreksi'))
                            <form
                                method="POST"
                                action="{{ route('verifikasi.simpan', $item->id) }}"
                                class="mt-4 space-y-4 border-t border-neutral-200 pt-4"
                                x-data="{ keputusan: @js($keputusanAwal), submitting: false }"
                                @submit="submitting = true"
                                :aria-busy="submitting.toString()"
                            >
                                @csrf
                                <input type="hidden" name="versi" value="{{ $versi }}">

                                <fieldset class="space-y-2.5">
                                    <legend class="text-sm font-medium text-stone-950">Pilih Keputusan</legend>

                                    @if ($opsiSetujui)
                                        <label
                                            class="flex min-h-11 items-start gap-3 rounded-xl border p-3.5 transition motion-reduce:transition-none {{ $bisaSetujui ? 'cursor-pointer' : 'cursor-not-allowed border-neutral-300 bg-neutral-50 opacity-75' }}"
                                            @if ($bisaSetujui)
                                                :class="keputusan === 'diterima' ? 'border-stone-950 bg-neutral-50' : 'border-neutral-500 hover:bg-neutral-50'"
                                            @endif
                                        >
                                            <input
                                                type="radio"
                                                name="keputusan"
                                                value="diterima"
                                                x-model="keputusan"
                                                class="mt-0.5 h-4 w-4 accent-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-950"
                                                required
                                                @disabled(! $bisaSetujui)
                                            >
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-stone-950">{{ $isKoreksi ? 'Koreksi menjadi disetujui' : 'Setujui Pembayaran' }}</span>
                                                <span class="block text-xs text-neutral-600">Menandai pengajuan sebagai diterima dan melunasi tagihan terkait.</span>
                                            </span>
                                        </label>

                                        @if (! $bisaSetujui && count($kendalaSetujui) > 0)
                                            <ul class="space-y-1 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-2.5 text-xs text-amber-900">
                                                @foreach ($kendalaSetujui as $kendala)
                                                    <li>&bull; {{ $kendala }}</li>
                                                @endforeach
                                            </ul>
                                        @endif
                                    @endif

                                    @if ($opsiTolak)
                                        <label
                                            class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border p-3.5 transition motion-reduce:transition-none"
                                            :class="keputusan === 'ditolak' ? 'border-stone-950 bg-neutral-50' : 'border-neutral-500 hover:bg-neutral-50'"
                                        >
                                            <input
                                                type="radio"
                                                name="keputusan"
                                                value="ditolak"
                                                x-model="keputusan"
                                                class="mt-0.5 h-4 w-4 accent-stone-950 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-stone-950"
                                                required
                                            >
                                            <span class="min-w-0">
                                                <span class="block text-sm font-semibold text-stone-950">{{ $isKoreksi ? 'Koreksi menjadi ditolak' : 'Tolak Pengajuan' }}</span>
                                                <span class="block text-xs text-neutral-600">Wajib menyertakan alasan penolakan agar penghuni dapat memperbaiki bukti.</span>
                                            </span>
                                        </label>
                                    @endif
                                    @error('keputusan')
                                        <p role="alert" class="text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </fieldset>

                                <div>
                                    <label for="alasan" class="block text-sm font-medium text-stone-950">
                                        {{ $isKoreksi ? 'Alasan koreksi (wajib)' : 'Alasan / Catatan' }}
                                        @if ($isKoreksi)
                                            <span class="text-red-600">*</span>
                                        @else
                                            <span x-show="keputusan === 'ditolak'" x-cloak class="text-red-600">*</span>
                                        @endif
                                    </label>
                                    <textarea
                                        id="alasan"
                                        name="alasan"
                                        rows="4"
                                        maxlength="500"
                                        @if ($isKoreksi)
                                            required
                                        @else
                                            :required="keputusan === 'ditolak'"
                                        @endif
                                        placeholder="Tuliskan catatan pemeriksaan, alasan penolakan, atau alasan koreksi status"
                                        class="mt-1.5 w-full rounded-xl border border-neutral-500 bg-white px-3.5 py-2.5 text-base text-stone-950 placeholder:text-neutral-500 focus:border-stone-950 focus:outline-none focus:ring-2 focus:ring-stone-300 sm:text-sm"
                                    >{{ old('alasan') }}</textarea>
                                    @error('alasan')
                                        <p role="alert" class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>

                                <button
                                    type="submit"
                                    :disabled="keputusan === '' || submitting"
                                    @disabled(! $opsiTolak && ! $bisaSetujui)
                                    class="btn-aisya-dark inline-flex h-11 w-full cursor-pointer items-center justify-center rounded-full border border-black/20 px-5 text-sm font-semibold text-white transition hover:opacity-90 active:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none sm:h-10"
                                >
                                    <span x-show="!submitting">Simpan Keputusan</span>
                                    <span x-cloak x-show="submitting">Menyimpan keputusan...</span>
                                </button>
                            </form>
                        @else
                            <div class="mt-4 rounded-xl border border-neutral-200 bg-neutral-50 px-4 py-3.5 text-sm text-neutral-600">
                                Koreksi belum diaktifkan.
                            </div>
                        @endif
                    </section>
                </div>
            </div>

            <section class="rounded-2xl border border-neutral-200 bg-white p-5">
                <div class="mb-4">
                    <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Riwayat Verifikasi</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">Catatan kronologis setiap perubahan status pembayaran ini</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] border-collapse text-left text-sm">
                        <thead>
                            <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                                <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">WAKTU</th>
                                <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">VERIFIKATOR</th>
                                <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PERUBAHAN STATUS</th>
                                <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">ALASAN / CATATAN</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 border-b border-neutral-200 text-stone-950">
                            @forelse ($log as $l)
                                <tr class="transition hover:bg-neutral-50 motion-reduce:transition-none">
                                    <td class="whitespace-nowrap px-2.5 py-3.5 align-middle tabular-nums text-neutral-700">{{ $tglWaktuWib($l->created_at) }}</td>
                                    <td class="whitespace-nowrap px-2.5 py-3.5 align-middle font-medium text-stone-950">{{ $l->nama }}</td>
                                    <td class="whitespace-nowrap px-2.5 py-3.5 align-middle">
                                        <div class="inline-flex flex-wrap items-center gap-2">
                                            <x-status-badge :status="$l->status_awal" />
                                            <span class="text-neutral-500" aria-hidden="true">&rarr;</span>
                                            <x-status-badge :status="$l->status_akhir" />
                                        </div>
                                    </td>
                                    <td class="px-2.5 py-3.5 align-middle text-neutral-700">{{ filled($l->alasan) ? $l->alasan : '-' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="px-4 py-12 text-center text-sm text-neutral-500">
                                        Belum ada riwayat verifikasi untuk pengajuan ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @else
            {{-- ========================================================= --}}
            {{-- MODE DAFTAR (VerifikasiPembayaranController@index)        --}}
            {{-- ========================================================= --}}
            @php
                $statusLabels = [
                    'semua' => 'Semua',
                    'menunggu' => 'Menunggu',
                    'diterima' => 'Disetujui',
                    'ditolak' => 'Ditolak',
                ];

                $jumlahMenunggu = (int) ($jumlah['menunggu'] ?? 0);

                $kartuRingkasan = [
                    [
                        'key' => 'menunggu',
                        'label' => 'MENUNGGU VERIFIKASI',
                        'nilai' => $jumlahMenunggu,
                        'deskripsi' => 'Perlu diperiksa',
                        'warna' => 'text-orange-600',
                    ],
                    [
                        'key' => 'diterima',
                        'label' => 'DISETUJUI',
                        'nilai' => (int) ($jumlah['diterima'] ?? 0),
                        'deskripsi' => 'Pembayaran disetujui',
                        'warna' => 'text-green-600',
                    ],
                    [
                        'key' => 'ditolak',
                        'label' => 'DITOLAK',
                        'nilai' => (int) ($jumlah['ditolak'] ?? 0),
                        'deskripsi' => 'Bukti tidak valid',
                        'warna' => 'text-red-600',
                    ],
                    [
                        'key' => 'semua',
                        'label' => 'PEMBAYARAN MASUK',
                        'nilai' => (int) $jumlah->sum(),
                        'deskripsi' => 'Seluruh pengajuan',
                        'warna' => 'text-stone-950',
                    ],
                ];
            @endphp

            <div
                x-data="{
                    selectedPembayaran: null,
                    triggerEl: null,
                    openDetail(data, trigger) {
                        this.triggerEl = trigger;
                        this.selectedPembayaran = data;
                        this.$nextTick(() => this.$refs.closeDetailModal?.focus());
                    },
                    closeDetail() {
                        if (!this.selectedPembayaran) {
                            return;
                        }
                        this.selectedPembayaran = null;
                        this.$nextTick(() => this.triggerEl?.focus());
                    },
                    trapFocus(event) {
                        const dialog = this.$refs.detailDialog;
                        if (!dialog) {
                            return;
                        }
                        const focusable = Array.from(
                            dialog.querySelectorAll('a[href], button:not([disabled]), [tabindex]:not([tabindex=\'-1\'])')
                        ).filter(el => el.offsetParent !== null);
                        if (focusable.length === 0) {
                            return;
                        }
                        const first = focusable[0];
                        const last = focusable[focusable.length - 1];
                        if (event.shiftKey && document.activeElement === first) {
                            event.preventDefault();
                            last.focus();
                        } else if (!event.shiftKey && document.activeElement === last) {
                            event.preventDefault();
                            first.focus();
                        }
                    }
                }"
                @keydown.escape.window="closeDetail()"
                class="space-y-6"
            >
                <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                    <div>
                        <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">
                            Verifikasi Pembayaran
                        </h1>
                        <p class="mt-1.5 text-sm text-neutral-600">
                            Periksa bukti pembayaran penyewa
                            @if ($jumlahMenunggu > 0)
                                <span class="font-medium text-orange-700">&middot; {{ $jumlahMenunggu }} menunggu</span>
                            @endif
                        </p>
                    </div>
                </header>

                <section aria-label="Ringkasan verifikasi pembayaran" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
                    @foreach ($kartuRingkasan as $kartu)
                        @php
                            $aktif = $status === $kartu['key'];
                            $cardUrl = route('verifikasi.index', array_filter(
                                ['status' => $kartu['key'], 'q' => $q],
                                static fn(string $v): bool => $v !== ''
                            ));
                        @endphp
                        <a
                            href="{{ $cardUrl }}"
                            @if ($aktif) aria-current="true" @endif
                            class="flex min-h-[128px] cursor-pointer flex-col justify-between rounded-2xl border p-4 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 motion-reduce:transition-none sm:p-5 {{ $aktif ? 'border-stone-950 bg-neutral-50 ring-1 ring-stone-950 shadow-sm' : 'border-neutral-200 bg-white hover:border-neutral-300 active:bg-neutral-50' }}"
                        >
                            <div>
                                <div class="flex items-center justify-between gap-2">
                                    <h2 class="text-xs font-semibold tracking-wide {{ $aktif ? 'text-stone-950' : 'text-neutral-500' }}">{{ $kartu['label'] }}</h2>
                                    @if ($aktif)
                                        <span aria-hidden="true" class="h-2.5 w-2.5 shrink-0 rounded-full bg-stone-950"></span>
                                    @endif
                                </div>
                                <p class="mt-2.5 font-display text-2xl font-semibold tabular-nums {{ $kartu['warna'] }}">{{ $kartu['nilai'] }}</p>
                            </div>
                            <p class="mt-3 text-xs {{ $aktif ? 'text-stone-700' : 'text-neutral-500' }}">{{ $kartu['deskripsi'] }}</p>
                        </a>
                    @endforeach
                </section>

                <section
                    x-data="{ loadingList: false }"
                    :aria-busy="loadingList.toString()"
                    class="rounded-2xl border border-neutral-200 bg-white p-5"
                >
                    <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0">
                            <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Daftar Bukti Pembayaran</h2>
                            <p class="mt-0.5 text-xs text-neutral-500">
                                <span x-show="!loadingList">Periksa konfirmasi bukti transfer</span>
                                <span x-cloak x-show="loadingList" role="status">Memuat daftar pengajuan pembayaran...</span>
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <form
                                method="GET"
                                action="{{ route('verifikasi.index') }}"
                                @submit="loadingList = true"
                                class="flex w-full flex-wrap items-center gap-2 sm:w-auto"
                            >
                                <label for="q" class="sr-only">Cari nama penghuni</label>
                                <div class="relative w-full sm:w-auto">
                                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-500" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                        <circle cx="8.7" cy="8.7" r="5.7" stroke="currentColor" stroke-width="1.5" />
                                        <path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                                    </svg>
                                    <input
                                        id="q"
                                        name="q"
                                        type="search"
                                        value="{{ $q }}"
                                        maxlength="100"
                                        placeholder="Cari nama penghuni"
                                        class="h-11 w-full rounded-full border border-neutral-500 bg-white pl-9 pr-3.5 text-base text-stone-950 outline-none transition placeholder:text-neutral-500 focus:border-stone-950 focus:ring-2 focus:ring-stone-300 motion-reduce:transition-none sm:h-9 sm:w-56 sm:text-sm"
                                    >
                                </div>

                                <label id="status-verifikasi-label" class="sr-only">Filter status verifikasi</label>
                                <div
                                    x-data="{
                                        open: false,
                                        value: @js($status),
                                        labels: @js($statusLabels),
                                        keys: ['semua', 'menunggu', 'diterima', 'ditolak'],
                                        focusOption(idx) {
                                            const items = this.$refs.listbox?.querySelectorAll('button[role=\'option\']') ?? [];
                                            if (items.length === 0) {
                                                return;
                                            }
                                            const next = ((idx % items.length) + items.length) % items.length;
                                            items[next]?.focus();
                                        }
                                    }"
                                    @click.outside="open = false"
                                    @keydown.escape.window="if (open) { open = false; $refs.statusTrigger.focus() }"
                                    class="relative w-full shrink-0 sm:w-[164px]"
                                >
                                    <input type="hidden" name="status" :value="value">
                                    <button
                                        x-ref="statusTrigger"
                                        type="button"
                                        aria-haspopup="listbox"
                                        aria-labelledby="status-verifikasi-label"
                                        aria-controls="status-verifikasi-options"
                                        :aria-expanded="open.toString()"
                                        @click="open = !open"
                                        @keydown.arrow-down.prevent="open = true; $nextTick(() => focusOption(Math.max(0, keys.indexOf(value))))"
                                        @keydown.arrow-up.prevent="open = true; $nextTick(() => focusOption(Math.max(0, keys.indexOf(value))))"
                                        class="box-border flex h-11 w-full cursor-pointer items-center justify-between gap-2 whitespace-nowrap rounded-full border border-neutral-500 bg-white py-1.5 pl-3.5 pr-3 text-left text-base font-normal text-stone-800 outline-none transition hover:border-stone-800 focus-visible:ring-2 focus-visible:ring-stone-950 motion-reduce:transition-none sm:h-9 sm:text-sm"
                                    >
                                        <span class="min-w-0 flex-1 truncate" x-text="labels[value] ?? 'Menunggu'"></span>
                                        <svg class="h-4 w-4 shrink-0 text-neutral-600 transition-transform motion-reduce:transition-none" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                            <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    </button>

                                    <ul
                                        id="status-verifikasi-options"
                                        x-ref="listbox"
                                        x-cloak
                                        x-show="open"
                                        x-transition
                                        role="listbox"
                                        aria-labelledby="status-verifikasi-label"
                                        @keydown.escape.stop.prevent="open = false; $refs.statusTrigger.focus()"
                                        class="absolute left-0 top-full z-50 mt-2 w-full overflow-hidden rounded-xl border border-neutral-300 bg-white p-1 shadow-md"
                                    >
                                        @foreach ($statusLabels as $key => $labelStatus)
                                            <li role="presentation">
                                                <button
                                                    type="button"
                                                    role="option"
                                                    :aria-selected="value === @js($key)"
                                                    @keydown.arrow-down.prevent="focusOption({{ $loop->index + 1 }})"
                                                    @keydown.arrow-up.prevent="focusOption({{ $loop->index - 1 }})"
                                                    @click="value = @js($key); open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                                    :class="value === @js($key) ? 'bg-neutral-200 font-medium' : ''"
                                                    class="flex min-h-11 w-full cursor-pointer items-center rounded-lg px-3 py-2 text-left text-sm font-normal text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white motion-reduce:transition-none sm:min-h-9"
                                                >
                                                    {{ $labelStatus }}
                                                </button>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>

                                <button type="submit" class="sr-only">Cari bukti pembayaran</button>
                            </form>
                        </div>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="mb-4 rounded-xl border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800">
                            <ul class="list-inside list-disc space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="overflow-x-auto" :class="loadingList ? 'opacity-60 transition-opacity motion-reduce:transition-none' : ''">
                        <table class="w-full min-w-[740px] border-collapse text-left text-sm">
                            <thead>
                                <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                                    <th scope="col" class="w-10 px-2 py-3.5 text-center align-middle leading-none">NO</th>
                                    <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PENYEWA</th>
                                    <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">UNIT</th>
                                    <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PERIODE SEWA</th>
                                    <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">TANGGAL TRANSFER</th>
                                    <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">NOMINAL</th>
                                    <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">STATUS</th>
                                    <th scope="col" class="px-2.5 py-3.5 text-right align-middle leading-none">TINDAKAN</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 border-b border-neutral-200 text-stone-950">
                                @forelse ($rows as $index => $r)
                                    @php
                                        $formatBuktiValid = preg_match(
                                            '~\Abukti-transfer/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp|pdf)\z~i',
                                            (string) ($r->bukti_tf ?? '')
                                        ) === 1;
                                        $menungguVerif = $r->status === 'menunggu';
                                        $pillStatusLabel = match ($r->status) {
                                            'diterima' => 'DISETUJUI',
                                            'ditolak' => 'DITOLAK',
                                            default => 'MENUNGGU',
                                        };
                                    @endphp
                                    <tr class="transition hover:bg-neutral-50 motion-reduce:transition-none">
                                        <td class="px-2 py-3.5 text-center align-middle font-semibold tabular-nums text-neutral-500">
                                            {{ ($rows->firstItem() ?? 1) + $index }}
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3.5 align-middle">
                                            <p class="font-medium">{{ $r->nama }}</p>
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3.5 align-middle font-medium">
                                            {{ $r->kode }}
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3.5 align-middle text-neutral-700">
                                            {{ $tglPeriode($r->periode_mulai, $r->periode_akhir) }}
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3.5 align-middle text-neutral-700">
                                            {{ $tgl($r->tgl_transfer) }}
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3.5 align-middle font-medium tabular-nums">
                                            {{ $rp($r->nominal) }}
                                        </td>
                                        <td class="whitespace-nowrap px-2.5 py-3.5 align-middle">
                                            <x-status-badge :status="$r->status" />
                                        </td>
                                        <td class="px-2.5 py-3.5 text-right align-middle">
                                            <div class="flex items-center justify-end gap-2 sm:gap-1.5">
                                                <button
                                                    type="button"
                                                    aria-label="Lihat ringkasan pembayaran {{ $r->nama }}"
                                                    title="Lihat detail"
                                                    data-id="{{ $r->id }}"
                                                    data-tagihan-id="{{ $r->tagihan_id }}"
                                                    data-penghuni="{{ $r->nama }}"
                                                    data-unit="{{ $r->kode }}"
                                                    data-periode="{{ $tgl($r->periode_mulai) . ' – ' . $tgl($r->periode_akhir) }}"
                                                    data-jatuh-tempo="{{ $tgl($r->jatuh_tempo) }}"
                                                    data-tgl-transfer="{{ $tgl($r->tgl_transfer) }}"
                                                    data-metode="{{ filled($r->metode_pembayaran) ? $r->metode_pembayaran : 'Tidak tersedia' }}"
                                                    data-nominal="{{ $rp($r->nominal) }}"
                                                    data-total="{{ $rp($r->total) }}"
                                                    data-status="{{ $r->status }}"
                                                    data-status-label="{{ $pillStatusLabel }}"
                                                    data-has-bukti="{{ $formatBuktiValid ? '1' : '0' }}"
                                                    data-bukti-url="{{ $formatBuktiValid ? route('verifikasi.bukti', $r->id) : '' }}"
                                                    data-detail-url="{{ route('verifikasi.detail', $r->id) }}"
                                                    @click="openDetail({
                                                        id: $el.dataset.id,
                                                        tagihanId: $el.dataset.tagihanId,
                                                        penghuni: $el.dataset.penghuni,
                                                        unit: $el.dataset.unit,
                                                        periode: $el.dataset.periode,
                                                        jatuhTempo: $el.dataset.jatuhTempo,
                                                        tglTransfer: $el.dataset.tglTransfer,
                                                        metode: $el.dataset.metode,
                                                        nominal: $el.dataset.nominal,
                                                        total: $el.dataset.total,
                                                        status: $el.dataset.status,
                                                        statusLabel: $el.dataset.statusLabel,
                                                        hasBukti: $el.dataset.hasBukti === '1',
                                                        buktiUrl: $el.dataset.buktiUrl,
                                                        detailUrl: $el.dataset.detailUrl,
                                                    }, $el)"
                                                    class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg bg-neutral-500 text-white shadow-sm transition hover:bg-neutral-600 active:bg-neutral-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 focus-visible:ring-offset-1 motion-reduce:transition-none sm:h-8 sm:w-8"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                        <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                        <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                                    </svg>
                                                </button>

                                                @if ($formatBuktiValid)
                                                    <a
                                                        href="{{ route('verifikasi.bukti', $r->id) }}"
                                                        target="_blank"
                                                        rel="noopener"
                                                        aria-label="Buka bukti transfer {{ $r->nama }}"
                                                        title="Buka bukti transfer"
                                                        class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg bg-black text-white shadow-sm transition hover:bg-neutral-800 active:bg-neutral-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 focus-visible:ring-offset-1 motion-reduce:transition-none sm:h-8 sm:w-8"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                            <path d="M5 2.8h6l4 4v10.4H5V2.8Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                                                            <path d="M11 2.8v4h4M7.5 11h5M7.5 13.5h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                                                        </svg>
                                                    </a>
                                                @else
                                                    <button
                                                        type="button"
                                                        disabled
                                                        aria-label="Bukti transfer {{ $r->nama }} tidak tersedia"
                                                        title="Bukti transfer tidak tersedia"
                                                        class="flex h-11 w-11 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-200 text-neutral-400 shadow-sm sm:h-8 sm:w-8"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                            <path d="M5 2.8h6l4 4v10.4H5V2.8Z" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" />
                                                            <path d="M11 2.8v4h4M7.5 11h5M7.5 13.5h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" />
                                                        </svg>
                                                    </button>
                                                @endif

                                                @if ($menungguVerif)
                                                    <a
                                                        href="{{ route('verifikasi.detail', $r->id) }}"
                                                        aria-label="Periksa pembayaran {{ $r->nama }}"
                                                        title="Periksa pembayaran"
                                                        class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg bg-green-700 text-white shadow-sm transition hover:bg-green-800 active:bg-green-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 focus-visible:ring-offset-1 motion-reduce:transition-none sm:h-8 sm:w-8"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                            <path d="m4.5 10 3.5 3.5 7.5-7.5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                        </svg>
                                                    </a>
                                                @else
                                                    <a
                                                        href="{{ route('verifikasi.detail', $r->id) }}"
                                                        aria-label="Halaman detail dan riwayat verifikasi {{ $r->nama }}"
                                                        title="Lihat halaman verifikasi & riwayat"
                                                        class="flex h-11 w-11 cursor-pointer items-center justify-center rounded-lg bg-amber-500 text-white shadow-sm transition hover:bg-amber-600 active:bg-amber-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 focus-visible:ring-offset-1 motion-reduce:transition-none sm:h-8 sm:w-8"
                                                    >
                                                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                            <circle cx="10" cy="10" r="6.5" stroke="currentColor" stroke-width="1.5" />
                                                            <path d="M10 6.5V10l2.5 1.5" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                        </svg>
                                                    </a>
                                                @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="px-4 py-14 text-center">
                                            <p class="font-medium text-stone-800">Belum ada pengajuan bukti pembayaran</p>
                                            <p class="mt-1 text-sm text-neutral-500">
                                                {{ $q !== '' || $status !== 'semua' ? 'Coba ubah kata kunci pencarian atau pilih filter status Semua.' : 'Pengajuan bukti transfer dari penghuni akan tampil di sini.' }}
                                            </p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="flex flex-col gap-3 pt-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-neutral-500">Menampilkan {{ $rows->count() }} dari {{ $rows->total() }} pengajuan</p>

                        @if ($rows->hasPages())
                            <nav aria-label="Pagination" class="flex flex-wrap items-center justify-end gap-1.5 sm:gap-1">
                                @foreach ($rows->onEachSide(1)->linkCollection() as $tautan)
                                    @if ($tautan['label'] === '...')
                                        <span aria-hidden="true" class="px-1 text-sm text-neutral-500">...</span>
                                    @elseif (isset($tautan['page']))
                                        @if ($tautan['active'])
                                            <span
                                                aria-current="page"
                                                class="inline-flex h-11 min-w-11 items-center justify-center rounded-md bg-black px-2 text-sm font-medium text-white shadow-sm sm:h-8 sm:min-w-8"
                                            >{{ $tautan['label'] }}</span>
                                        @else
                                            <a
                                                href="{{ $tautan['url'] }}"
                                                class="inline-flex h-11 min-w-11 cursor-pointer items-center justify-center rounded-md border border-neutral-500 bg-white px-2 text-sm text-neutral-700 transition hover:bg-neutral-50 active:bg-neutral-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 motion-reduce:transition-none sm:h-8 sm:min-w-8"
                                            >{{ $tautan['label'] }}</a>
                                        @endif
                                    @endif
                                @endforeach
                            </nav>
                        @endif
                    </div>
                </section>

                {{-- Modal Detail Pembayaran (selaras dengan Modal Detail Tagihan) --}}
                <div
                    x-cloak
                    x-show="selectedPembayaran"
                    x-transition.opacity
                    @click.self="closeDetail()"
                    class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
                >
                    <section
                        x-ref="detailDialog"
                        @keydown.tab="trapFocus($event)"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="detail-pembayaran-title"
                        class="flex max-h-[90vh] w-full max-w-[520px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xl"
                    >
                        <div class="flex shrink-0 items-start justify-between gap-3 border-b border-neutral-200 px-2 pb-3 pt-1">
                            <div>
                                <h2 id="detail-pembayaran-title" class="font-display text-lg font-semibold leading-tight text-stone-950">
                                    Detail Pembayaran
                                </h2>
                                <p class="mt-0.5 font-sans text-xs font-normal text-neutral-500">
                                    Ringkasan pengajuan bukti pembayaran penyewa
                                </p>
                            </div>
                            <button
                                x-ref="closeDetailModal"
                                type="button"
                                @click="closeDetail()"
                                aria-label="Tutup detail pembayaran"
                                class="flex h-11 w-11 shrink-0 cursor-pointer items-center justify-center rounded-lg text-neutral-700 transition hover:bg-neutral-100 active:bg-neutral-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 motion-reduce:transition-none sm:h-8 sm:w-8"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                                </svg>
                            </button>
                        </div>

                        <div class="min-h-0 flex-1 divide-y divide-neutral-200 overflow-y-auto">
                            <div class="px-2 py-3">
                                <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">STATUS</p>
                                <div
                                    class="mt-2 flex h-7 w-full items-center justify-center rounded-full px-3 font-sans text-[11px] font-bold tracking-wide"
                                    :class="{
                                        'bg-emerald-300 text-emerald-800': selectedPembayaran?.status === 'diterima',
                                        'bg-rose-100 text-rose-700': selectedPembayaran?.status === 'ditolak',
                                        'bg-amber-100 text-yellow-800': !['diterima', 'ditolak'].includes(selectedPembayaran?.status),
                                    }"
                                    x-text="selectedPembayaran?.statusLabel || '-'"
                                ></div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">PENGAJUAN</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedPembayaran?.id ? '#' + selectedPembayaran.id : '-'"></p>
                                </div>
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">TAGIHAN TERKAIT</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedPembayaran?.tagihanId ? '#' + selectedPembayaran.tagihanId : '-'"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NAMA</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPembayaran?.penghuni || '-'"></p>
                                </div>
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">UNIT</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPembayaran?.unit || '-'"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NOMINAL TRANSFER</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedPembayaran?.nominal || '-'"></p>
                                </div>
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NOMINAL TAGIHAN</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedPembayaran?.total || '-'"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 px-2 py-2.5 sm:grid-cols-2 sm:gap-6">
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">PERIODE SEWA</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPembayaran?.periode || '-'"></p>
                                </div>
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">TANGGAL TRANSFER</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPembayaran?.tglTransfer || '-'"></p>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 gap-3 px-2 pb-2 pt-2.5 sm:grid-cols-2 sm:gap-6">
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">METODE PEMBAYARAN</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPembayaran?.metode || '-'"></p>
                                </div>
                                <div>
                                    <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">JATUH TEMPO</p>
                                    <p class="mt-1.5 font-sans text-sm font-semibold text-black" x-text="selectedPembayaran?.jatuhTempo || '-'"></p>
                                </div>
                            </div>
                        </div>

                        <div class="mt-2 flex shrink-0 flex-wrap items-center justify-end gap-2.5 border-t border-neutral-200 px-2 pt-3">
                            <a
                                x-show="Boolean(selectedPembayaran?.hasBukti)"
                                :href="selectedPembayaran?.buktiUrl || '#'"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex h-11 cursor-pointer items-center justify-center rounded-full border border-neutral-500 bg-white px-4 font-sans text-xs font-semibold text-stone-950 transition hover:bg-neutral-100 active:bg-neutral-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 motion-reduce:transition-none sm:h-9"
                            >
                                Lihat Bukti
                            </a>

                            <a
                                :href="selectedPembayaran?.detailUrl || '#'"
                                class="btn-aisya-dark inline-flex h-11 cursor-pointer items-center justify-center gap-1.5 rounded-full border border-black/20 px-4 font-sans text-xs font-semibold text-white transition hover:opacity-90 active:opacity-80 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-stone-950 focus-visible:ring-offset-2 motion-reduce:transition-none sm:h-9"
                                x-text="selectedPembayaran?.status === 'menunggu' ? 'Periksa Pembayaran' : 'Detail & Riwayat'"
                            ></a>
                        </div>
                    </section>
                </div>
            </div>
        @endif
    </div>
@endsection
