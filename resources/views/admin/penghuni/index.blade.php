@extends('layouts.app')

@section('title', 'Manajemen Penghuni')

@section('content')
    <div x-data="{ selectedPenghuni: null }" @keydown.escape.window="selectedPenghuni = null" class="space-y-6">
        <header>
            <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl lg:text-4xl">Manajemen Penghuni</h1>
            <p class="mt-2 text-sm text-neutral-500">Kelola data penghuni kos.</p>
        </header>

        <section aria-label="Ringkasan penghuni" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <article class="flex min-h-36 flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">TOTAL PENGHUNI AKTIF</h2>
                    <p class="mt-3 font-display text-2xl font-semibold text-green-600">{{ $jumlahAktif }} Orang</p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">Sedang menempati kamar</p>
            </article>
            <article class="flex min-h-36 flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">SEGERA JATUH TEMPO</h2>
                    <p class="mt-3 font-display text-2xl font-semibold text-red-600">{{ $segeraJatuhTempo }} Orang</p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">Masa sewa berakhir dalam 7 hari</p>
            </article>
            <article class="flex min-h-36 flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">RIWAYAT PENGHUNI</h2>
                    <p class="mt-3 font-display text-2xl font-semibold text-amber-500">{{ $jumlahRiwayat }} Orang</p>
                </div>
                <p class="mt-4 text-xs text-neutral-500">Masa sewa telah berakhir</p>
            </article>
        </section>

        <section class="overflow-hidden rounded-2xl border border-neutral-200 bg-white">
            <div class="flex flex-col gap-4 p-4 sm:p-5 xl:flex-row xl:items-center xl:justify-between">
                <div class="shrink-0">
                    <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Daftar Penghuni Kos</h2>
                    <p class="mt-1 text-xs text-neutral-500">Kelola profil penghuni dan informasi penyewaan.</p>
                </div>

                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <form method="GET" action="{{ route('penghuni.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <label for="q" class="sr-only">Cari nama penghuni</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <circle cx="8.7" cy="8.7" r="5.7" stroke="currentColor" stroke-width="1.5" />
                                <path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                            </svg>
                            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari nama penghuni"
                                   class="h-10 w-full rounded-full border border-black/20 bg-white pl-10 pr-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200 sm:w-64">
                        </div>

                        <label id="status-label" class="sr-only">Filter status penghuni</label>
                        <div
                            x-data="{ open: false, value: @js($status) }"
                            @click.outside="open = false"
                            @keydown.escape.window="if (open) { open = false; $refs.statusTrigger.focus() }"
                            class="relative w-[140px] shrink-0"
                        >
                            <input type="hidden" name="status" :value="value">
                            <button
                                x-ref="statusTrigger"
                                type="button"
                                aria-haspopup="listbox"
                                aria-labelledby="status-label"
                                aria-controls="status-options"
                                :aria-expanded="open.toString()"
                                @click="open = !open"
                                @keydown.arrow-down.prevent="open = true; $nextTick(() => $refs.statusSemua.focus())"
                                @keydown.arrow-up.prevent="open = true; $nextTick(() => $refs.statusKeluar.focus())"
                                class="box-border flex h-10 w-full items-center justify-between gap-2 whitespace-nowrap rounded-full border border-neutral-300 bg-white px-4 text-left text-sm font-normal text-stone-800 outline-none transition focus:ring-2 focus:ring-neutral-200"
                            >
                                <span class="min-w-0 flex-1 truncate" x-text="({ semua: 'Semua', aktif: 'Aktif', keluar: 'Keluar' })[value]"></span>
                                <svg class="h-4 w-4 shrink-0 text-neutral-600 transition-transform" :class="open ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                    <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>

                            <ul
                                id="status-options"
                                x-cloak
                                x-show="open"
                                x-transition
                                role="listbox"
                                aria-labelledby="status-label"
                                @keydown.escape.stop.prevent="open = false; $refs.statusTrigger.focus()"
                                class="absolute left-0 top-full z-50 mt-2 w-full overflow-hidden rounded-xl border border-neutral-300 bg-white p-1 shadow-md"
                            >
                                <li role="presentation">
                                    <button x-ref="statusSemua" type="button" role="option" :aria-selected="value === 'semua'" @keydown.arrow-down.prevent="$refs.statusAktif.focus()" @keydown.arrow-up.prevent="$refs.statusKeluar.focus()" @click="value = 'semua'; open = false; $nextTick(() => $el.closest('form').requestSubmit())" :class="value === 'semua' ? 'bg-neutral-200' : ''" class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm font-normal text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                        Semua
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button x-ref="statusAktif" type="button" role="option" :aria-selected="value === 'aktif'" @keydown.arrow-down.prevent="$refs.statusKeluar.focus()" @keydown.arrow-up.prevent="$refs.statusSemua.focus()" @click="value = 'aktif'; open = false; $nextTick(() => $el.closest('form').requestSubmit())" :class="value === 'aktif' ? 'bg-neutral-200' : ''" class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm font-normal text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                        Aktif
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button x-ref="statusKeluar" type="button" role="option" :aria-selected="value === 'keluar'" @keydown.arrow-down.prevent="$refs.statusSemua.focus()" @keydown.arrow-up.prevent="$refs.statusAktif.focus()" @click="value = 'keluar'; open = false; $nextTick(() => $el.closest('form').requestSubmit())" :class="value === 'keluar' ? 'bg-neutral-200' : ''" class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm font-normal text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white">
                                        Keluar
                                    </button>
                                </li>
                            </ul>
                        </div>
                        <button type="submit" class="sr-only">Cari penghuni</button>
                    </form>

                    <a href="{{ route('penghuni.create') }}" class="btn-aisya-dark inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-full border border-black/20 px-5 text-sm font-medium text-white shadow-sm transition hover:opacity-90">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                        Tambah Penghuni
                    </a>
                </div>
            </div>

            @if(session('success'))
                <div class="mx-4 mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 sm:mx-5">{{ session('success') }}</div>
            @endif
            @if($errors->any())
                <div class="mx-4 mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 sm:mx-5">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th scope="col" class="w-12 px-3 py-3 text-center">NO</th>
                            <th scope="col" class="min-w-36 px-3 py-3">PENYEWA</th>
                            <th scope="col" class="w-20 px-3 py-3">UNIT</th>
                            <th scope="col" class="w-36 px-3 py-3">KELAS KAMAR</th>
                            <th scope="col" class="w-32 px-3 py-3">WHATSAPP</th>
                            <th scope="col" class="w-40 px-3 py-3">PERIODE SEWA</th>
                            <th scope="col" class="w-32 px-3 py-3 text-center">STATUS</th>
                            <th scope="col" class="w-32 px-3 py-3 text-center">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 text-stone-950">
                        @forelse($penghuni as $index => $itemPenghuni)
                            @php
                                $sewaAktif = $itemPenghuni->penyewaanAktif;
                                $sewaTerbaru = $itemPenghuni->penyewaanTerbaru;
                                $sewaTampil = $sewaAktif ?? $sewaTerbaru;
                                $tanggalAkhir = $sewaTampil
                                    ? ($sewaTampil->selesai?->copy() ?? $sewaTampil->mulai->copy()->addMonthsNoOverflow((int) $sewaTampil->masa_sewa))
                                    : null;
                                $akanHabis = $sewaAktif && $tanggalAkhir
                                    && $tanggalAkhir->greaterThanOrEqualTo(today())
                                    && $tanggalAkhir->lessThanOrEqualTo(today()->addDays(7));
                                $labelStatus = match (true) {
                                    (bool) $sewaAktif => $akanHabis ? 'AKAN HABIS' : 'AKTIF',
                                    $sewaTerbaru?->status === 'selesai' => 'KELUAR',
                                    $sewaTerbaru?->status === 'dibatalkan' => 'DIBATALKAN',
                                    default => 'BELUM MENYEWA',
                                };
                                $kelasStatus = match (true) {
                                    $akanHabis => 'bg-[#FFF7CC] text-[#633D2F]',
                                    (bool) $sewaAktif => 'bg-[#6EFFA8] text-[#064E3B]',
                                    $labelStatus === 'KELUAR' => 'bg-[#C4C4C4] text-[#333333]',
                                    default => 'bg-neutral-100 text-neutral-600',
                                };
                                $kontak = (string) $itemPenghuni->kontak;
                                $kontakTampil = mb_strlen($kontak) > 4
                                    ? mb_substr($kontak, 0, 2).'•• •••• '.mb_substr($kontak, -2)
                                    : $kontak;
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-3 py-3.5 text-center text-sm font-semibold text-neutral-500">{{ $penghuni->firstItem() + $index }}</td>
                                <td class="px-3 py-3.5">
                                    <p class="font-medium">{{ $itemPenghuni->nama }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $itemPenghuni->nik ?? 'NIK belum diisi' }}</p>
                                </td>
                                <td class="px-3 py-3.5 font-medium">{{ $sewaTampil?->kamar?->kode ?? '—' }}</td>
                                <td class="px-3 py-3.5 text-xs text-neutral-700">
                                    <p>{{ $sewaTampil?->kamar?->kelasKamar?->nama ?? '—' }}</p>
                                    @if($sewaTampil?->kamar?->kelasKamar?->ukuran)
                                        <p class="mt-0.5 text-neutral-500">{{ $sewaTampil->kamar->kelasKamar->ukuran }}</p>
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-neutral-700" title="{{ $kontak }}">{{ $kontakTampil }}</td>
                                <td class="px-3 py-3.5 whitespace-nowrap text-neutral-700">
                                    @if($sewaTampil)
                                        {{ $sewaTampil->mulai->locale('id')->translatedFormat('d M') }} – {{ $tanggalAkhir->locale('id')->translatedFormat('d M Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-3 py-3.5 text-center">
                                    <span class="inline-flex rounded-full px-3 py-1.5 text-[11px] font-bold {{ $kelasStatus }}">{{ $labelStatus }}</span>
                                </td>
                                <td class="px-3 py-3.5">
                                    <div class="flex items-center justify-center gap-2">
                                        <button
                                            type="button"
                                            aria-label="Lihat detail {{ $itemPenghuni->nama }}"
                                            title="Lihat detail penghuni"
                                            data-id="{{ $itemPenghuni->id }}"
                                            data-nama="{{ $itemPenghuni->nama }}"
                                            data-nik="{{ $itemPenghuni->nik }}"
                                            data-kontak="{{ $itemPenghuni->kontak }}"
                                            data-alamat="{{ $itemPenghuni->alamat }}"
                                            data-pekerjaan="{{ $itemPenghuni->pekerjaan }}"
                                            data-kontak-darurat="{{ $itemPenghuni->kontak_darurat }}"
                                            data-akun="{{ $itemPenghuni->user?->email }}"
                                            data-foto="{{ $itemPenghuni->foto_ktp ? asset('storage/'.$itemPenghuni->foto_ktp) : '' }}"
                                            data-unit="{{ $sewaTampil?->kamar?->kode ?? '—' }}"
                                            data-kelas="{{ $sewaTampil?->kamar?->kelasKamar?->nama ?? '—' }}"
                                            data-periode="{{ $sewaTampil ? $sewaTampil->mulai->locale('id')->translatedFormat('d M Y').' – '.$tanggalAkhir->locale('id')->translatedFormat('d M Y') : 'Belum ada riwayat sewa' }}"
                                            data-status="{{ $labelStatus }}"
                                            @click="selectedPenghuni = {
                                                id: $el.dataset.id,
                                                nama: $el.dataset.nama,
                                                nik: $el.dataset.nik,
                                                kontak: $el.dataset.kontak,
                                                alamat: $el.dataset.alamat,
                                                pekerjaan: $el.dataset.pekerjaan,
                                                kontakDarurat: $el.dataset.kontakDarurat,
                                                akun: $el.dataset.akun,
                                                foto: $el.dataset.foto,
                                                unit: $el.dataset.unit,
                                                kelas: $el.dataset.kelas,
                                                periode: $el.dataset.periode,
                                                status: $el.dataset.status,
                                            }"
                                            class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#B0B0B0] text-white shadow-sm transition hover:bg-neutral-500"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                            </svg>
                                        </button>
                                        <a href="{{ route('penghuni.edit', $itemPenghuni) }}" aria-label="Edit {{ $itemPenghuni->nama }}" title="Edit penghuni" class="flex h-8 w-8 items-center justify-center rounded-lg bg-black text-white shadow-sm transition hover:bg-neutral-800">
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M5 2.8h6l4 4v5.1M11 2.8v4h4M5 2.8v14.4h4.2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                <path d="m10.4 15.9 4.7-4.7a1.4 1.4 0 0 1 2 2l-4.7 4.7-2.7.7.7-2.7Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </a>
                                        @if($sewaAktif)
                                            <form action="{{ route('penyewaan.selesaikan', $sewaAktif) }}" method="POST" onsubmit="return confirm('Selesaikan penyewaan {{ $itemPenghuni->nama }}?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" aria-label="Checkout {{ $itemPenghuni->nama }}" title="Checkout penyewaan" class="flex h-8 w-8 items-center justify-center rounded-lg bg-[#CC0000] text-white shadow-sm transition hover:bg-red-800">
                                                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                        <path d="M8 4H4.5A1.5 1.5 0 0 0 3 5.5v9A1.5 1.5 0 0 0 4.5 16H8M10 6l4 4-4 4m4-4H7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                    </svg>
                                                </button>
                                            </form>
                                        @else
                                            <button type="button" aria-label="Checkout tidak tersedia" title="Tidak ada penyewaan aktif" disabled class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/70 shadow-sm">
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M8 4H4.5A1.5 1.5 0 0 0 3 5.5v9A1.5 1.5 0 0 0 4.5 16H8M10 6l4 4-4 4m4-4H7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-14 text-center">
                                    <p class="font-medium text-stone-800">Belum ada data penghuni</p>
                                    <p class="mt-1 text-sm text-neutral-500">Coba ubah pencarian atau tambahkan penghuni baru.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 border-t border-neutral-200 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-neutral-500">Menampilkan {{ $penghuni->count() }} dari {{ $penghuni->total() }} penghuni</p>
                @if($penghuni->hasPages())
                    <nav aria-label="Pagination" class="flex items-center justify-end gap-1">
                        @foreach($penghuni->onEachSide(1)->linkCollection() as $tautan)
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

        <div x-cloak x-show="selectedPenghuni" x-transition.opacity @click.self="selectedPenghuni = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4">
            <section role="dialog" aria-modal="true" aria-labelledby="detail-penghuni-title" class="max-h-[90vh] w-full max-w-xl overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl">
                <div class="flex items-start justify-between gap-4 border-b border-neutral-200 pb-4">
                    <div>
                        <h2 id="detail-penghuni-title" class="font-display text-xl font-semibold text-stone-950">Detail Penghuni</h2>
                        <p class="mt-1 text-sm text-neutral-500" x-text="selectedPenghuni?.nama"></p>
                    </div>
                    <button type="button" @click="selectedPenghuni = null" aria-label="Tutup detail" class="flex h-8 w-8 items-center justify-center rounded-full text-xl text-neutral-600 hover:bg-neutral-100">&times;</button>
                </div>

                <div class="grid grid-cols-1 gap-4 py-5 sm:grid-cols-2">
                    <div><p class="text-xs text-neutral-500">NIK</p><p class="mt-1 text-sm font-medium" x-text="selectedPenghuni?.nik || '—'"></p></div>
                    <div><p class="text-xs text-neutral-500">WhatsApp</p><p class="mt-1 text-sm font-medium" x-text="selectedPenghuni?.kontak || '—'"></p></div>
                    <div><p class="text-xs text-neutral-500">Kontak darurat</p><p class="mt-1 text-sm font-medium" x-text="selectedPenghuni?.kontakDarurat || '—'"></p></div>
                    <div><p class="text-xs text-neutral-500">Pekerjaan/Kampus</p><p class="mt-1 text-sm font-medium" x-text="selectedPenghuni?.pekerjaan || '—'"></p></div>
                    <div class="sm:col-span-2"><p class="text-xs text-neutral-500">Alamat</p><p class="mt-1 text-sm font-medium" x-text="selectedPenghuni?.alamat || '—'"></p></div>
                    <div><p class="text-xs text-neutral-500">Unit / Kelas</p><p class="mt-1 text-sm font-medium"><span x-text="selectedPenghuni?.unit"></span><span> · </span><span x-text="selectedPenghuni?.kelas"></span></p></div>
                    <div><p class="text-xs text-neutral-500">Periode sewa</p><p class="mt-1 text-sm font-medium" x-text="selectedPenghuni?.periode"></p></div>
                    <div><p class="text-xs text-neutral-500">Status</p><p class="mt-1 text-sm font-semibold" x-text="selectedPenghuni?.status"></p></div>
                    <div><p class="text-xs text-neutral-500">Akun terhubung</p><p class="mt-1 text-sm font-medium" x-text="selectedPenghuni?.akun || 'Belum terhubung'"></p></div>
                    <div class="sm:col-span-2" x-show="selectedPenghuni?.foto">
                        <p class="text-xs text-neutral-500">Foto KTP</p>
                        <a :href="selectedPenghuni?.foto" target="_blank" rel="noopener" class="mt-1 inline-block text-sm font-medium text-stone-800 underline underline-offset-2">Lihat ukuran penuh</a>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-neutral-200 pt-4">
                    <div class="flex flex-wrap gap-2">
                        <form x-show="selectedPenghuni?.akun" :action="'{{ route('penghuni.lepas-akun', ['penghuni' => '__PENGHUNI__']) }}'.replace('__PENGHUNI__', selectedPenghuni?.id)" method="POST" onsubmit="return confirm('Lepas tautan akun dari penghuni ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full border border-neutral-300 px-4 py-2 text-xs font-medium text-stone-700 hover:bg-neutral-50">Lepas akun</button>
                        </form>
                        <form x-show="!selectedPenghuni?.akun && {{ $akunTersedia->isNotEmpty() ? 'true' : 'false' }}" :action="'{{ route('penghuni.hubungkan-akun', ['penghuni' => '__PENGHUNI__']) }}'.replace('__PENGHUNI__', selectedPenghuni?.id)" method="POST" class="flex items-center gap-2">
                            @csrf
                            <select name="user_id" required class="max-w-40 rounded-full border border-neutral-300 bg-white px-3 py-2 text-xs">
                                <option value="">Pilih akun</option>
                                @foreach($akunTersedia as $akun)
                                    <option value="{{ $akun->id }}">{{ $akun->email }}</option>
                                @endforeach
                            </select>
                            <button type="submit" class="rounded-full bg-black px-4 py-2 text-xs font-medium text-white hover:bg-neutral-800">Hubungkan</button>
                        </form>
                        <form :action="'{{ route('penghuni.destroy', ['penghuni' => '__PENGHUNI__']) }}'.replace('__PENGHUNI__', selectedPenghuni?.id)" method="POST" onsubmit="return confirm('Hapus data penghuni ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-full border border-red-200 px-4 py-2 text-xs font-medium text-red-700 hover:bg-red-50">Hapus</button>
                        </form>
                    </div>
                    <div class="flex gap-2">
                        <button type="button" @click="selectedPenghuni = null" class="rounded-full border border-neutral-300 px-4 py-2 text-sm font-medium text-stone-700 hover:bg-neutral-50">Tutup</button>
                        <a :href="'{{ route('penghuni.edit', ['penghuni' => '__PENGHUNI__']) }}'.replace('__PENGHUNI__', selectedPenghuni?.id)" class="rounded-full bg-black px-5 py-2 text-sm font-medium text-white hover:bg-neutral-800">Edit</a>
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection