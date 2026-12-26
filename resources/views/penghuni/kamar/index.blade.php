@extends('layouts.penyewa')

@section('title', 'Kamar Saya & Tata Tertib')

@php
    $tagihanRouteExists = \Illuminate\Support\Facades\Route::has('penyewa.tagihan.index');
    $tagihanUrl = $tagihanRouteExists ? route('penyewa.tagihan.index') : '#';

    $keteranganTagihan = match ($statusTagihanKey) {
        'terlambat' => 'Ada tagihan yang melewati jatuh tempo. Segera periksa rincian dan lakukan pembayaran.',
        'belum_bayar' => 'Tagihan periode berjalan sudah terbit. Silakan lihat rincian dan lakukan pembayaran.',
        'menunggu_verifikasi' => 'Bukti pembayaran sedang menunggu verifikasi pengelola.',
        'lunas' => 'Pembayaran tagihan terakhir sudah lunas. Masa sewa bulanan tetap berjalan selama kontrak aktif.',
        default => 'Belum ada tagihan terbit untuk kontrak ini. Sewa berjalan otomatis per bulan selama status aktif.',
    };

    $aturan = [
        [
            'nomor' => 1,
            'judul' => 'Kebersihan',
            'poin' => [
                'Jaga kebersihan kamar dan area bersama',
                'Buang sampah pada tempatnya',
                'Bersihkan peralatan setelah digunakan',
                'Jaga kamar mandi tetap bersih',
                'Hindari menumpuk barang di area bersama',
            ],
        ],
        [
            'nomor' => 2,
            'judul' => 'Ketenangan',
            'poin' => [
                'Jaga ketenangan di lingkungan kos',
                'Hormati waktu istirahat penghuni lain',
                'Atur volume musik dan suara secukupnya',
                'Hindari berbicara terlalu keras',
                'Selesaikan perselisihan dengan baik',
            ],
        ],
        [
            'nomor' => 3,
            'judul' => 'Keamanan',
            'poin' => [
                'Kunci kamar saat ditinggalkan',
                'Jaga barang pribadi masing-masing',
                'Pastikan pintu masuk tertutup kembali',
                'Laporkan hal mencurigakan ke pengelola',
                'Jangan meminjamkan kunci sembarangan',
            ],
        ],
        [
            'nomor' => 4,
            'judul' => 'Fasilitas bersama',
            'poin' => [
                'Gunakan fasilitas bersama dengan baik',
                'Rapikan kembali setelah digunakan',
                'Bergantian saat menggunakan fasilitas',
                'Hemat penggunaan air dan listrik',
                'Laporkan kerusakan kepada pengelola',
            ],
        ],
    ];
@endphp

@section('content')
    <div id="atas-kamar" class="space-y-8 pb-10">
        {{-- Header Halaman + Tombol Loncat --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-2xl font-semibold tracking-tight text-stone-950 sm:text-3xl lg:text-4xl">
                    Kamar Saya & Tata Tertib
                </h1>
                <p class="mt-2 font-sans text-sm text-neutral-500">
                    Informasi masa sewa berjalan dan panduan tinggal di Kos Putri Aisya.
                </p>
            </div>

            <a
                href="#tata-tertib"
                class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-full border border-black/15 bg-white px-5 py-2.5 font-display text-sm font-semibold text-stone-950 transition hover:bg-neutral-100 sm:self-auto"
            >
                <span>Lihat Tata Tertib</span>
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3" />
                </svg>
            </a>
        </header>

        @if($adaSewaAktif && $sewaAktif)
            @php
                $kamar = $sewaAktif->kamar;
                $kelas = $kamar?->kelasKamar;
                $tglMulai = $sewaAktif->mulai->locale('id')->translatedFormat('d M Y');
                $tglSiklus = $siklusBerikutnya?->locale('id')->translatedFormat('d M Y');
            @endphp

            @if($peringatanJatuhTempo)
                <div class="rounded-2xl border {{ $statusTagihanKey === 'terlambat' ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-amber-200 bg-amber-50 text-amber-800' }} px-4 py-3.5 text-sm font-medium">
                    {{ $peringatanJatuhTempo }}
                </div>
            @endif

            {{-- Bagian 1: Informasi Kamar & Status Masa Sewa --}}
            <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
                <article class="flex flex-col justify-between gap-6 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6 xl:col-span-8">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <span class="inline-flex items-center rounded-full bg-neutral-100 px-3 py-1 font-display text-xs font-semibold text-stone-950">
                                    Kamar {{ $kamar->kode ?? '-' }}
                                </span>
                                <h2 class="mt-2 font-display text-xl font-semibold text-stone-950 sm:text-2xl">
                                    {{ $kelas->nama ?? 'Kelas Kamar' }}
                                </h2>
                            </div>

                            <div class="shrink-0 sm:text-right">
                                <p class="font-display text-xl font-semibold text-stone-950">
                                    Rp{{ number_format((float) $sewaAktif->tarif, 0, ',', '.') }}
                                </p>
                                <p class="font-sans text-xs text-neutral-500">per bulan</p>
                            </div>
                        </div>

                        <dl class="divide-y divide-black/10 border-t border-black/10 font-sans text-sm">
                            <div class="flex flex-col gap-0.5 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                <dt class="text-neutral-500">Mulai Sewa</dt>
                                <dd class="font-medium text-stone-950 sm:text-right">{{ $tglMulai }}</dd>
                            </div>
                            <div class="flex flex-col gap-0.5 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                <dt class="text-neutral-500">Model Sewa</dt>
                                <dd class="font-medium text-stone-950 sm:text-right">Bulanan berjalan (aktif hingga diselesaikan)</dd>
                            </div>
                            @if($tglSiklus)
                                <div class="flex flex-col gap-0.5 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                    <dt class="text-neutral-500">Siklus Berikutnya</dt>
                                    <dd class="font-medium text-stone-950 sm:text-right">{{ $tglSiklus }}</dd>
                                </div>
                            @endif
                            <div class="flex flex-col gap-0.5 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                <dt class="text-neutral-500">Skema Listrik</dt>
                                <dd class="font-medium text-stone-950 sm:text-right">{{ $kamar->skema_listrik ?: '-' }}</dd>
                            </div>
                            @if((float) ($sewaAktif->biaya_tambahan ?? 0) > 0)
                                <div class="flex flex-col gap-0.5 py-3 sm:flex-row sm:justify-between sm:gap-4">
                                    <dt class="text-neutral-500">Biaya Tambahan</dt>
                                    <dd class="font-medium text-stone-950 sm:text-right">Rp{{ number_format((float) $sewaAktif->biaya_tambahan, 0, ',', '.') }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>
                </article>

                <article class="flex flex-col justify-between gap-6 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6 xl:col-span-4">
                    <div class="space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-display text-lg font-semibold text-stone-950">Status Sewa</h2>
                            <x-status-badge :status="$sewaAktif->status" />
                        </div>

                        <p class="font-sans text-sm leading-6 text-black/60">
                            {{ $keteranganTagihan }}
                        </p>

                        @if($statusTagihanBadge)
                            <div class="flex items-center justify-between border-t border-black/10 pt-3 font-sans text-sm">
                                <span class="text-neutral-500">Tagihan Terkait</span>
                                <x-status-badge :status="$statusTagihanBadge" />
                            </div>
                        @endif

                        @if($tagihanMendesak)
                            <div class="flex items-center justify-between font-sans text-sm">
                                <span class="text-neutral-500">Jatuh Tempo</span>
                                <span class="font-medium text-stone-950">{{ $tagihanMendesak->jatuh_tempo->locale('id')->translatedFormat('d M Y') }}</span>
                            </div>
                        @endif
                    </div>

                    <a
                        href="{{ $tagihanUrl }}"
                        @if(!$tagihanRouteExists) title="Route penyewa.tagihan.index belum dibuat" @endif
                        class="btn-aisya-dark inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 font-display text-sm font-medium text-white transition hover:opacity-90"
                    >
                        Lihat Tagihan & Pembayaran
                    </a>
                </article>
            </section>

            {{-- Fasilitas Kamar (dari kolom kamar.fasilitas) --}}
            <section class="space-y-4">
                <h2 class="font-display text-xl font-semibold text-stone-950 sm:text-2xl">
                    Fasilitas Kamar
                </h2>

                @if(count($fasilitasItems) > 0)
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach($fasilitasItems as $fasilitas)
                            <div class="rounded-2xl border border-neutral-200 bg-white px-5 py-4">
                                <p class="font-sans text-sm font-medium text-stone-950">{{ $fasilitas }}</p>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="rounded-2xl border border-neutral-200 bg-white p-5 text-sm text-neutral-500">
                        Rincian fasilitas belum dicatat oleh pengelola.
                    </div>
                @endif
            </section>
        @else
            {{-- Keadaan Kosong: Belum Ada Sewa Aktif --}}
            <section class="rounded-2xl border border-neutral-200 bg-white p-6 sm:p-8">
                <h2 class="font-display text-xl font-semibold text-stone-950">
                    Belum Ada Kamar Aktif
                </h2>
                <p class="mt-2 max-w-2xl font-sans text-sm leading-6 text-neutral-600">
                    Akunmu sudah terhubung ke data penghuni, tetapi saat ini belum memiliki transaksi penyewaan yang aktif.
                    Hubungi pengelola apabila data kamar belum dicatat.
                </p>

                @if($sewaTerakhir)
                    <div class="mt-5 rounded-xl border border-neutral-200 bg-neutral-50 p-4 text-sm text-neutral-700">
                        <p class="font-semibold text-stone-950">Riwayat Sewa Terakhir</p>
                        <p class="mt-1">
                            Kamar {{ $sewaTerakhir->kamar->kode ?? '-' }} ({{ $sewaTerakhir->kamar->kelasKamar->nama ?? '-' }})
                            · {{ $sewaTerakhir->mulai->locale('id')->translatedFormat('d M Y') }}
                            – {{ $sewaTerakhir->selesai?->locale('id')->translatedFormat('d M Y') ?? '-' }}
                            · <x-status-badge status="selesai" class="ml-1" />
                        </p>
                    </div>
                @endif
            </section>
        @endif

        {{-- Bagian 2: Tata Tertib (Statis) --}}
        <section id="tata-tertib" class="scroll-mt-24 space-y-6 border-t border-black/10 pt-8">
            <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 class="font-display text-2xl font-semibold tracking-tight text-stone-950 sm:text-3xl">
                        Tata Tertib
                    </h2>
                    <p class="mt-1.5 font-sans text-sm text-neutral-500">
                        Panduan bersama agar lingkungan kos tetap nyaman dan tertib.
                    </p>
                </div>

                <a
                    href="#atas-kamar"
                    class="inline-flex items-center gap-1.5 self-start font-sans text-sm font-medium text-neutral-600 underline underline-offset-4 transition hover:text-stone-950 sm:self-auto"
                >
                    <span>Kembali ke atas</span>
                    <span aria-hidden="true">↑</span>
                </a>
            </header>

            <article class="rounded-2xl border border-neutral-200 bg-white p-6">
                <h3 class="font-display text-lg font-semibold text-neutral-900 sm:text-xl">
                    Kenyamanan dimulai dari kita bersama
                </h3>
                <p class="mt-2 font-sans text-sm leading-6 text-black/60 sm:text-base">
                    Baca dan pahami aturan kos selama kamu tinggal di sini.
                    Hubungi pengelola jika ada aturan yang perlu ditanyakan.
                </p>
            </article>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach($aturan as $item)
                    <article class="flex items-start gap-4 rounded-2xl border border-neutral-200 bg-white p-5 sm:gap-5 sm:p-6">
                        <div class="btn-aisya-dark flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-black/10 font-display text-lg font-semibold text-white sm:h-12 sm:w-12 sm:text-xl">
                            {{ $item['nomor'] }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <h3 class="font-display text-lg font-semibold leading-7 text-stone-950 sm:text-xl">
                                {{ $item['judul'] }}
                            </h3>
                            <ul class="mt-2.5 list-disc space-y-1.5 pl-5 font-sans text-sm leading-6 text-black/70">
                                @foreach($item['poin'] as $poin)
                                    <li>{{ $poin }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </article>
                @endforeach
            </div>

            <article class="rounded-2xl border border-neutral-200 bg-white p-6">
                <h3 class="font-display text-lg font-semibold text-neutral-900 sm:text-xl">
                    Ada pertanyaan?
                </h3>
                <p class="mt-2 font-sans text-sm leading-6 text-black/60">
                    Hubungi pengelola untuk informasi lebih lanjut.
                </p>
            </article>
        </section>
    </div>
@endsection