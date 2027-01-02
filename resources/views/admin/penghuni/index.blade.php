@extends('layouts.app')

@section('title', 'Manajemen Penghuni')

@section('content')
    <div x-data="{ selectedPenghuni: null }" @keydown.escape.window="selectedPenghuni = null" class="space-y-6">
        <header>
            <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">Manajemen Penghuni</h1>
            <p class="mt-1.5 text-sm text-neutral-500">Kelola data penghuni kos.</p>
        </header>

        <section aria-label="Ringkasan penghuni" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3 xl:gap-5">
            <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">TOTAL PENGHUNI AKTIF</h2>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-green-600">{{ $jumlahAktif }} Orang</p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Sedang menempati kamar</p>
            </article>
            <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">SEGERA JATUH TEMPO</h2>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-red-600">{{ $segeraJatuhTempo }} Orang</p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Masa sewa berakhir dalam 7 hari</p>
            </article>
            <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                <div>
                    <h2 class="text-xs font-semibold tracking-wide text-neutral-500">RIWAYAT PENGHUNI</h2>
                    <p class="mt-2.5 font-display text-2xl font-semibold text-amber-500">{{ $jumlahRiwayat }} Orang</p>
                </div>
                <p class="mt-3 text-xs text-neutral-500">Masa sewa telah berakhir</p>
            </article>
        </section>

        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Daftar Penghuni Kos</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">Kelola profil penghuni dan informasi penyewaan.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route('penghuni.index') }}" class="flex flex-wrap items-center gap-2">
                        <label for="q" class="sr-only">Cari nama penghuni</label>
                        <div class="relative">
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <circle cx="8.7" cy="8.7" r="5.7" stroke="currentColor" stroke-width="1.5" />
                                <path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                            </svg>
                            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Cari nama penghuni"
                                   class="h-9 w-full rounded-full border border-black/20 bg-white pl-9 pr-3.5 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200 sm:w-56">
                        </div>

                        <label id="status-label" class="sr-only">Filter status penghuni</label>
                        <div
                            x-data="{ open: false, value: @js($status) }"
                            @click.outside="open = false"
                            @keydown.escape.window="if (open) { open = false; $refs.statusTrigger.focus() }"
                            class="relative w-[132px] shrink-0"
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
                                class="box-border flex h-9 w-full items-center justify-between gap-2 whitespace-nowrap rounded-full border border-neutral-400 bg-white py-1.5 pl-3.5 pr-3 text-left text-sm font-normal text-stone-800 outline-none transition focus:ring-2 focus:ring-neutral-200"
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

                    <button type="button" @click="$dispatch('open-tambah-penghuni')" class="btn-aisya-dark inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-full border border-black/20 px-4 text-sm font-medium text-white shadow-sm transition hover:opacity-90">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                        Tambah Penghuni
                    </button>
                </div>
            </div>

            @if(session('success'))
                <div class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('success') }}</div>
            @endif
            @if($errors->any() && !in_array(old('form_modal'), ['tambah-penghuni', 'edit-penghuni'], true))
                <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    <ul class="list-inside list-disc space-y-1">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full min-w-[740px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th scope="col" class="w-10 px-2 py-3.5 text-center align-middle leading-none">NO</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PENYEWA</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">UNIT</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">KELAS KAMAR</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">WHATSAPP</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">PERIODE SEWA</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">STATUS</th>
                            <th scope="col" class="px-2.5 py-3.5 text-right align-middle leading-none">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 border-b border-neutral-200 text-stone-950">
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
                                <td class="px-2 py-3.5 text-center align-middle font-semibold text-neutral-500">{{ $penghuni->firstItem() + $index }}</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap">
                                    <p class="font-medium">{{ $itemPenghuni->nama }}</p>
                                    <p class="mt-0.5 text-xs text-neutral-500">{{ $itemPenghuni->nik ?? 'NIK belum diisi' }}</p>
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap font-medium">{{ $sewaTampil?->kamar?->kode ?? '—' }}</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-xs text-neutral-700">
                                    <p>{{ $sewaTampil?->kamar?->kelasKamar?->nama ?? '—' }}</p>
                                    @if($sewaTampil?->kamar?->kelasKamar?->ukuran)
                                        <p class="mt-0.5 text-neutral-500">{{ $sewaTampil->kamar->kelasKamar->ukuran }}</p>
                                    @endif
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700" title="{{ $kontak }}">{{ $kontakTampil }}</td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700">
                                    @if($sewaTampil)
                                        {{ $sewaTampil->mulai->locale('id')->translatedFormat('d M') }} – {{ $tanggalAkhir->locale('id')->translatedFormat('d M Y') }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $kelasStatus }}">{{ $labelStatus }}</span>
                                </td>
                                <td class="px-2.5 py-3.5 align-middle text-right">
                                    <div class="flex items-center justify-end gap-1.5">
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
                                            data-akun-nama="{{ $itemPenghuni->user?->nama }}"
                                            data-user-id="{{ $itemPenghuni->user?->id }}"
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
                                                akunNama: $el.dataset.akunNama,
                                                userId: $el.dataset.userId,
                                                foto: $el.dataset.foto,
                                                unit: $el.dataset.unit,
                                                kelas: $el.dataset.kelas,
                                                periode: $el.dataset.periode,
                                                status: $el.dataset.status,
                                            }"
                                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg bg-neutral-500 text-white shadow-sm transition hover:bg-neutral-600 active:bg-neutral-700"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M2.5 10s2.7-5 7.5-5 7.5 5 7.5 5-2.7 5-7.5 5-7.5-5-7.5-5Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" />
                                                <circle cx="10" cy="10" r="2" stroke="currentColor" stroke-width="1.6" />
                                            </svg>
                                        </button>
                                        <button
                                            type="button"
                                            aria-label="Edit {{ $itemPenghuni->nama }}"
                                            title="Edit penghuni"
                                            data-id="{{ $itemPenghuni->id }}"
                                            data-update-url="{{ route('penghuni.update', $itemPenghuni) }}"
                                            data-nama="{{ $itemPenghuni->nama }}"
                                            data-nik="{{ $itemPenghuni->nik }}"
                                            data-kontak-darurat="{{ $itemPenghuni->kontak_darurat }}"
                                            data-kontak="{{ $itemPenghuni->kontak }}"
                                            data-pekerjaan="{{ $itemPenghuni->pekerjaan }}"
                                            data-alamat="{{ $itemPenghuni->alamat }}"
                                            data-user-id="{{ $itemPenghuni->user?->id }}"
                                            data-akun-nama="{{ $itemPenghuni->user?->nama }}"
                                            data-akun-email="{{ $itemPenghuni->user?->email }}"
                                            data-foto="{{ $itemPenghuni->foto_ktp ? asset('storage/'.$itemPenghuni->foto_ktp) : '' }}"
                                            data-has-penyewaan="{{ $sewaTampil ? '1' : '0' }}"
                                            @click="$dispatch('open-edit-penghuni', {
                                                id: Number($el.dataset.id),
                                                update_url: $el.dataset.updateUrl,
                                                nama: $el.dataset.nama || '',
                                                nik: $el.dataset.nik || '',
                                                kontak_darurat: $el.dataset.kontakDarurat || '',
                                                kontak: $el.dataset.kontak || '',
                                                pekerjaan: $el.dataset.pekerjaan || '',
                                                alamat: $el.dataset.alamat || '',
                                                user_id: $el.dataset.userId || '',
                                                akun_nama: $el.dataset.akunNama || '',
                                                akun_email: $el.dataset.akunEmail || '',
                                                foto: $el.dataset.foto || '',
                                                has_penyewaan: $el.dataset.hasPenyewaan === '1',
                                            })"
                                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg bg-black text-white shadow-sm transition hover:bg-neutral-800"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M5 2.8h6l4 4v5.1M11 2.8v4h4M5 2.8v14.4h4.2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                <path d="m10.4 15.9 4.7-4.7a1.4 1.4 0 0 1 2 2l-4.7 4.7-2.7.7.7-2.7Z" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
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

            <div class="flex flex-col gap-3 pt-3 sm:flex-row sm:items-center sm:justify-between">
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

        {{-- Modal Detail Profil (Read-Only) --}}
        <div
            x-cloak
            x-show="selectedPenghuni"
            x-transition.opacity
            @click.self="selectedPenghuni = null"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
        >
            <section
                role="dialog"
                aria-modal="true"
                aria-labelledby="detail-penghuni-title"
                class="flex max-h-[90vh] w-full max-w-[576px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white p-4 shadow-2xl"
            >
                {{-- Header --}}
                <div class="flex shrink-0 items-start justify-between gap-3 border-b border-neutral-200 px-2 pb-2.5 pt-0.5">
                    <div>
                        <h2 id="detail-penghuni-title" class="font-display text-lg font-semibold leading-tight text-stone-950">
                            Detail Profil
                        </h2>
                        <p class="mt-0.5 font-sans text-xs font-normal text-neutral-500">
                            Detail profil penyewa
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="selectedPenghuni = null"
                        aria-label="Tutup detail"
                        class="flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-lg text-neutral-700 transition hover:bg-neutral-100"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M5 5l10 10M15 5L5 15" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>

                {{-- Isi modal --}}
                <div class="min-h-0 flex-1 overflow-y-auto pt-2.5">
                    {{-- 1. STATUS --}}
                    <div class="border-b border-neutral-200 px-2 pb-2.5">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">STATUS</p>
                        <div
                            :data-status-detail-penyewa="(selectedPenghuni?.status || '').toLowerCase()"
                            class="mt-1.5 flex h-7 w-full items-center justify-center rounded-full px-3 font-sans text-[11px] font-bold tracking-wide"
                            :class="{
                                'bg-[#FFF7CC] text-[#633D2F]': selectedPenghuni?.status === 'AKAN HABIS',
                                'bg-[#6EFFA8] text-[#064E3B]': selectedPenghuni?.status === 'AKTIF',
                                'bg-[#C4C4C4] text-[#333333]': selectedPenghuni?.status === 'KELUAR',
                                'bg-neutral-100 text-neutral-600': !['AKTIF', 'AKAN HABIS', 'KELUAR'].includes(selectedPenghuni?.status),
                            }"
                            x-text="selectedPenghuni?.status || '—'"
                        ></div>
                    </div>

                    {{-- 2. NAMA & NIK --}}
                    <div class="grid grid-cols-1 gap-3 border-b border-neutral-200 px-2 py-2 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NAMA</p>
                            <p class="mt-1 font-sans text-sm font-semibold text-black" x-text="selectedPenghuni?.nama || '—'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NIK</p>
                            <p class="mt-1 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedPenghuni?.nik || '—'"></p>
                        </div>
                    </div>

                    {{-- 3. UNIT & KELAS --}}
                    <div class="border-b border-neutral-200 px-2 py-2">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">UNIT &amp; KELAS</p>
                        <p
                            class="mt-1 font-sans text-sm font-semibold text-black"
                            x-text="[selectedPenghuni?.unit, selectedPenghuni?.kelas].map(v => (v || '').trim()).filter(v => v && v !== '—' && v !== '-').join(' · ') || '—'"
                        ></p>
                    </div>

                    {{-- 4. NOMOR WHATSAPP & PEKERJAAN / KAMPUS --}}
                    <div class="grid grid-cols-1 gap-3 border-b border-neutral-200 px-2 py-2 sm:grid-cols-2 sm:gap-6">
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">NOMOR WHATSAPP</p>
                            <p class="mt-1 font-sans text-sm font-semibold tabular-nums text-black" x-text="selectedPenghuni?.kontak || '—'"></p>
                        </div>
                        <div>
                            <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">PEKERJAAN / KAMPUS</p>
                            <p class="mt-1 font-sans text-sm font-semibold text-black" x-text="selectedPenghuni?.pekerjaan || '—'"></p>
                        </div>
                    </div>

                    {{-- 5. FOTO KTP --}}
                    <div class="px-2 pb-1 pt-2.5">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">FOTO KTP</p>

                        <template x-if="selectedPenghuni?.foto">
                            <div class="mt-2 flex w-full flex-col items-center justify-center gap-2 overflow-hidden rounded-2xl border border-neutral-200 bg-neutral-50 px-4 py-3">
                                <img
                                    :src="selectedPenghuni.foto"
                                    :alt="'Foto KTP ' + (selectedPenghuni?.nama || 'penghuni')"
                                    class="max-h-40 w-auto rounded-lg object-contain"
                                >
                                <a
                                    :href="selectedPenghuni.foto"
                                    target="_blank"
                                    rel="noopener"
                                    class="font-sans text-xs font-medium text-black underline underline-offset-2 transition hover:text-neutral-600"
                                >
                                    Lihat ukuran penuh
                                </a>
                            </div>
                        </template>

                        <template x-if="!selectedPenghuni?.foto">
                            <div class="mt-2 flex w-full flex-col items-center justify-center rounded-2xl border border-neutral-200 bg-neutral-50 px-4 py-6 text-center">
                                <p class="font-sans text-sm font-semibold text-black">Foto KTP</p>
                                <p class="mt-0.5 font-sans text-xs font-normal text-neutral-500">
                                    Belum ada foto KTP yang diunggah
                                </p>
                            </div>
                        </template>
                    </div>
                </div>
            </section>
        </div>
    </div>

    @push('modals')
        @php
            $bukaModalTambahPenghuni = session('open_modal') === 'tambah-penghuni'
                || ($errors->any() && old('form_modal') === 'tambah-penghuni');
        @endphp
        <div
            x-data="{
                show: @js($bukaModalTambahPenghuni),
                previewUrl: '',
                previewName: '',
                close() {
                    this.show = false;
                },
                previewFile(event) {
                    const file = event.target.files?.[0];
                    if (!file) {
                        return;
                    }
                    if (this.previewUrl) {
                        URL.revokeObjectURL(this.previewUrl);
                    }
                    this.previewUrl = URL.createObjectURL(file);
                    this.previewName = file.name;
                },
            }"
            x-init="
                $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                if (show) { document.body.classList.add('overflow-hidden'); }
            "
            x-on:open-tambah-penghuni.window="show = true"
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
                aria-labelledby="tambah-penghuni-title"
                class="flex max-h-[90vh] w-full max-w-[680px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
            >
                <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="tambah-penghuni-title" class="font-display text-lg font-semibold text-stone-950">Tambah Penghuni</h2>
                        <p class="mt-0.5 text-xs text-neutral-500">Isi biodata penghuni kos baru.</p>
                    </div>
                    <button
                        type="button"
                        @click="close()"
                        aria-label="Tutup modal tambah penghuni"
                        class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </header>

                <form action="{{ route('penghuni.store') }}" method="POST" enctype="multipart/form-data" class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    <input type="hidden" name="form_modal" value="tambah-penghuni">

                    <div class="min-h-0 flex-1 space-y-3 overflow-y-auto px-5 py-4 sm:px-6">
                        @if($bukaModalTambahPenghuni && $errors->any())
                            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                                <ul class="list-inside list-disc space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div>
                            <label for="tambah_nama" class="mb-1.5 block text-xs font-medium text-stone-800">Nama</label>
                            <input id="tambah_nama" type="text" name="nama" value="{{ old('form_modal') === 'tambah-penghuni' ? old('nama') : '' }}" placeholder="Isi nama penyewa" required
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @error('nama')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="tambah_nik" class="mb-1.5 block text-xs font-medium text-stone-800">NIK</label>
                            <input id="tambah_nik" type="text" name="nik" value="{{ old('form_modal') === 'tambah-penghuni' ? old('nik') : '' }}" placeholder="Masukkan NIK" required
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @error('nik')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div>
                            <label for="tambah_kontak_darurat" class="mb-1.5 block text-xs font-medium text-stone-800">Kontak darurat</label>
                            <input id="tambah_kontak_darurat" type="text" name="kontak_darurat" value="{{ old('form_modal') === 'tambah-penghuni' ? old('kontak_darurat') : '' }}" placeholder="Nama & nomor kontak darurat"
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @error('kontak_darurat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
                            <div>
                                <label for="tambah_kontak" class="mb-1.5 block text-xs font-medium text-stone-800">No WhatsApp</label>
                                <input id="tambah_kontak" type="text" name="kontak" value="{{ old('form_modal') === 'tambah-penghuni' ? old('kontak') : '' }}" placeholder="Masukkan nomor whatsapp" required
                                       class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                                @error('kontak')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="tambah_pekerjaan" class="mb-1.5 block text-xs font-medium text-stone-800">Pekerjaan/Kampus</label>
                                <input id="tambah_pekerjaan" type="text" name="pekerjaan" value="{{ old('form_modal') === 'tambah-penghuni' ? old('pekerjaan') : '' }}" placeholder="Pekerjaan/nama kampus"
                                       class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                                @error('pekerjaan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
                            <div>
                                <label for="tambah_alamat" class="mb-1.5 block text-xs font-medium text-stone-800">Alamat <span class="font-normal text-neutral-500">(opsional)</span></label>
                                <textarea id="tambah_alamat" name="alamat" rows="2" placeholder="Masukkan alamat penghuni"
                                          class="w-full rounded-2xl border border-neutral-300 bg-white px-5 py-3 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">{{ old('form_modal') === 'tambah-penghuni' ? old('alamat') : '' }}</textarea>
                                @error('alamat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="tambah_user_id" class="mb-1.5 block text-xs font-medium text-stone-800">Hubungkan Akun <span class="font-normal text-neutral-500">(opsional)</span></label>
                                <select id="tambah_user_id" name="user_id" class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-800 outline-none transition focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                                    <option value="">Belum dihubungkan</option>
                                    @foreach($akunTersedia as $akun)
                                        <option value="{{ $akun->id }}" @selected(old('form_modal') === 'tambah-penghuni' && old('user_id') == $akun->id)>{{ $akun->nama }} ({{ $akun->email }})</option>
                                    @endforeach
                                </select>
                                @error('user_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div class="pb-1 pt-1">
                            <label for="tambah_foto_ktp" class="mb-2 block text-center text-sm font-semibold text-stone-900">Upload Foto KTP</label>
                            <input x-ref="ktpFile" id="tambah_foto_ktp" type="file" name="foto_ktp" accept=".jpg,.jpeg,.png" class="sr-only" @change="previewFile($event)">
                            @error('foto_ktp')<p class="mb-2 text-center text-xs text-red-600">{{ $message }}</p>@enderror

                            <div
                                role="button"
                                tabindex="0"
                                aria-label="Pilih atau ganti foto KTP"
                                @click="$refs.ktpFile.click()"
                                @keydown.enter.prevent="$refs.ktpFile.click()"
                                @keydown.space.prevent="$refs.ktpFile.click()"
                                class="relative flex h-40 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border border-neutral-200 bg-[#F7F7F7] px-4 text-center transition hover:border-neutral-300 focus:outline-none focus:ring-2 focus:ring-neutral-300 sm:h-44"
                            >
                                <template x-if="previewUrl">
                                    <img :src="previewUrl" :alt="'Preview ' + previewName" class="absolute inset-0 h-full w-full object-contain p-3">
                                </template>
                                <div class="relative z-10 rounded-lg bg-white/85 px-3 py-1.5" :class="previewUrl ? 'mt-auto mb-2' : ''">
                                    <p class="text-xs font-semibold text-stone-900" x-text="previewName || 'Foto KTP'"></p>
                                </div>
                                <a
                                    x-show="previewUrl"
                                    x-cloak
                                    :href="previewUrl"
                                    :download="previewName"
                                    target="_blank"
                                    rel="noopener"
                                    @click.stop
                                    @keydown.stop
                                    class="relative z-10 rounded bg-white/90 px-2 py-1 text-xs text-stone-900 underline underline-offset-2 hover:text-neutral-600"
                                >Lihat ukuran penuh</a>
                                <p x-show="!previewUrl" class="relative z-10 mt-1 text-xs text-neutral-500">Klik untuk memilih foto · JPG/PNG, maks. 2 MB</p>
                            </div>
                        </div>
                    </div>

                    <footer class="flex shrink-0 justify-end gap-3 border-t border-neutral-200 bg-white px-5 py-4 sm:px-6">
                        <button type="button" @click="close()" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 bg-white px-5 text-sm font-medium text-stone-800 shadow-sm transition hover:bg-neutral-50">
                            Batalkan
                        </button>
                        <button type="submit" class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white shadow-md transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-neutral-400 focus:ring-offset-2">
                            Tambah
                        </button>
                    </footer>
                </form>
            </section>
        </div>

        @php
            $bukaModalEditPenghuni = session('open_modal') === 'edit-penghuni'
                || ($errors->any() && old('form_modal') === 'edit-penghuni');
            $editPenghuniInitial = $editPenghuniFallback ?? [
                'id' => null,
                'update_url' => '',
                'nama' => '',
                'nik' => '',
                'kontak_darurat' => '',
                'kontak' => '',
                'pekerjaan' => '',
                'alamat' => '',
                'user_id' => '',
                'akun_nama' => '',
                'akun_email' => '',
                'foto' => '',
                'has_penyewaan' => false,
            ];
            $matchedEditItem = !empty($editPenghuniInitial['id'])
                ? $penghuni->getCollection()->firstWhere('id', (int) $editPenghuniInitial['id'])
                : null;
            $editPenghuniInitial['has_penyewaan'] = $matchedEditItem
                ? ($matchedEditItem->penyewaanAktif !== null || $matchedEditItem->penyewaanTerbaru !== null)
                : (bool) ($editPenghuniInitial['has_penyewaan'] ?? false);

            if ($bukaModalEditPenghuni && old('form_modal') === 'edit-penghuni') {
                $editPenghuniInitial['nama'] = old('nama', $editPenghuniInitial['nama']);
                $editPenghuniInitial['nik'] = old('nik', $editPenghuniInitial['nik']);
                $editPenghuniInitial['kontak_darurat'] = old('kontak_darurat', $editPenghuniInitial['kontak_darurat']);
                $editPenghuniInitial['kontak'] = old('kontak', $editPenghuniInitial['kontak']);
                $editPenghuniInitial['pekerjaan'] = old('pekerjaan', $editPenghuniInitial['pekerjaan']);
                $editPenghuniInitial['alamat'] = old('alamat', $editPenghuniInitial['alamat']);
            }
        @endphp
        <div
            x-data="{
                show: @js($bukaModalEditPenghuni),
                editPenghuni: @js($editPenghuniInitial),
                previewUrl: '',
                previewName: '',
                openEdit(data) {
                    if (this.previewUrl) {
                        URL.revokeObjectURL(this.previewUrl);
                    }
                    this.previewUrl = '';
                    this.previewName = '';
                    if (this.$refs.editKtpFile) {
                        this.$refs.editKtpFile.value = '';
                    }
                    this.editPenghuni = {
                        ...data,
                        user_id: data.user_id ? String(data.user_id) : '',
                        has_penyewaan: Boolean(data.has_penyewaan),
                    };
                    this.show = true;
                },
                close() {
                    this.show = false;
                },
                previewFile(event) {
                    const file = event.target.files?.[0];
                    if (!file) {
                        return;
                    }
                    if (this.previewUrl) {
                        URL.revokeObjectURL(this.previewUrl);
                    }
                    this.previewUrl = URL.createObjectURL(file);
                    this.previewName = file.name;
                },
            }"
            x-init="
                $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                if (show) { document.body.classList.add('overflow-hidden'); }
            "
            x-on:open-edit-penghuni.window="openEdit($event.detail)"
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
                aria-labelledby="edit-penghuni-title"
                class="flex max-h-[90vh] w-full max-w-[680px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
            >
                <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="edit-penghuni-title" class="font-display text-lg font-semibold text-stone-950">Edit Penghuni</h2>
                        <p class="mt-0.5 text-xs text-neutral-500">Perbarui biodata penghuni kos.</p>
                    </div>
                    <button
                        type="button"
                        @click="close()"
                        aria-label="Tutup modal edit penghuni"
                        class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </header>

                <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                    {{-- Form Utama: Update Biodata Penghuni (penghuni.update) --}}
                    <form id="form-edit-penghuni" :action="editPenghuni.update_url" method="POST" enctype="multipart/form-data" class="space-y-3">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_modal" value="edit-penghuni">
                        <input type="hidden" name="edit_penghuni_id" :value="editPenghuni.id">

                        @if($bukaModalEditPenghuni && $errors->any())
                            <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                                <ul class="list-inside list-disc space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div>
                            <label for="edit_nama" class="mb-1.5 block text-xs font-medium text-stone-800">Nama</label>
                            <input id="edit_nama" type="text" name="nama" x-model="editPenghuni.nama" placeholder="Isi nama penyewa" required
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @if($bukaModalEditPenghuni)
                                @error('nama')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label for="edit_nik" class="mb-1.5 block text-xs font-medium text-stone-800">NIK</label>
                            <input id="edit_nik" type="text" name="nik" x-model="editPenghuni.nik" placeholder="Masukkan NIK" required
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @if($bukaModalEditPenghuni)
                                @error('nik')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div>
                            <label for="edit_kontak_darurat" class="mb-1.5 block text-xs font-medium text-stone-800">Kontak darurat</label>
                            <input id="edit_kontak_darurat" type="text" name="kontak_darurat" x-model="editPenghuni.kontak_darurat" placeholder="Nama & nomor kontak darurat"
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @if($bukaModalEditPenghuni)
                                @error('kontak_darurat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
                            <div>
                                <label for="edit_kontak" class="mb-1.5 block text-xs font-medium text-stone-800">No WhatsApp</label>
                                <input id="edit_kontak" type="text" name="kontak" x-model="editPenghuni.kontak" placeholder="Masukkan nomor whatsapp" required
                                       class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                                @if($bukaModalEditPenghuni)
                                    @error('kontak')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                @endif
                            </div>
                            <div>
                                <label for="edit_pekerjaan" class="mb-1.5 block text-xs font-medium text-stone-800">Pekerjaan/Kampus</label>
                                <input id="edit_pekerjaan" type="text" name="pekerjaan" x-model="editPenghuni.pekerjaan" placeholder="Pekerjaan/nama kampus"
                                       class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                                @if($bukaModalEditPenghuni)
                                    @error('pekerjaan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="edit_alamat" class="mb-1.5 block text-xs font-medium text-stone-800">Alamat <span class="font-normal text-neutral-500">(opsional)</span></label>
                            <textarea id="edit_alamat" name="alamat" rows="2" x-model="editPenghuni.alamat" placeholder="Masukkan alamat penghuni"
                                      class="w-full rounded-2xl border border-neutral-300 bg-white px-5 py-3 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200"></textarea>
                            @if($bukaModalEditPenghuni)
                                @error('alamat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif
                        </div>

                        <div class="pb-1 pt-1">
                            <label for="edit_foto_ktp" class="mb-2 block text-center text-sm font-semibold text-stone-900">Upload Foto KTP</label>
                            <input x-ref="editKtpFile" id="edit_foto_ktp" type="file" name="foto_ktp" accept=".jpg,.jpeg,.png" class="sr-only" @change="previewFile($event)">
                            @if($bukaModalEditPenghuni)
                                @error('foto_ktp')<p class="mb-2 text-center text-xs text-red-600">{{ $message }}</p>@enderror
                            @endif

                            <div
                                role="button"
                                tabindex="0"
                                aria-label="Pilih atau ganti foto KTP"
                                @click="$refs.editKtpFile.click()"
                                @keydown.enter.prevent="$refs.editKtpFile.click()"
                                @keydown.space.prevent="$refs.editKtpFile.click()"
                                class="relative flex h-40 cursor-pointer flex-col items-center justify-center overflow-hidden rounded-2xl border border-neutral-200 bg-[#F7F7F7] px-4 text-center transition hover:border-neutral-300 focus:outline-none focus:ring-2 focus:ring-neutral-300 sm:h-44"
                            >
                                <template x-if="previewUrl || editPenghuni.foto">
                                    <img :src="previewUrl || editPenghuni.foto" :alt="'Preview Foto KTP ' + (editPenghuni.nama || 'penghuni')" class="absolute inset-0 h-full w-full object-contain p-3">
                                </template>
                                <div class="relative z-10 rounded-lg bg-white/85 px-3 py-1.5" :class="(previewUrl || editPenghuni.foto) ? 'mt-auto mb-1.5' : ''">
                                    <p class="text-xs font-semibold text-stone-900" x-text="previewName || (editPenghuni.foto ? 'Foto KTP saat ini tersimpan' : 'Foto KTP')"></p>
                                </div>
                                <a
                                    x-show="previewUrl || editPenghuni.foto"
                                    x-cloak
                                    :href="previewUrl || editPenghuni.foto"
                                    target="_blank"
                                    rel="noopener"
                                    @click.stop
                                    @keydown.stop
                                    class="relative z-10 mb-1.5 rounded bg-white/90 px-2 py-0.5 text-xs text-stone-900 underline underline-offset-2 hover:text-neutral-600"
                                >Lihat ukuran penuh</a>
                                <p x-show="!previewUrl && !editPenghuni.foto" class="relative z-10 mt-1 text-xs text-neutral-500">Klik untuk memilih foto · JPG/PNG, maks. 2 MB</p>
                            </div>
                            <p class="mt-1.5 text-center text-xs text-neutral-500">
                                Unggah ulang bersifat opsional — membiarkan kosong tidak akan menghapus foto KTP lama.
                            </p>
                        </div>
                    </form>

                    {{-- Pengaitan Akun Penyewa (UC-13) — Sibling Forms DI LUAR <form id="form-edit-penghuni"> --}}
                    <div class="rounded-2xl border border-neutral-200 bg-neutral-50 p-4">
                        <p class="font-sans text-xs font-semibold uppercase tracking-wide text-neutral-500">Pengaitan Akun Penyewa</p>

                        {{-- Form Sibling 1: Lepas Akun (HANYA tampil saat sudah punya akun terhubung) --}}
                        <form
                            x-show="Boolean(editPenghuni.akun_email)"
                            x-cloak
                            :action="'{{ route('penghuni.lepas-akun', ['penghuni' => '__PENGHUNI__']) }}'.replace('__PENGHUNI__', editPenghuni.id ?? '')"
                            method="POST"
                            onsubmit="return confirm('Lepas tautan akun dari penghuni ini?')"
                            class="mt-2.5 flex flex-wrap items-center justify-between gap-3"
                        >
                            @csrf
                            @method('DELETE')
                            <div class="min-w-0">
                                <p class="truncate font-sans text-sm font-semibold text-stone-900" x-text="editPenghuni.akun_nama || 'Akun Penyewa'"></p>
                                <p class="truncate font-sans text-xs text-neutral-500" x-text="editPenghuni.akun_email"></p>
                            </div>
                            <button
                                type="submit"
                                class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center rounded-full border border-neutral-300 bg-white px-4 font-sans text-xs font-semibold text-stone-700 transition hover:bg-neutral-100"
                            >
                                Lepas akun
                            </button>
                        </form>

                        {{-- Form Sibling 2: Hubungkan Akun (HANYA tampil saat belum punya akun terhubung) --}}
                        <div x-show="!editPenghuni.akun_email" x-cloak class="mt-2.5">
                            @if($akunTersedia->isNotEmpty())
                                <form
                                    :action="'{{ route('penghuni.hubungkan-akun', ['penghuni' => '__PENGHUNI__']) }}'.replace('__PENGHUNI__', editPenghuni.id ?? '')"
                                    method="POST"
                                    class="flex flex-col gap-2.5 sm:flex-row sm:items-center"
                                >
                                    @csrf
                                    <select
                                        name="user_id"
                                        required
                                        class="h-10 min-w-0 flex-1 rounded-full border border-neutral-300 bg-white px-4 font-sans text-sm text-stone-800 outline-none transition focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200"
                                    >
                                        <option value="">Pilih akun penyewa</option>
                                        @foreach($akunTersedia as $akun)
                                            <option value="{{ $akun->id }}">{{ $akun->nama }} ({{ $akun->email }})</option>
                                        @endforeach
                                    </select>
                                    <button
                                        type="submit"
                                        class="inline-flex h-10 shrink-0 cursor-pointer items-center justify-center rounded-full bg-black px-5 font-sans text-xs font-semibold text-white transition hover:bg-neutral-800"
                                    >
                                        Hubungkan akun
                                    </button>
                                </form>
                            @else
                                <p class="font-sans text-xs text-neutral-500">
                                    Belum ada akun penyewa baru yang tersedia untuk dihubungkan.
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Footer — DI LUAR <form id="form-edit-penghuni"> --}}
                <footer class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-neutral-200 bg-white px-5 py-4 sm:px-6">
                    <div>
                        {{-- Form Sibling 3: Hapus Penghuni (DELETE penghuni.destroy) --}}
                        <template x-if="!editPenghuni.has_penyewaan">
                            <form
                                :action="'{{ route('penghuni.destroy', ['penghuni' => '__PENGHUNI__']) }}'.replace('__PENGHUNI__', editPenghuni.id ?? '')"
                                method="POST"
                                onsubmit="return confirm('Hapus data penghuni ini secara permanen?')"
                            >
                                @csrf
                                @method('DELETE')
                                <button
                                    type="submit"
                                    class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-rose-200 bg-white px-4 font-sans text-sm font-medium text-rose-600 transition hover:bg-rose-50"
                                >
                                    Hapus
                                </button>
                            </form>
                        </template>
                        <template x-if="editPenghuni.has_penyewaan">
                            <button
                                type="button"
                                disabled
                                title="Penghuni tidak bisa dihapus karena memiliki riwayat penyewaan"
                                class="inline-flex h-10 cursor-not-allowed items-center justify-center rounded-full border border-neutral-200 bg-neutral-100 px-4 font-sans text-sm font-medium text-neutral-400"
                            >
                                Hapus
                            </button>
                        </template>
                    </div>

                    <div class="flex items-center gap-3">
                        <button type="button" @click="close()" class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 bg-white px-5 text-sm font-medium text-stone-800 shadow-sm transition hover:bg-neutral-50">
                            Batalkan
                        </button>
                        <button type="submit" form="form-edit-penghuni" class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white shadow-md transition hover:opacity-90 focus:outline-none focus:ring-2 focus:ring-neutral-400 focus:ring-offset-2">
                            Simpan Perubahan
                        </button>
                    </div>
                </footer>
            </section>
        </div>
    @endpush
@endsection