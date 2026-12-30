@extends('layouts.app')

@section('title', 'Kamar & Kelas')

@section('content')
    @php
        $jumlahKamarNonaktif = max(0, (int) $totalKamar - (int) $jumlahKamarTersedia - (int) $jumlahKamarTerisi);

        $deskripsiTotalKamar = $jumlahKamarNonaktif > 0
            ? "Seluruh kamar terdaftar ({$jumlahKamarNonaktif} nonaktif)"
            : 'Seluruh kamar terdaftar';

        $deskripsiKelas = $totalKelas > 0
            ? "{$jumlahKelasNonAc} Non-AC dan {$jumlahKelasAc} AC"
            : 'Belum ada kelas terdaftar';

        $kartuRingkasan = [
            [
                'label' => 'TOTAL KAMAR',
                'nilai' => $totalKamar,
                'deskripsi' => $deskripsiTotalKamar,
            ],
            [
                'label' => 'KELAS KAMAR',
                'nilai' => $totalKelas,
                'deskripsi' => $deskripsiKelas,
            ],
            [
                'label' => 'KAMAR TERSEDIA',
                'nilai' => $jumlahKamarTersedia,
                'deskripsi' => 'Kamar siap disewakan',
            ],
            [
                'label' => 'KAMAR TERISI',
                'nilai' => $jumlahKamarTerisi,
                'deskripsi' => 'Kamar sedang ditempati',
            ],
        ];

        $bisaTambahKelas = \Illuminate\Support\Facades\Route::has('admin.kelas-kamar.store');
        $bisaEditKelas = \Illuminate\Support\Facades\Route::has('admin.kelas-kamar.update');
    @endphp

    <div class="space-y-6">
        {{-- Header Halaman --}}
        <header>
            <h1 class="font-display text-2xl font-medium tracking-tight text-stone-950 sm:text-3xl">
                Manajemen Kamar &amp; Kelas
            </h1>
            <p class="mt-1.5 text-sm text-neutral-500">
                Kelola tipe kamar, kapasitas fasilitas, ketersediaan, dan harga sewa kos
            </p>
        </header>

        {{-- 4 Kartu Ringkasan KPI --}}
        <section aria-label="Ringkasan kamar dan kelas" class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4 xl:gap-5">
            @foreach($kartuRingkasan as $kartu)
                <article class="flex min-h-[128px] flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-4 sm:p-5">
                    <div>
                        <h2 class="text-xs font-semibold tracking-wide text-neutral-500">{{ $kartu['label'] }}</h2>
                        <p class="mt-2.5 font-display text-2xl font-semibold text-stone-950">{{ $kartu['nilai'] }}</p>
                    </div>
                    <p class="mt-3 text-xs text-neutral-500">{{ $kartu['deskripsi'] }}</p>
                </article>
            @endforeach
        </section>

        {{-- Seksi Tipe Kelas & Kamar --}}
        <section aria-labelledby="tipe-kelas-heading" class="space-y-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h2 id="tipe-kelas-heading" class="font-display text-lg font-semibold text-stone-950 sm:text-xl">
                        Tipe Kelas &amp; Kamar
                    </h2>
                    <p class="mt-0.5 text-xs text-neutral-500">
                        Rincian spesifikasi dan fasilitas tiap kelas
                    </p>
                </div>

                @if($bisaTambahKelas)
                    <button
                        type="button"
                        @click="$dispatch('open-tambah-kelas')"
                        class="inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 self-start rounded-full border border-neutral-300 bg-white px-4 text-sm font-medium text-stone-800 shadow-xs transition hover:bg-neutral-50 sm:self-auto"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                        Tambah Kelas
                    </button>
                @endif
            </div>

            @if($kelasKamar->isEmpty())
                <div class="rounded-2xl border border-dashed border-neutral-300 bg-white p-8 text-center">
                    <p class="font-medium text-stone-800">Belum ada kelas kamar terdaftar</p>
                    <p class="mt-1 text-sm text-neutral-500">Tambahkan kelas kamar terlebih dahulu sebelum mendaftarkan unit kamar.</p>
                </div>
            @else
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3 xl:gap-5">
                    @foreach($kelasKamar as $itemKelas)
                        @php
                            $totalUnitKelas = (int) $itemKelas->kamar_count;
                            $terisiKelas = (int) $itemKelas->kamar_terisi_count;
                            $persenRaw = $totalUnitKelas > 0 ? round(($terisiKelas / $totalUnitKelas) * 100, 1) : 0.0;
                            $persenLabel = fmod($persenRaw, 1.0) == 0.0
                                ? (string) (int) $persenRaw
                                : number_format($persenRaw, 1, ',', '.');

                            $warnaProgress = match (true) {
                                $totalUnitKelas === 0 => 'bg-neutral-300',
                                $persenRaw >= 75 => 'bg-lime-500',
                                $persenRaw > 50 => 'bg-amber-400',
                                default => 'bg-red-600',
                            };

                            $rawFasilitasKelas = array_values(array_filter(array_map(
                                'trim',
                                preg_split('/[\r\n,;]+/', (string) ($itemKelas->fasilitas_umum ?? '')) ?: []
                            )));

                            $chips = [];
                            $seenChips = [];
                            $tambahChip = static function (string $label) use (&$chips, &$seenChips): void {
                                $bersih = trim($label);
                                if ($bersih === '') {
                                    return;
                                }
                                $kunci = mb_strtolower($bersih);
                                if (! isset($seenChips[$kunci])) {
                                    $seenChips[$kunci] = true;
                                    $chips[] = $bersih;
                                }
                            };

                            if (! empty($itemKelas->ukuran)) {
                                $tambahChip((string) $itemKelas->ukuran);
                            }

                            foreach ($rawFasilitasKelas as $fasItem) {
                                $tambahChip($fasItem);
                            }
                        @endphp

                        <article class="flex flex-col justify-between rounded-2xl border border-neutral-200 bg-white p-5">
                            <div>
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-2">
                                        <h3 class="truncate text-xs font-medium text-stone-700">
                                            {{ $itemKelas->nama }}
                                        </h3>
                                        @if(! $itemKelas->aktif)
                                            <span class="inline-flex shrink-0 rounded-full bg-neutral-200 px-2 py-0.5 text-[10px] font-bold uppercase text-neutral-600">
                                                NONAKTIF
                                            </span>
                                        @endif
                                    </div>

                                    @if($bisaEditKelas)
                                        <button
                                            type="button"
                                            aria-label="Edit kelas {{ $itemKelas->nama }}"
                                            title="Edit kelas {{ $itemKelas->nama }}"
                                            data-id="{{ $itemKelas->id }}"
                                            data-update-url="{{ route('admin.kelas-kamar.update', $itemKelas) }}"
                                            data-nama="{{ $itemKelas->nama }}"
                                            data-ukuran="{{ $itemKelas->ukuran ?? '' }}"
                                            data-harga="{{ (int) round((float) $itemKelas->harga_kamar) }}"
                                            data-fasilitas="{{ $itemKelas->fasilitas_umum ?? '' }}"
                                            data-aktif="{{ $itemKelas->aktif ? '1' : '0' }}"
                                            data-ada-sewa-aktif="{{ $terisiKelas > 0 ? '1' : '0' }}"
                                            @click="$dispatch('open-edit-kelas', {
                                                id: Number($el.dataset.id),
                                                update_url: $el.dataset.updateUrl,
                                                nama: $el.dataset.nama,
                                                ukuran: $el.dataset.ukuran,
                                                harga_kamar: $el.dataset.harga,
                                                fasilitas_umum: $el.dataset.fasilitas,
                                                aktif: $el.dataset.aktif,
                                                ada_sewa_aktif: $el.dataset.adaSewaAktif === '1',
                                            })"
                                            class="btn-aisya-dark flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-white transition hover:opacity-90"
                                        >
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="m13.5 3.8 2.7 2.7a1.3 1.3 0 0 1 0 1.8l-8.4 8.4-3.7.9.9-3.7 8.4-8.4a1.3 1.3 0 0 1 1.8 0Z"
                                                    stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        </button>
                                    @endif
                                </div>

                                <p class="mt-3 flex items-baseline gap-0.5">
                                    <span class="font-display text-2xl font-semibold text-stone-950">
                                        Rp{{ number_format($itemKelas->harga_kamar, 0, ',', '.') }}
                                    </span>
                                    <span class="font-display text-lg font-normal text-black/60">/bulan</span>
                                </p>

                                <div class="mt-4">
                                    <div class="flex items-center justify-between gap-2 text-xs">
                                        <span class="text-neutral-500">Okupansi</span>
                                        <span class="font-semibold text-stone-950">
                                            {{ $terisiKelas }}/{{ $totalUnitKelas }} Terisi ({{ $persenLabel }}%)
                                        </span>
                                    </div>
                                    <div class="relative mt-2 h-2 w-full overflow-hidden rounded-full bg-neutral-200">
                                        <div
                                            class="absolute inset-y-0 left-0 rounded-full transition-all {{ $warnaProgress }}"
                                            style="width: {{ min(100, max(0, $persenRaw)) }}%"
                                        ></div>
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 flex flex-wrap items-center gap-1.5">
                                @forelse($chips as $chip)
                                    <span class="inline-flex items-center rounded-full border border-black/10 bg-stone-50 px-2.5 py-1 text-xs text-neutral-600">
                                        {{ $chip }}
                                    </span>
                                @empty
                                    <span class="text-xs text-neutral-400">Spesifikasi belum diatur</span>
                                @endforelse
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Seksi Tabel Manajemen Kamar --}}
        <section class="rounded-2xl border border-neutral-200 bg-white p-5">
            <div class="mb-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-semibold text-stone-950 sm:text-xl">Manajemen Kamar</h2>
                    <p class="mt-0.5 text-xs text-neutral-500">Kelola kamar, kelas, fasilitas, dan status ketersediaan</p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <form method="GET" action="{{ route('admin.kamar.index') }}" class="flex flex-wrap items-center gap-2">
                        <div class="relative w-full sm:w-64">
                            <label for="q" class="sr-only">Cari kode kamar atau fasilitas</label>
                            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-neutral-400" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                <circle cx="8.7" cy="8.7" r="5.7" stroke="currentColor" stroke-width="1.5" />
                                <path d="m13 13 4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" />
                            </svg>
                            <input
                                id="q"
                                name="q"
                                type="search"
                                value="{{ $search }}"
                                placeholder="Cari kode kamar atau fasilitas"
                                class="h-9 w-full rounded-full border border-black/20 bg-white pl-9 pr-3.5 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                            >
                        </div>

                        <label id="status-kamar-label" class="sr-only">Filter status kamar</label>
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
                                aria-labelledby="status-kamar-label"
                                aria-controls="status-kamar-options"
                                :aria-expanded="open.toString()"
                                @click="open = !open"
                                @keydown.arrow-down.prevent="open = true; $nextTick(() => $refs.optionSemua.focus())"
                                @keydown.arrow-up.prevent="open = true; $nextTick(() => $refs.optionNonaktif.focus())"
                                class="box-border flex h-9 w-full items-center justify-between gap-2 whitespace-nowrap rounded-full border border-neutral-400 bg-white py-1.5 pl-3.5 pr-3 text-left text-sm font-normal text-stone-800 outline-none transition focus:ring-2 focus:ring-neutral-200"
                            >
                                <span
                                    x-text="({ semua: 'Semua', tersedia: 'Tersedia', tersewa: 'Tersewa', nonaktif: 'Nonaktif' })[value]"
                                    class="min-w-0 flex-1 truncate"
                                ></span>
                                <svg
                                    class="h-4 w-4 shrink-0 text-neutral-600 transition-transform"
                                    :class="open ? 'rotate-180' : ''"
                                    viewBox="0 0 20 20"
                                    fill="none"
                                    aria-hidden="true"
                                >
                                    <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>

                            <ul
                                id="status-kamar-options"
                                x-cloak
                                x-show="open"
                                x-transition
                                role="listbox"
                                aria-labelledby="status-kamar-label"
                                @keydown.escape.stop.prevent="open = false; $refs.statusTrigger.focus()"
                                class="absolute left-0 top-full z-50 mt-2 w-full overflow-hidden rounded-xl border border-neutral-300 bg-white p-1 shadow-md"
                            >
                                <li role="presentation">
                                    <button
                                        x-ref="optionSemua"
                                        type="button"
                                        role="option"
                                        :aria-selected="value === 'semua'"
                                        @keydown.arrow-down.prevent="$refs.optionTersedia.focus()"
                                        @keydown.arrow-up.prevent="$refs.optionNonaktif.focus()"
                                        @click="value = 'semua'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'semua' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white"
                                    >
                                        Semua
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button
                                        x-ref="optionTersedia"
                                        type="button"
                                        role="option"
                                        :aria-selected="value === 'tersedia'"
                                        @keydown.arrow-down.prevent="$refs.optionTersewa.focus()"
                                        @keydown.arrow-up.prevent="$refs.optionSemua.focus()"
                                        @click="value = 'tersedia'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'tersedia' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white"
                                    >
                                        Tersedia
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button
                                        x-ref="optionTersewa"
                                        type="button"
                                        role="option"
                                        :aria-selected="value === 'tersewa'"
                                        @keydown.arrow-down.prevent="$refs.optionNonaktif.focus()"
                                        @keydown.arrow-up.prevent="$refs.optionTersedia.focus()"
                                        @click="value = 'tersewa'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'tersewa' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white"
                                    >
                                        Tersewa
                                    </button>
                                </li>
                                <li role="presentation">
                                    <button
                                        x-ref="optionNonaktif"
                                        type="button"
                                        role="option"
                                        :aria-selected="value === 'nonaktif'"
                                        @keydown.arrow-down.prevent="$refs.optionSemua.focus()"
                                        @keydown.arrow-up.prevent="$refs.optionTersewa.focus()"
                                        @click="value = 'nonaktif'; open = false; $nextTick(() => $el.closest('form').requestSubmit())"
                                        :class="value === 'nonaktif' ? 'bg-neutral-200 font-semibold' : ''"
                                        class="w-full cursor-pointer rounded-lg px-3 py-2 text-left text-sm text-black outline-none transition hover:bg-black hover:text-white focus:bg-black focus:text-white"
                                    >
                                        Nonaktif
                                    </button>
                                </li>
                            </ul>
                        </div>
                        <button type="submit" class="sr-only">Cari kamar</button>
                    </form>

                    <button
                        type="button"
                        @click="$dispatch('open-tambah-kamar')"
                        class="btn-aisya-dark inline-flex h-9 shrink-0 cursor-pointer items-center justify-center gap-1.5 rounded-full border border-black/20 px-4 text-sm font-medium text-white shadow-sm transition hover:opacity-90"
                    >
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                            <path d="M10 4v12M4 10h12" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                        </svg>
                        Tambah Kamar
                    </button>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[740px] border-collapse text-left text-sm">
                    <thead>
                        <tr class="border-y border-neutral-200 text-xs font-semibold tracking-wide text-neutral-500">
                            <th scope="col" class="w-10 px-2 py-3.5 text-center align-middle leading-none">NO</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">UNIT</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">KELAS KAMAR</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">SKEMA LISTRIK</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">FASILITAS</th>
                            <th scope="col" class="px-2.5 py-3.5 align-middle leading-none">STATUS</th>
                            <th scope="col" class="px-2.5 py-3.5 text-right align-middle leading-none">TINDAKAN</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 border-b border-neutral-200 text-stone-950">
                        @forelse($kamar as $index => $unit)
                            @php
                                $statusKetersediaan = $unit->status_ketersediaan;
                                $sedangDisewa = (bool) $unit->penyewaan_aktif_exists;

                                $listFasilitas = array_values(array_filter(array_map(
                                    'trim',
                                    preg_split('/[\r\n,;]+/', (string) ($unit->fasilitas ?? '')) ?: []
                                )));
                                $teksFasilitas = ! empty($listFasilitas) ? implode(' · ', $listFasilitas) : '—';
                            @endphp
                            <tr class="transition hover:bg-neutral-50">
                                <td class="px-2 py-3.5 text-center align-middle font-semibold text-neutral-500">
                                    {{ $kamar->firstItem() + $index }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap font-medium text-stone-950">
                                    {{ $unit->kode }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700">
                                    {{ $unit->kelasKamar->nama ?? '—' }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap text-neutral-700">
                                    {{ $unit->skema_listrik ?: '—' }}
                                </td>
                                <td class="px-2.5 py-3.5 align-middle text-neutral-700">
                                    <p class="max-w-xs truncate" title="{{ $teksFasilitas }}">
                                        {{ $teksFasilitas }}
                                    </p>
                                </td>
                                <td class="px-2.5 py-3.5 align-middle whitespace-nowrap">
                                    @if($statusKetersediaan === 'terisi')
                                        <span class="inline-flex items-center rounded-full bg-rose-100 px-2.5 py-1 text-xs font-bold tracking-wide whitespace-nowrap text-rose-800">
                                            TERSEWA
                                        </span>
                                    @else
                                        <x-status-badge :status="$statusKetersediaan" />
                                    @endif
                                </td>
                                <td class="px-2.5 py-3.5 text-right align-middle">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            aria-label="Edit kamar {{ $unit->kode }}"
                                            title="Edit kamar {{ $unit->kode }}"
                                            data-id="{{ $unit->id }}"
                                            data-update-url="{{ route('admin.kamar.update', $unit) }}"
                                            data-kode="{{ $unit->kode }}"
                                            data-kelas-id="{{ $unit->kelas_id }}"
                                            data-skema-listrik="{{ $unit->skema_listrik ?? '' }}"
                                            data-fasilitas="{{ $unit->fasilitas ?? '' }}"
                                            data-aktif="{{ $unit->aktif ? '1' : '0' }}"
                                            data-sedang-disewa="{{ $sedangDisewa ? '1' : '0' }}"
                                            @click="$dispatch('open-edit-kamar', {
                                                id: Number($el.dataset.id),
                                                update_url: $el.dataset.updateUrl,
                                                kode: $el.dataset.kode,
                                                kelas_id: Number($el.dataset.kelasId),
                                                skema_listrik: $el.dataset.skemaListrik,
                                                fasilitas: $el.dataset.fasilitas,
                                                aktif: $el.dataset.aktif,
                                                sedang_disewa: $el.dataset.sedangDisewa === '1',
                                            })"
                                            class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg bg-black text-white shadow-sm transition hover:bg-neutral-800"
                                        >
                                            <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                <path d="M5 2.8h6l4 4v5.1M11 2.8v4h4M5 2.8v14.4h4.2" stroke="currentColor"
                                                    stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" />
                                                <path d="m10.4 15.9 4.7-4.7a1.4 1.4 0 0 1 2 2l-4.7 4.7-2.7.7.7-2.7Z"
                                                    stroke="currentColor" stroke-width="1.5" stroke-linecap="round"
                                                    stroke-linejoin="round" />
                                            </svg>
                                        </button>

                                        @if($sedangDisewa)
                                            <button
                                                type="button"
                                                disabled
                                                aria-label="Kamar {{ $unit->kode }} sedang disewa"
                                                title="Kamar sedang disewa dan tidak dapat dinonaktifkan"
                                                class="flex h-8 w-8 cursor-not-allowed items-center justify-center rounded-lg bg-neutral-300 text-white/80 shadow-sm"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M10 3.5v5.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                                    <path d="M6.2 5.8a5.8 5.8 0 1 0 7.6 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                                </svg>
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                aria-label="{{ $unit->aktif ? 'Nonaktifkan kamar '.$unit->kode : 'Aktifkan kamar '.$unit->kode }}"
                                                title="{{ $unit->aktif ? 'Nonaktifkan sementara kamar '.$unit->kode : 'Aktifkan kembali kamar '.$unit->kode }}"
                                                data-url="{{ route('admin.kamar.toggle-aktif', $unit) }}"
                                                data-kode="{{ $unit->kode }}"
                                                data-aktif="{{ $unit->aktif ? '1' : '0' }}"
                                                @click="$dispatch('open-toggle-kamar', {
                                                    url: $el.dataset.url,
                                                    kode: $el.dataset.kode,
                                                    aktif: $el.dataset.aktif === '1',
                                                })"
                                                class="flex h-8 w-8 cursor-pointer items-center justify-center rounded-lg text-white shadow-sm transition {{ $unit->aktif ? 'bg-neutral-500 hover:bg-red-600' : 'bg-emerald-600 hover:bg-emerald-700' }}"
                                            >
                                                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                                                    <path d="M10 3.5v5.5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                                    <path d="M6.2 5.8a5.8 5.8 0 1 0 7.6 0" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" />
                                                </svg>
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-14 text-center">
                                    <p class="font-medium text-stone-800">Belum ada data kamar ditemukan</p>
                                    <p class="mt-1 text-sm text-neutral-500">
                                        Coba ubah kata kunci pencarian, filter status, atau tambahkan kamar baru.
                                    </p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="flex flex-col gap-3 pt-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-neutral-500">
                    Menampilkan {{ $kamar->count() }} dari {{ $kamar->total() }} kamar
                </p>
                @if($kamar->hasPages())
                    <nav aria-label="Pagination" class="flex items-center justify-end gap-1">
                        @foreach($kamar->onEachSide(1)->linkCollection() as $tautan)
                            @if($tautan['label'] === '...')
                                <span aria-hidden="true" class="px-1 text-sm text-neutral-400">...</span>
                            @elseif(isset($tautan['page']))
                                @if($tautan['active'])
                                    <span
                                        aria-current="page"
                                        class="inline-flex h-8 min-w-8 items-center justify-center rounded-md bg-black px-2 text-sm font-medium text-white shadow-sm"
                                    >
                                        {{ $tautan['label'] }}
                                    </span>
                                @else
                                    <a
                                        href="{{ $tautan['url'] }}"
                                        class="inline-flex h-8 min-w-8 items-center justify-center rounded-md border border-neutral-200 bg-white px-2 text-sm text-neutral-600 transition hover:bg-neutral-50"
                                    >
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

    @push('modals')
        {{-- 1. Modal Tambah Kamar --}}
        @php
            $bukaModalTambahKamar = session('open_modal') === 'tambah-kamar'
                || ($errors->any() && old('form_modal') === 'tambah-kamar');
            $belumAdaKelas = $kelasKamar->isEmpty();
        @endphp
        <div
            x-data="{
                show: @js($bukaModalTambahKamar),
                close() {
                    this.show = false;
                },
            }"
            x-init="
                $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                if (show) { document.body.classList.add('overflow-hidden'); }
            "
            x-on:open-tambah-kamar.window="show = true"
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
                aria-labelledby="tambah-kamar-title"
                class="flex max-h-[90vh] w-full max-w-[560px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
            >
                <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="tambah-kamar-title" class="font-display text-lg font-semibold text-stone-950">Tambah Kamar</h2>
                        <p class="mt-0.5 text-xs text-neutral-500">Daftarkan unit kamar baru beserta kelas, fasilitas, dan skema listrik.</p>
                    </div>
                    <button
                        type="button"
                        @click="close()"
                        aria-label="Tutup modal tambah kamar"
                        class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </header>

                <form action="{{ route('admin.kamar.store') }}" method="POST" class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    <input type="hidden" name="form_modal" value="tambah-kamar">

                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                        @if($bukaModalTambahKamar && $errors->any())
                            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                <ul class="list-inside list-disc space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        @if($belumAdaKelas)
                            <div role="alert" class="rounded-xl border border-amber-200 bg-amber-50 p-3.5 text-xs leading-relaxed text-amber-800">
                                <p class="font-semibold">Belum ada kelas kamar</p>
                                <p class="mt-1">Tambahkan kelas kamar terlebih dahulu sebelum membuat unit kamar baru.</p>
                            </div>
                        @endif

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="tambah_kode_kamar" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Kode Unit <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="tambah_kode_kamar"
                                    name="kode"
                                    type="text"
                                    maxlength="20"
                                    required
                                    value="{{ old('form_modal') === 'tambah-kamar' ? old('kode') : '' }}"
                                    placeholder="Contoh: K-01"
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                >
                                @if($bukaModalTambahKamar)
                                    @error('kode')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="tambah_status_kamar" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Status Ketersediaan
                                </label>
                                <select
                                    id="tambah_status_kamar"
                                    name="aktif"
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                >
                                    <option value="1" @selected(old('form_modal') !== 'tambah-kamar' || (string) old('aktif', '1') === '1')>
                                        Tersedia (Aktif)
                                    </option>
                                    <option value="0" @selected(old('form_modal') === 'tambah-kamar' && (string) old('aktif') === '0')>
                                        Nonaktif Sementara
                                    </option>
                                </select>
                                @if($bukaModalTambahKamar)
                                    @error('aktif')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="tambah_kelas_id" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                Kelas Kamar <span class="text-red-600">*</span>
                            </label>
                            <select
                                id="tambah_kelas_id"
                                name="kelas_id"
                                required
                                class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                            >
                                <option value="">Pilih kelas kamar</option>
                                @foreach($kelasKamar as $opsiKelas)
                                    <option
                                        value="{{ $opsiKelas->id }}"
                                        @selected(old('form_modal') === 'tambah-kamar' && (string) old('kelas_id') === (string) $opsiKelas->id)
                                    >
                                        {{ $opsiKelas->nama }} · Rp{{ number_format($opsiKelas->harga_kamar, 0, ',', '.') }}/bulan{{ ! $opsiKelas->aktif ? ' (Nonaktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @if($bukaModalTambahKamar)
                                @error('kelas_id')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="tambah_skema_listrik" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                Skema Listrik <span class="font-normal text-neutral-400">(opsional)</span>
                            </label>
                            <input
                                id="tambah_skema_listrik"
                                name="skema_listrik"
                                type="text"
                                maxlength="50"
                                value="{{ old('form_modal') === 'tambah-kamar' ? old('skema_listrik', 'Sesuai unit') : 'Sesuai unit' }}"
                                placeholder="Contoh: Sesuai unit atau Token"
                                class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                            >
                            @if($bukaModalTambahKamar)
                                @error('skema_listrik')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="tambah_fasilitas_kamar" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                Fasilitas Kamar <span class="font-normal text-neutral-400">(opsional)</span>
                            </label>
                            <textarea
                                id="tambah_fasilitas_kamar"
                                name="fasilitas"
                                rows="3"
                                placeholder="Pisahkan dengan koma, contoh: Isian, KM dalam, Kasur, Lemari"
                                class="w-full rounded-2xl border border-neutral-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                            >{{ old('form_modal') === 'tambah-kamar' ? old('fasilitas') : '' }}</textarea>
                            @if($bukaModalTambahKamar)
                                @error('fasilitas')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <footer class="flex shrink-0 flex-col-reverse gap-2.5 border-t border-neutral-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button
                            type="button"
                            @click="close()"
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100"
                        >
                            Batalkan
                        </button>
                        <button
                            type="submit"
                            @disabled($belumAdaKelas)
                            class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            Tambah
                        </button>
                    </footer>
                </form>
            </section>
        </div>

        {{-- 2. Modal Edit Kamar --}}
        @php
            $bukaModalEditKamar = session('open_modal') === 'edit-kamar'
                || ($errors->any() && old('form_modal') === 'edit-kamar');
            $editKamarInitial = $editKamarFallback ?? [
                'id' => null,
                'update_url' => '',
                'kode' => '',
                'kelas_id' => '',
                'skema_listrik' => '',
                'fasilitas' => '',
                'aktif' => '1',
                'sedang_disewa' => false,
            ];
            if ($bukaModalEditKamar && old('form_modal') === 'edit-kamar') {
                $editKamarInitial['kode'] = old('kode', $editKamarInitial['kode']);
                $editKamarInitial['kelas_id'] = old('kelas_id', $editKamarInitial['kelas_id']);
                $editKamarInitial['skema_listrik'] = old('skema_listrik', $editKamarInitial['skema_listrik']);
                $editKamarInitial['fasilitas'] = old('fasilitas', $editKamarInitial['fasilitas']);
                $editKamarInitial['aktif'] = (string) old('aktif', $editKamarInitial['aktif']);
            }
        @endphp
        <div
            x-data="{
                show: @js($bukaModalEditKamar),
                editKamar: @js($editKamarInitial),
                openEdit(data) {
                    this.editKamar = { ...data };
                    this.show = true;
                },
                close() {
                    this.show = false;
                },
            }"
            x-init="
                $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                if (show) { document.body.classList.add('overflow-hidden'); }
            "
            x-on:open-edit-kamar.window="openEdit($event.detail)"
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
                aria-labelledby="edit-kamar-title"
                class="flex max-h-[90vh] w-full max-w-[560px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
            >
                <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="edit-kamar-title" class="font-display text-lg font-semibold text-stone-950">Edit Kamar</h2>
                        <p class="mt-0.5 text-xs text-neutral-500">Perbarui rincian unit, kelas kamar, fasilitas, atau status aktif.</p>
                    </div>
                    <button
                        type="button"
                        @click="close()"
                        aria-label="Tutup modal edit kamar"
                        class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </header>

                <form :action="editKamar.update_url" method="POST" class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    @method('PUT')
                    <input type="hidden" name="form_modal" value="edit-kamar">
                    <input type="hidden" name="edit_kamar_id" :value="editKamar.id">

                    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                        @if($bukaModalEditKamar && $errors->any())
                            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                <ul class="list-inside list-disc space-y-1">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <div x-show="editKamar.sedang_disewa" x-cloak role="status" class="rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-xs leading-relaxed text-sky-900">
                            Kamar ini sedang ditempati penyewaan aktif. Status kamar tetap aktif sampai masa sewa diselesaikan.
                        </div>

                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div>
                                <label for="edit_kode_kamar" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Kode Unit <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="edit_kode_kamar"
                                    name="kode"
                                    type="text"
                                    maxlength="20"
                                    required
                                    x-model="editKamar.kode"
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                >
                                @if($bukaModalEditKamar)
                                    @error('kode')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="edit_status_kamar" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Status Ketersediaan
                                </label>
                                <template x-if="editKamar.sedang_disewa">
                                    <div>
                                        <input type="hidden" name="aktif" value="1">
                                        <div class="flex h-11 w-full items-center rounded-full border border-neutral-200 bg-neutral-100 px-4 text-sm text-neutral-600">
                                            Tersewa (Aktif)
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!editKamar.sedang_disewa">
                                    <select
                                        id="edit_status_kamar"
                                        name="aktif"
                                        x-model="editKamar.aktif"
                                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                    >
                                        <option value="1">Tersedia (Aktif)</option>
                                        <option value="0">Nonaktif Sementara</option>
                                    </select>
                                </template>
                                @if($bukaModalEditKamar)
                                    @error('aktif')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <div>
                            <label for="edit_kelas_id" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                Kelas Kamar <span class="text-red-600">*</span>
                            </label>
                            <select
                                id="edit_kelas_id"
                                name="kelas_id"
                                required
                                x-model="editKamar.kelas_id"
                                class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                            >
                                <option value="">Pilih kelas kamar</option>
                                @foreach($kelasKamar as $opsiKelas)
                                    <option value="{{ $opsiKelas->id }}">
                                        {{ $opsiKelas->nama }} · Rp{{ number_format($opsiKelas->harga_kamar, 0, ',', '.') }}/bulan{{ ! $opsiKelas->aktif ? ' (Nonaktif)' : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @if($bukaModalEditKamar)
                                @error('kelas_id')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="edit_skema_listrik" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                Skema Listrik <span class="font-normal text-neutral-400">(opsional)</span>
                            </label>
                            <input
                                id="edit_skema_listrik"
                                name="skema_listrik"
                                type="text"
                                maxlength="50"
                                x-model="editKamar.skema_listrik"
                                placeholder="Contoh: Sesuai unit atau Token"
                                class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                            >
                            @if($bukaModalEditKamar)
                                @error('skema_listrik')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>

                        <div>
                            <label for="edit_fasilitas_kamar" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                Fasilitas Kamar <span class="font-normal text-neutral-400">(opsional)</span>
                            </label>
                            <textarea
                                id="edit_fasilitas_kamar"
                                name="fasilitas"
                                rows="3"
                                x-model="editKamar.fasilitas"
                                placeholder="Pisahkan dengan koma, contoh: Isian, KM dalam, Kasur, Lemari"
                                class="w-full rounded-2xl border border-neutral-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                            ></textarea>
                            @if($bukaModalEditKamar)
                                @error('fasilitas')
                                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                @enderror
                            @endif
                        </div>
                    </div>

                    <footer class="flex shrink-0 flex-col-reverse gap-2.5 border-t border-neutral-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button
                            type="button"
                            @click="close()"
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100"
                        >
                            Batalkan
                        </button>
                        <button
                            type="submit"
                            class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90"
                        >
                            Simpan Perubahan
                        </button>
                    </footer>
                </form>
            </section>
        </div>

        {{-- 3. Modal Tambah Kelas Kamar --}}
        @if($bisaTambahKelas)
            @php
                $bukaModalTambahKelas = session('open_modal') === 'tambah-kelas'
                    || ($errors->any() && old('form_modal') === 'tambah-kelas');
            @endphp
            <div
                x-data="{
                    show: @js($bukaModalTambahKelas),
                    close() {
                        this.show = false;
                    },
                }"
                x-init="
                    $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                    if (show) { document.body.classList.add('overflow-hidden'); }
                "
                x-on:open-tambah-kelas.window="show = true"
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
                    aria-labelledby="tambah-kelas-title"
                    class="flex max-h-[90vh] w-full max-w-[560px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
                >
                    <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="tambah-kelas-title" class="font-display text-lg font-semibold text-stone-950">Tambah Kelas Kamar</h2>
                            <p class="mt-0.5 text-xs text-neutral-500">Buat tipe kelas kamar baru beserta harga acuan dan spesifikasi umum.</p>
                        </div>
                        <button
                            type="button"
                            @click="close()"
                            aria-label="Tutup modal tambah kelas kamar"
                            class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                        >
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </header>

                    <form action="{{ route('admin.kelas-kamar.store') }}" method="POST" class="flex min-h-0 flex-1 flex-col">
                        @csrf
                        <input type="hidden" name="form_modal" value="tambah-kelas">

                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                            @if($bukaModalTambahKelas && $errors->any())
                                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                    <ul class="list-inside list-disc space-y-1">
                                        @foreach($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div>
                                <label for="tambah_nama_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Nama Kelas <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="tambah_nama_kelas"
                                    name="nama"
                                    type="text"
                                    maxlength="80"
                                    required
                                    value="{{ old('form_modal') === 'tambah-kelas' ? old('nama') : '' }}"
                                    placeholder="Contoh: Non-AC 14 m² atau AC 3 x 3"
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                >
                                @if($bukaModalTambahKelas)
                                    @error('nama')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="tambah_harga_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                        Harga Sewa / Bulan (Rp) <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        id="tambah_harga_kelas"
                                        name="harga_kamar"
                                        type="number"
                                        min="0"
                                        step="1000"
                                        required
                                        value="{{ old('form_modal') === 'tambah-kelas' ? old('harga_kamar') : '' }}"
                                        placeholder="Contoh: 800000"
                                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                    >
                                    @if($bukaModalTambahKelas)
                                        @error('harga_kamar')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>

                                <div>
                                    <label for="tambah_ukuran_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                        Ukuran Kamar <span class="font-normal text-neutral-400">(opsional)</span>
                                    </label>
                                    <input
                                        id="tambah_ukuran_kelas"
                                        name="ukuran"
                                        type="text"
                                        maxlength="30"
                                        value="{{ old('form_modal') === 'tambah-kelas' ? old('ukuran') : '' }}"
                                        placeholder="Contoh: 3,5 x 4 m"
                                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                    >
                                    @if($bukaModalTambahKelas)
                                        @error('ukuran')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                            </div>

                            <div>
                                <label for="tambah_status_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Status Kelas
                                </label>
                                <select
                                    id="tambah_status_kelas"
                                    name="aktif"
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                >
                                    <option value="1" @selected(old('form_modal') !== 'tambah-kelas' || (string) old('aktif', '1') === '1')>Aktif</option>
                                    <option value="0" @selected(old('form_modal') === 'tambah-kelas' && (string) old('aktif') === '0')>Nonaktif</option>
                                </select>
                                @if($bukaModalTambahKelas)
                                    @error('aktif')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="tambah_fasilitas_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Fasilitas Umum Kelas <span class="font-normal text-neutral-400">(opsional)</span>
                                </label>
                                <textarea
                                    id="tambah_fasilitas_kelas"
                                    name="fasilitas_umum"
                                    rows="3"
                                    placeholder="Pisahkan dengan koma, contoh: Isian, KM dalam, AC"
                                    class="w-full rounded-2xl border border-neutral-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                >{{ old('form_modal') === 'tambah-kelas' ? old('fasilitas_umum') : '' }}</textarea>
                                @if($bukaModalTambahKelas)
                                    @error('fasilitas_umum')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <footer class="flex shrink-0 flex-col-reverse gap-2.5 border-t border-neutral-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                            <button
                                type="button"
                                @click="close()"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100"
                            >
                                Batalkan
                            </button>
                            <button
                                type="submit"
                                class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90"
                            >
                                Tambah Kelas
                            </button>
                        </footer>
                    </form>
                </section>
            </div>
        @endif

        {{-- 4. Modal Edit Kelas Kamar --}}
        @if($bisaEditKelas)
            @php
                $bukaModalEditKelas = session('open_modal') === 'edit-kelas'
                    || ($errors->any() && old('form_modal') === 'edit-kelas');
                $editKelasInitial = $editKelasFallback ?? [
                    'id' => null,
                    'update_url' => '',
                    'nama' => '',
                    'ukuran' => '',
                    'harga_kamar' => '',
                    'fasilitas_umum' => '',
                    'aktif' => '1',
                    'ada_sewa_aktif' => false,
                ];
                if ($bukaModalEditKelas && old('form_modal') === 'edit-kelas') {
                    $editKelasInitial['nama'] = old('nama', $editKelasInitial['nama']);
                    $editKelasInitial['ukuran'] = old('ukuran', $editKelasInitial['ukuran']);
                    $editKelasInitial['harga_kamar'] = old('harga_kamar', $editKelasInitial['harga_kamar']);
                    $editKelasInitial['fasilitas_umum'] = old('fasilitas_umum', $editKelasInitial['fasilitas_umum']);
                    $editKelasInitial['aktif'] = (string) old('aktif', $editKelasInitial['aktif']);
                }
            @endphp
            <div
                x-data="{
                    show: @js($bukaModalEditKelas),
                    editKelas: @js($editKelasInitial),
                    openEdit(data) {
                        this.editKelas = { ...data };
                        this.show = true;
                    },
                    close() {
                        this.show = false;
                    },
                }"
                x-init="
                    $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
                    if (show) { document.body.classList.add('overflow-hidden'); }
                "
                x-on:open-edit-kelas.window="openEdit($event.detail)"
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
                    aria-labelledby="edit-kelas-title"
                    class="flex max-h-[90vh] w-full max-w-[560px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
                >
                    <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                        <div>
                            <h2 id="edit-kelas-title" class="font-display text-lg font-semibold text-stone-950">Edit Kelas Kamar</h2>
                            <p class="mt-0.5 text-xs text-neutral-500">Perbarui nama, harga sewa acuan, ukuran, dan fasilitas kelas kamar.</p>
                        </div>
                        <button
                            type="button"
                            @click="close()"
                            aria-label="Tutup modal edit kelas kamar"
                            class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                        >
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </header>

                    <form :action="editKelas.update_url" method="POST" class="flex min-h-0 flex-1 flex-col">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="form_modal" value="edit-kelas">
                        <input type="hidden" name="edit_kelas_id" :value="editKelas.id">

                        <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 sm:px-6">
                            @if($bukaModalEditKelas && $errors->any())
                                <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                                    <ul class="list-inside list-disc space-y-1">
                                        @foreach($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div x-show="editKelas.ada_sewa_aktif" x-cloak role="status" class="rounded-xl border border-sky-200 bg-sky-50 p-3.5 text-xs leading-relaxed text-sky-900">
                                Perubahan harga sewa hanya menjadi tarif acuan baru dan tidak mengubah nominal kontrak atau tagihan yang sudah berjalan.
                            </div>

                            <div>
                                <label for="edit_nama_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Nama Kelas <span class="text-red-600">*</span>
                                </label>
                                <input
                                    id="edit_nama_kelas"
                                    name="nama"
                                    type="text"
                                    maxlength="80"
                                    required
                                    x-model="editKelas.nama"
                                    class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                >
                                @if($bukaModalEditKelas)
                                    @error('nama')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                <div>
                                    <label for="edit_harga_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                        Harga Sewa / Bulan (Rp) <span class="text-red-600">*</span>
                                    </label>
                                    <input
                                        id="edit_harga_kelas"
                                        name="harga_kamar"
                                        type="number"
                                        min="0"
                                        step="1"
                                        required
                                        x-model="editKelas.harga_kamar"
                                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                    >
                                    @if($bukaModalEditKelas)
                                        @error('harga_kamar')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>

                                <div>
                                    <label for="edit_ukuran_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                        Ukuran Kamar <span class="font-normal text-neutral-400">(opsional)</span>
                                    </label>
                                    <input
                                        id="edit_ukuran_kelas"
                                        name="ukuran"
                                        type="text"
                                        maxlength="30"
                                        x-model="editKelas.ukuran"
                                        placeholder="Contoh: 3,5 x 4 m"
                                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                    >
                                    @if($bukaModalEditKelas)
                                        @error('ukuran')
                                            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                        @enderror
                                    @endif
                                </div>
                            </div>

                            <div>
                                <label for="edit_status_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Status Kelas
                                </label>
                                <template x-if="editKelas.ada_sewa_aktif">
                                    <div>
                                        <input type="hidden" name="aktif" value="1">
                                        <div class="flex h-11 w-full items-center rounded-full border border-neutral-200 bg-neutral-100 px-4 text-sm text-neutral-600">
                                            Aktif (Memiliki kamar sedang disewa)
                                        </div>
                                    </div>
                                </template>
                                <template x-if="!editKelas.ada_sewa_aktif">
                                    <select
                                        id="edit_status_kelas"
                                        name="aktif"
                                        x-model="editKelas.aktif"
                                        class="h-11 w-full rounded-full border border-neutral-300 bg-white px-4 text-sm outline-none transition focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                    >
                                        <option value="1">Aktif</option>
                                        <option value="0">Nonaktif</option>
                                    </select>
                                </template>
                                @if($bukaModalEditKelas)
                                    @error('aktif')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>

                            <div>
                                <label for="edit_fasilitas_kelas" class="mb-1.5 block text-xs font-semibold text-stone-800">
                                    Fasilitas Umum Kelas <span class="font-normal text-neutral-400">(opsional)</span>
                                </label>
                                <textarea
                                    id="edit_fasilitas_kelas"
                                    name="fasilitas_umum"
                                    rows="3"
                                    x-model="editKelas.fasilitas_umum"
                                    placeholder="Pisahkan dengan koma, contoh: Isian, KM dalam, AC"
                                    class="w-full rounded-2xl border border-neutral-300 bg-white px-4 py-3 text-sm outline-none transition placeholder:text-neutral-400 focus:border-stone-700 focus:ring-2 focus:ring-stone-200"
                                ></textarea>
                                @if($bukaModalEditKelas)
                                    @error('fasilitas_umum')
                                        <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                                    @enderror
                                @endif
                            </div>
                        </div>

                        <footer class="flex shrink-0 flex-col-reverse gap-2.5 border-t border-neutral-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                            <button
                                type="button"
                                @click="close()"
                                class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100"
                            >
                                Batalkan
                            </button>
                            <button
                                type="submit"
                                class="btn-aisya-dark inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-black/20 px-6 text-sm font-medium text-white transition hover:opacity-90"
                            >
                                Simpan Perubahan
                            </button>
                        </footer>
                    </form>
                </section>
            </div>
        @endif

        {{-- 5. Modal Konfirmasi Toggle Aktif / Nonaktif Kamar --}}
        <div
            x-data="{
                show: false,
                toggleTarget: { url: '', kode: '', aktif: true },
                openToggle(data) {
                    this.toggleTarget = { ...data };
                    this.show = true;
                },
                close() {
                    this.show = false;
                },
            }"
            x-init="
                $watch('show', value => document.body.classList.toggle('overflow-hidden', value));
            "
            x-on:open-toggle-kamar.window="openToggle($event.detail)"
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
                aria-labelledby="toggle-kamar-title"
                class="flex max-h-[90vh] w-full max-w-[460px] flex-col overflow-hidden rounded-2xl border border-neutral-200 bg-white shadow-2xl"
            >
                <header class="flex shrink-0 items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                    <div>
                        <h2
                            id="toggle-kamar-title"
                            class="font-display text-lg font-semibold text-stone-950"
                            x-text="toggleTarget.aktif ? 'Nonaktifkan Kamar' : 'Aktifkan Kamar'"
                        ></h2>
                        <p
                            class="mt-0.5 text-xs text-neutral-500"
                            x-text="toggleTarget.aktif ? 'Ubah status ketersediaan kamar menjadi nonaktif sementara.' : 'Kembalikan status kamar menjadi tersedia untuk disewakan.'"
                        ></p>
                    </div>
                    <button
                        type="button"
                        @click="close()"
                        aria-label="Tutup modal konfirmasi status kamar"
                        class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </header>

                <form :action="toggleTarget.url" method="POST" class="flex min-h-0 flex-1 flex-col">
                    @csrf
                    @method('PATCH')

                    <div class="min-h-0 flex-1 overflow-y-auto px-5 py-4 text-sm leading-relaxed text-neutral-700 sm:px-6">
                        <template x-if="toggleTarget.aktif">
                            <p>
                                Nonaktifkan sementara kamar <strong class="font-semibold text-stone-950" x-text="toggleTarget.kode"></strong>?
                                Kamar yang nonaktif tidak dapat dipilih pada pencatatan sewa baru sampai diaktifkan kembali.
                            </p>
                        </template>
                        <template x-if="!toggleTarget.aktif">
                            <p>
                                Aktifkan kembali kamar <strong class="font-semibold text-stone-950" x-text="toggleTarget.kode"></strong>
                                agar berstatus <strong class="font-semibold text-emerald-700">TERSEDIA</strong> dan siap disewakan?
                            </p>
                        </template>
                    </div>

                    <footer class="flex shrink-0 flex-col-reverse gap-2.5 border-t border-neutral-200 bg-white px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
                        <button
                            type="button"
                            @click="close()"
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border border-neutral-300 px-5 text-sm font-medium text-stone-700 transition hover:bg-neutral-100"
                        >
                            Batalkan
                        </button>
                        <button
                            type="submit"
                            :class="toggleTarget.aktif ? 'bg-red-600 hover:bg-red-700 border-red-700/20' : 'btn-aisya-dark border-black/20 hover:opacity-90'"
                            class="inline-flex h-10 cursor-pointer items-center justify-center rounded-full border px-6 text-sm font-medium text-white transition"
                            x-text="toggleTarget.aktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan'"
                        ></button>
                    </footer>
                </form>
            </section>
        </div>
    @endpush
@endsection
