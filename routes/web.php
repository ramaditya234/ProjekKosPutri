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

Route::resource('penghuni', PenghuniController::class)->except(['show']);
Route::post('penghuni/{penghuni}/hubungkan-akun', [PenghuniController::class, 'hubungkanAkun'])->name('penghuni.hubungkan-akun');
Route::delete('penghuni/{penghuni}/lepas-akun', [PenghuniController::class, 'lepasAkun'])->name('penghuni.lepas-akun');

Route::middleware(['auth', RequireKosRole::class.':admin|pemilik'])->group(function (): void {
    Route::resource('penyewaan', PenyewaanController::class)->only(['index', 'create', 'store', 'update', 'destroy']);
    Route::patch('penyewaan/{penyewaan}/selesaikan', [PenyewaanController::class, 'selesaikan'])->name('penyewaan.selesaikan');
});

Route::get('tagihan', [TagihanController::class, 'index'])->name('tagihan.index');
Route::post('tagihan/generate', [TagihanController::class, 'generate'])->name('tagihan.generate');
Route::patch('tagihan/cek-tunggakan', [TagihanController::class, 'cekTunggakan'])->name('tagihan.cek-tunggakan');
Route::get('tagihan/{tagihan}/wa', [TagihanController::class, 'kirimWhatsapp'])->name('tagihan.wa');
Route::delete('tagihan/{tagihan}', [TagihanController::class, 'destroy'])->name('tagihan.destroy');

require __DIR__.'/sandy-auth.php';
require __DIR__.'/verifikasi.php';
