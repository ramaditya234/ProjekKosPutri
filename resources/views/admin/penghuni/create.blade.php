@extends('layouts.app')

@section('title', 'Tambah Penghuni')

@section('content')
    <div
        x-data="{
            previewUrl: '',
            previewName: '',
            closeModal() {
                window.location.href = @js(route('penghuni.index'));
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
        @keydown.escape.window="closeModal()"
        @click.self="closeModal()"
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-3 sm:p-6"
    >
        <section
            role="dialog"
            aria-modal="true"
            aria-labelledby="tambah-penghuni-title"
            class="max-h-[90vh] w-full max-w-[680px] overflow-y-auto rounded-2xl border border-neutral-200 bg-white shadow-2xl"
        >
            <header class="sticky top-0 z-10 flex items-start justify-between gap-4 border-b border-neutral-200 bg-white px-5 py-4 sm:px-6">
                <div>
                    <h1 id="tambah-penghuni-title" class="text-lg font-semibold text-stone-950">Tambah Penghuni</h1>
                    <p class="mt-0.5 text-xs text-neutral-500">Tambah penghuni</p>
                </div>
                <a
                    href="{{ route('penghuni.index') }}"
                    aria-label="Tutup modal tambah penghuni"
                    class="-mr-1 -mt-1 inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xl leading-none text-neutral-600 transition hover:bg-neutral-100 hover:text-black focus:outline-none focus:ring-2 focus:ring-neutral-300"
                >
                    <span aria-hidden="true">&times;</span>
                </a>
            </header>

            <form action="{{ route('penghuni.store') }}" method="POST" enctype="multipart/form-data" class="px-5 py-4 sm:px-6">
                @csrf

                @if($errors->any())
                    <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                        <ul class="list-inside list-disc space-y-1">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <div class="space-y-3">
                    <div>
                        <label for="nama" class="mb-1.5 block text-xs font-medium text-stone-800">Nama</label>
                        <input id="nama" type="text" name="nama" value="{{ old('nama') }}" placeholder="Isi nama penyewa" required
                               class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                        @error('nama')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="nik" class="mb-1.5 block text-xs font-medium text-stone-800">NIK</label>
                        <input id="nik" type="text" name="nik" value="{{ old('nik') }}" placeholder="Masukkan NIK" required
                               class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                        @error('nik')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="kontak_darurat" class="mb-1.5 block text-xs font-medium text-stone-800">Kontak darurat</label>
                        <input id="kontak_darurat" type="text" name="kontak_darurat" value="{{ old('kontak_darurat') }}" placeholder="Nama & nomor kontak darurat"
                               class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                        @error('kontak_darurat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
                        <div>
                            <label for="kontak" class="mb-1.5 block text-xs font-medium text-stone-800">No WhatsApp</label>
                            <input id="kontak" type="text" name="kontak" value="{{ old('kontak') }}" placeholder="Masukkan nomor whatsapp" required
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @error('kontak')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="pekerjaan" class="mb-1.5 block text-xs font-medium text-stone-800">Pekerjaan/Kampus</label>
                            <input id="pekerjaan" type="text" name="pekerjaan" value="{{ old('pekerjaan') }}" placeholder="Pekerjaan/nama kampus"
                                   class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                            @error('pekerjaan')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4">
                        <div>
                            <label for="alamat" class="mb-1.5 block text-xs font-medium text-stone-800">Alamat <span class="font-normal text-neutral-500">(opsional)</span></label>
                            <textarea id="alamat" name="alamat" rows="2" placeholder="Masukkan alamat penghuni"
                                      class="w-full rounded-2xl border border-neutral-300 bg-white px-5 py-3 text-sm text-stone-900 outline-none transition placeholder:text-neutral-400 focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">{{ old('alamat') }}</textarea>
                            @error('alamat')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="user_id" class="mb-1.5 block text-xs font-medium text-stone-800">Hubungkan Akun <span class="font-normal text-neutral-500">(opsional)</span></label>
                            <select id="user_id" name="user_id" class="h-11 w-full rounded-full border border-neutral-300 bg-white px-5 text-sm text-stone-800 outline-none transition focus:border-neutral-500 focus:ring-2 focus:ring-neutral-200">
                                <option value="">Belum dihubungkan</option>
                                @foreach($akunTersedia as $akun)
                                    <option value="{{ $akun->id }}" @selected(old('user_id') == $akun->id)>{{ $akun->nama }} ({{ $akun->email }})</option>
                                @endforeach
                            </select>
                            @error('user_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
                        </div>
                    </div>

                    <div class="pt-1">
                        <label for="foto_ktp" class="mb-2 block text-center text-sm font-semibold text-stone-900">Upload Foto KTP</label>
                        <input x-ref="ktpFile" id="foto_ktp" type="file" name="foto_ktp" accept=".jpg,.jpeg,.png" class="sr-only" @change="previewFile($event)">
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

                <footer class="sticky bottom-0 -mx-5 mt-5 flex justify-end gap-3 border-t border-neutral-200 bg-white px-5 py-4 sm:-mx-6 sm:px-6">
                    <a href="{{ route('penghuni.index') }}" class="inline-flex h-10 items-center justify-center rounded-full border border-neutral-300 bg-white px-5 text-sm font-medium text-stone-800 shadow-sm transition hover:bg-neutral-50">
                        Batalkan
                    </a>
                    <button type="submit" class="inline-flex h-10 items-center justify-center rounded-full bg-black px-6 text-sm font-medium text-white shadow-md transition hover:bg-neutral-800 focus:outline-none focus:ring-2 focus:ring-neutral-400 focus:ring-offset-2">
                        Tambah
                    </button>
                </footer>
            </form>
        </section>
    </div>
@endsection