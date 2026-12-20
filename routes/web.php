<?php

use App\Http\Controllers\PenghuniController;
use App\Http\Controllers\PenyewaanController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::resource('penghuni', PenghuniController::class)->except(['show']);
Route::post('penghuni/{penghuni}/hubungkan-akun', [PenghuniController::class, 'hubungkanAkun'])->name('penghuni.hubungkan-akun');
Route::delete('penghuni/{penghuni}/lepas-akun', [PenghuniController::class, 'lepasAkun'])->name('penghuni.lepas-akun');

Route::resource('penyewaan', PenyewaanController::class)->only(['index', 'create', 'store', 'destroy']);
Route::patch('penyewaan/{penyewaan}/selesaikan', [PenyewaanController::class, 'selesaikan'])->name('penyewaan.selesaikan');