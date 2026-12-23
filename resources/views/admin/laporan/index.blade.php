@extends('layouts.app')

@section('title', 'Kamar dan Kelas')

@section('content')
    <div class="rounded-2xl border border-black/10 bg-white p-6 shadow-sm sm:p-8">
        <span class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
            Dalam Pengembangan
        </span>

        <h2 class="mt-4 font-display text-xl font-semibold text-stone-950">
            Modul Kamar dan Kelas Belum Tersedia
        </h2>
        <p class="mt-2 max-w-2xl text-sm leading-relaxed text-neutral-600">
            Halaman sementara ini digunakan untuk memastikan navigasi dan hak akses menu
            Kamar dan Kelas berjalan normal. Pengelolaan kelas kamar, tarif acuan, unit kamar,
            fasilitas, dan skema listrik akan terhubung setelah modul selesai dikerjakan.
        </p>

        <div class="mt-6">
            <a
                href="{{ route('dashboard') }}"
                class="btn-aisya-dark inline-flex items-center rounded-full px-5 py-2.5 text-sm font-medium text-white transition hover:opacity-90"
            >
                Kembali ke Dashboard
            </a>
        </div>
    </div>
@endsection