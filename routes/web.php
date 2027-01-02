<?php

use App\Http\Controllers\KamarController;
use App\Http\Controllers\KelasKamarController;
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
    Route::get('/admin/kamar', [KamarController::class, 'index'])->name('admin.kamar.index');
    Route::post('/admin/kamar', [KamarController::class, 'store'])->name('admin.kamar.store');
    Route::put('/admin/kamar/{kamar}', [KamarController::class, 'update'])->name('admin.kamar.update');
    Route::patch('/admin/kamar/{kamar}/toggle-aktif', [KamarController::class, 'toggleAktif'])->name('admin.kamar.toggle-aktif');

    Route::post('/admin/kelas-kamar', [KelasKamarController::class, 'store'])->name('admin.kelas-kamar.store');
    Route::put('/admin/kelas-kamar/{kelasKamar}', [KelasKamarController::class, 'update'])->name('admin.kelas-kamar.update');

    // Laporan Keuangan & Hunian khusus Admin
    Route::view('/admin/laporan', 'admin.laporan.index')->name('admin.laporan.index');
});

// Area khusus Pemilik (UC-12 / FR-21)
Route::middleware(['auth', RequireKosRole::class.':pemilik'])->group(function (): void {
    Route::view('/pemilik/dashboard', 'pemilik.dashboard')->name('pemilik.dashboard');
    Route::view('/pemilik/laporan', 'pemilik.laporan.index')->name('pemilik.laporan.index');
});

require __DIR__.'/sandy-auth.php';
require __DIR__.'/verifikasi.php';
