<?php

use App\Http\Controllers\PenghuniController;
use App\Http\Controllers\PenyewaanController;
use App\Http\Controllers\TagihanController;
use App\Http\Middleware\RequireKosRole;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

// Akses baca bersama Admin & Pemilik (Opsi A yang sudah disepakati)
Route::middleware(['auth', RequireKosRole::class.':admin|pemilik'])->group(function (): void {
    Route::get('penyewaan', [PenyewaanController::class, 'index'])->name('penyewaan.index');
});

// Aksi operasional khusus Admin (fail-closed)
Route::middleware(['auth', RequireKosRole::class.':admin'])->group(function (): void {
    // Penghuni (UC-01 & UC-13)
    Route::resource('penghuni', PenghuniController::class)->except(['show']);
    Route::post('penghuni/{penghuni}/hubungkan-akun', [PenghuniController::class, 'hubungkanAkun'])->name('penghuni.hubungkan-akun');
    Route::delete('penghuni/{penghuni}/lepas-akun', [PenghuniController::class, 'lepasAkun'])->name('penghuni.lepas-akun');

    // Penyewaan — aksi tulis (UC-04)
    Route::resource('penyewaan', PenyewaanController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
    Route::patch('penyewaan/{penyewaan}/selesaikan', [PenyewaanController::class, 'selesaikan'])->name('penyewaan.selesaikan');

    // Tagihan (UC-05) — tagihan.wa wajib tetap di admin meski memakai method GET
    Route::get('tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
    Route::post('tagihan/generate', [TagihanController::class, 'generate'])->name('tagihan.generate');
    Route::patch('tagihan/cek-tunggakan', [TagihanController::class, 'cekTunggakan'])->name('tagihan.cek-tunggakan');
    Route::get('tagihan/{tagihan}/wa', [TagihanController::class, 'kirimWhatsapp'])->name('tagihan.wa');
    Route::delete('tagihan/{tagihan}', [TagihanController::class, 'destroy'])->name('tagihan.destroy');

    // Kamar dan Kelas (UC-03)
    Route::view('/admin/kamar', 'admin.kamar.index')->name('admin.kamar.index');
});

// Laporan khusus Pemilik (UC-12 / FR-21)
Route::middleware(['auth', RequireKosRole::class.':pemilik'])->group(function (): void {
    Route::view('/admin/laporan', 'admin.laporan.index')->name('admin.laporan.index');
});

require __DIR__.'/sandy-auth.php';
require __DIR__.'/verifikasi.php';
