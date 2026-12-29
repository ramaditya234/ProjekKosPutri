@extends('layouts.penyewa')

@section('title', 'Kamar Saya & Tata Tertib')

@php
    // Placeholder sementara sampai dikirim dari controller Portal Penyewa.
    // Kolom yang sudah ada di database:
    // - kamar: kode, skema_listrik, fasilitas, aktif
    // - kelas_kamar: nama, harga_kamar
    // - penyewaan: mulai, selesai, masa_sewa, tarif, status
    $kamar = $kamar ?? [
        'kode' => 'K-02',
        'kelas' => 'Non-AC',
        'luas' => '14 m²',               // Belum ada kolom di tabel kamar
        'lantai' => 'Lantai 1',          // Belum ada kolom di tabel kamar
        'tarif' => 800000,
        'skema_listrik' => 'Token pribadi (ditanggung penyewa)',
        'catatan_biaya' => 'Bebas biaya air & sampah lingkungan',
        'foto_url' => null,              // Belum ada kolom foto di tabel kamar
    ];

    $sewa = $sewa ?? [
        'status' => 'aktif',             // Kunci status-badge: aktif | selesai
        'status_tagihan' => 'menunggak', // Kunci status-badge: lunas | belum bayar | menunggu | menunggak
        'mulai' => '12 Nov 2026',
        'selesai' => '12 Des 2026',
        'masa_sewa' => 1,
    ];

    // Placeholder 8 kartu sesuai desain Figma (ikon dipetakan lewat @switch di bawah).
    // Saat dihubungkan ke DB: Tipe Kamar bisa diambil dari kelas_kamar.nama,
    // Listrik dari kamar.skema_listrik, sedangkan sisanya belum punya kolom terpisah.
    $fasilitas = $fasilitas ?? [
        ['ikon' => 'ukuran', 'label' => 'Ukuran Ruangan', 'nilai' => '3,5 × 4 m'],
        ['ikon' => 'kelengkapan', 'label' => 'Kelengkapan', 'nilai' => 'Isian'],
        ['ikon' => 'periode', 'label' => 'Periode Sewa', 'nilai' => 'Bulanan'],
        ['ikon' => 'listrik', 'label' => 'Listrik', 'nilai' => 'Token Listrik'],
        ['ikon' => 'internet', 'label' => 'Internet', 'nilai' => '400 Mbps'],
        ['ikon' => 'kamar_mandi', 'label' => 'Kamar Mandi', 'nilai' => 'Dalam'],
        ['ikon' => 'tipe', 'label' => 'Tipe Kamar', 'nilai' => 'Non-AC'],
        ['ikon' => 'luas', 'label' => 'Luas Kamar', 'nilai' => '14 m²'],
    ];

    $statusTagihan = strtolower(trim((string) ($sewa['status_tagihan'] ?? '')));
    $keteranganSewa = match ($statusTagihan) {
        'menunggak', 'terlambat' => 'Ada tagihan yang melewati jatuh tempo. Segera periksa dan lakukan pembayaran.',
        'belum bayar', 'belum_bayar' => 'Tagihan periode berjalan sudah terbit. Silakan lihat rincian dan lakukan pembayaran.',
        'menunggu', 'menunggu verifikasi', 'menunggu_verifikasi' => 'Bukti pembayaran sedang menunggu verifikasi pengelola.',
        'lunas' => 'Pembayaran periode berjalan sudah lunas. Tidak ada tagihan tertunggak.',
        default => 'Lihat rincian tagihan dan status pembayaran kamar Anda.',
    };

    $tagihanRouteExists = \Illuminate\Support\Facades\Route::has('penyewa.tagihan.index');
    $tagihanUrl = $tagihanRouteExists ? route('penyewa.tagihan.index') : '#';

    // Data statis Tata Tertib (tidak memerlukan tabel database / CRUD)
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
        {{-- Header Halaman + Tombol Loncat ke Tata Tertib --}}
        <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="font-display text-3xl font-semibold tracking-tight text-stone-950 sm:text-4xl">
                    Kamar Saya & Tata Tertib
                </h1>
                <p class="mt-2 font-sans text-sm text-neutral-500">
                    Rincian unit kamar yang sedang ditempati beserta panduan aturan tinggal di Kost Putri Aisyah.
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

        {{-- Bagian 1: Informasi Kamar & Status Sewa --}}
        <section class="grid grid-cols-1 gap-5 xl:grid-cols-12">
            {{-- Kartu Utama Kamar --}}
            <article class="flex flex-col gap-6 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6 md:flex-row xl:col-span-8">
                {{-- Foto Kamar (fallback SVG lokal agar tidak pecah saat offline) --}}
                <div class="relative aspect-[4/3] w-full shrink-0 overflow-hidden rounded-xl border border-neutral-200 bg-neutral-100 md:aspect-auto md:w-64 lg:w-72">
                    @if (!empty($kamar['foto_url']))
                        <img
                            src="{{ $kamar['foto_url'] }}"
                            alt="Foto kamar {{ $kamar['kode'] }}"
                            class="h-full w-full object-cover"
                        >
                    @else
                        <div class="flex h-full min-h-[180px] flex-col items-center justify-center gap-2 px-4 text-center text-neutral-400">
                            <svg class="h-10 w-10" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                            </svg>
                            <span class="font-sans text-xs">Foto unit {{ $kamar['kode'] }}</span>
                        </div>
                    @endif
                </div>

                {{-- Rincian Unit --}}
                <div class="flex min-w-0 flex-1 flex-col justify-between gap-5">
                    <div class="space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full bg-neutral-100 px-3 py-1 font-display text-xs font-semibold text-stone-950">
                                        Kamar {{ $kamar['kode'] }}
                                    </span>
                                    @if (!empty($kamar['lantai']))
                                        <span class="font-sans text-xs text-neutral-500">{{ $kamar['lantai'] }}</span>
                                    @endif
                                </div>

                                <h2 class="mt-2 font-display text-2xl font-semibold text-stone-950">
                                    {{ $kamar['kelas'] }}@if(!empty($kamar['luas'])) · {{ $kamar['luas'] }}@endif
                                </h2>
                            </div>

                            <div class="shrink-0 sm:text-right">
                                <p class="font-display text-xl font-semibold text-stone-950">
                                    Rp{{ number_format((float) $kamar['tarif'], 0, ',', '.') }}
                                </p>
                                <p class="font-sans text-xs text-neutral-500">per bulan</p>
                            </div>
                        </div>

                        <div class="space-y-2 border-t border-black/10 pt-4 font-sans text-sm text-black/70">
                            <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                                <span class="text-neutral-500">Skema Listrik</span>
                                <span class="font-medium text-stone-950 sm:text-right">{{ $kamar['skema_listrik'] }}</span>
                            </div>
                            <div class="flex flex-col gap-0.5 sm:flex-row sm:justify-between sm:gap-4">
                                <span class="text-neutral-500">Periode Berjalan</span>
                                <span class="font-medium text-stone-950 sm:text-right">{{ $sewa['mulai'] }} – {{ $sewa['selesai'] }}</span>
                            </div>
                        </div>
                    </div>

                    @if (!empty($kamar['catatan_biaya']))
                        <p class="font-sans text-xs text-neutral-500">
                            {{ $kamar['catatan_biaya'] }}
                        </p>
                    @endif
                </div>
            </article>

            {{-- Kartu Status Sewa & Aksi Pembayaran --}}
            <article class="flex flex-col justify-between gap-6 rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6 xl:col-span-4">
                <div class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-display text-lg font-semibold text-stone-950">Sewa Berjalan</h2>
                        <x-status-badge :status="$sewa['status_tagihan']" />
                    </div>

                    <p class="font-sans text-sm leading-6 text-black/60">
                        {{ $keteranganSewa }}
                    </p>

                    <div class="flex items-center justify-between border-t border-black/10 pt-3 font-sans text-sm">
                        <span class="text-neutral-500">Status Kontrak</span>
                        <x-status-badge :status="$sewa['status']" />
                    </div>
                </div>

                {{-- Jangan diarahkan ke tagihan.index milik Admin --}}
                <a
                    href="{{ $tagihanUrl }}"
                    @if(!$tagihanRouteExists) title="Route penyewa.tagihan.index belum dibuat" @endif
                    class="btn-aisya-dark inline-flex h-11 w-full items-center justify-center rounded-full border border-black/60 px-5 font-display text-sm font-medium text-white transition hover:opacity-90"
                >
                    Bayar tagihan kamar
                </a>
            </article>
        </section>

        {{-- Kartu Fasilitas Kamar --}}
        <section class="rounded-2xl border border-neutral-200 bg-white p-5 sm:p-6">
            <header class="border-b border-neutral-200 pb-4">
                <h2 class="font-display text-xl font-semibold text-stone-950">
                    Fasilitas Kamar
                </h2>
                <p class="mt-1 font-sans text-xs text-neutral-500">
                    Fasilitas yang tersedia di kamar kamu
                </p>
            </header>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($fasilitas as $item)
                    <article class="flex flex-col items-start gap-2.5 rounded-xl border border-black/10 bg-stone-50 p-4">
                        <div class="flex h-6 w-6 items-center justify-center text-stone-950">
                            @switch($item['ikon'] ?? '')
                                @case('ukuran')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="3" y="8" width="18" height="8" rx="1.5" />
                                        <path d="M7 8v3M11 8v2M15 8v3M19 8v2" />
                                    </svg>
                                    @break

                                @case('kelengkapan')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M2 4v16M2 8h18a2 2 0 0 1 2 2v10M2 17h20M6 8v9" />
                                    </svg>
                                    @break

                                @case('periode')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="3" y="4" width="18" height="18" rx="2" />
                                        <path d="M16 2v4M8 2v4M3 10h18" />
                                    </svg>
                                    @break

                                @case('listrik')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M13 2L3 14h9l-1 8 10-12h-9l1-8z" />
                                    </svg>
                                    @break

                                @case('internet')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 12.55a11 11 0 0 1 14.08 0" />
                                        <path d="M1.42 9a16 16 0 0 1 21.16 0" />
                                        <path d="M8.53 16.11a6 6 0 0 1 6.95 0" />
                                        <path d="M12 20h.01" />
                                    </svg>
                                    @break

                                @case('kamar_mandi')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M4 12h16a1 1 0 0 1 1 1v3a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4v-3a1 1 0 0 1 1-1Z" />
                                        <path d="M6 12V5a2 2 0 0 1 2-2h3v2.25" />
                                        <path d="M7 20v1M17 20v1" />
                                    </svg>
                                    @break

                                @case('tipe')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M3 21h18" />
                                        <path d="M5 21V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v16" />
                                        <path d="M14 12h.01" />
                                    </svg>
                                    @break

                                @case('luas')
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <rect x="4" y="4" width="16" height="16" rx="2" />
                                        <path d="M8 16l8-8M16 12V8h-4M8 12v4h4" />
                                    </svg>
                                    @break

                                @default
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true">
                                        <path d="M5 13l4 4L19 7" />
                                    </svg>
                            @endswitch
                        </div>

                        <div class="min-w-0">
                            <p class="font-sans text-sm leading-5 text-black/60">
                                {{ $item['label'] }}
                            </p>
                            <p class="mt-0.5 font-display text-base font-semibold leading-6 text-stone-950">
                                {{ $item['nilai'] }}
                            </p>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>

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
                class="inline-flex shrink-0 items-center justify-center gap-2 self-start rounded-full border border-black/15 bg-white px-5 py-2.5 font-display text-sm font-semibold text-stone-950 transition hover:bg-neutral-100 sm:self-auto"
            >
                <span>Kembali ke atas</span>
                <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18" />
                </svg>
                </a>
            </header>

            {{-- Kartu Pengantar --}}
            <article class="rounded-2xl border border-neutral-200 bg-white p-6">
                <h3 class="font-display text-xl font-semibold text-neutral-900 sm:text-2xl">
                    Kenyamanan dimulai dari kita bersama
                </h3>
                <p class="mt-2.5 font-sans text-sm leading-6 text-black/60 sm:text-base">
                    Baca dan pahami aturan kos selama kamu tinggal di sini.
                    Hubungi pengelola jika ada aturan yang perlu ditanyakan.
                </p>
            </article>

            {{-- 4 Kartu Aturan --}}
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ($aturan as $item)
                    <article class="flex items-start gap-4 rounded-2xl border border-neutral-200 bg-white p-6 sm:gap-5">
                        <div class="btn-aisya-dark flex h-12 w-12 shrink-0 items-center justify-center rounded-full border border-black/10 font-display text-xl font-semibold text-white sm:h-14 sm:w-14 sm:text-2xl">
                            {{ $item['nomor'] }}
                        </div>

                        <div class="min-w-0 flex-1">
                            <h3 class="font-display text-xl font-semibold leading-8 text-stone-950 sm:text-2xl">
                                {{ $item['judul'] }}
                            </h3>

                            <ul class="mt-2.5 list-disc space-y-1.5 pl-5 font-sans text-sm leading-6 text-black/70 sm:text-base">
                                @foreach ($item['poin'] as $poin)
                                    <li>{{ $poin }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </article>
                @endforeach
            </div>

            {{-- Kartu Bantuan --}}
            <article class="rounded-2xl border border-neutral-200 bg-white p-6">
                <h3 class="font-display text-xl font-semibold text-neutral-900 sm:text-2xl">
                    Ada pertanyaan?
                </h3>
                <p class="mt-2 font-sans text-sm leading-6 text-black/60 sm:text-base">
                    Hubungi pengelola untuk informasi lebih lanjut.
                </p>
            </article>
        </section>
    </div>
@endsection