<?php

use App\Http\Controllers\VerifikasiPembayaranController as Verifikasi;
use App\Http\Middleware\RequireKosRole;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', RequireKosRole::class.':admin'])
    ->prefix('admin/verifikasi')
    ->name('verifikasi.')
    ->group(function (): void {
        Route::get('/', [Verifikasi::class, 'index'])->name('index');
        Route::get('/{id}', [Verifikasi::class, 'detail'])->whereNumber('id')->name('detail');
        Route::get('/{id}/bukti', [Verifikasi::class, 'bukti'])->whereNumber('id')->name('bukti');
        Route::post('/{id}', [Verifikasi::class, 'simpan'])->whereNumber('id')->name('simpan');
    });