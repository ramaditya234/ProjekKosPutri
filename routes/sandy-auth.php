<?php

use App\Http\Controllers\PenghuniKamarController;
use App\Http\Controllers\SandyAuthController as Account;
use App\Http\Controllers\TagihanPenyewaController;
use App\Http\Middleware\RequireKosRole;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::view('/login', 'auth.account', ['screen' => 'login'])->name('login');
    Route::post('/login', [Account::class, 'login'])->middleware('throttle:10,1,login');
    Route::view('/register', 'auth.account', ['screen' => 'register'])->name('register');
    Route::post('/register', [Account::class, 'register'])->middleware('throttle:5,1,signup');
    Route::view('/menunggu-pengaitan', 'auth.account', ['screen' => 'waiting'])->name('kos.waiting');
    Route::view('/forgot-password', 'auth.account', ['screen' => 'forgot'])->name('password.request');
    Route::post('/forgot-password', [Account::class, 'sendReset'])->middleware('throttle:3,1,forgot')->name('password.email');
    Route::view('/reset-password/{token}', 'auth.account', ['screen' => 'reset'])->name('password.reset');
    Route::post('/reset-password', [Account::class, 'reset'])->middleware('throttle:6,1,reset')->name('password.update');
});
Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [Account::class, 'logout'])->name('logout');
    Route::middleware(RequireKosRole::class)->group(function (): void {
        Route::get('/dashboard', [Account::class, 'home'])->name('dashboard');
        Route::view('/profil', 'auth.account', ['screen' => 'profile'])->name('kos.profile');
        Route::patch('/profil', [Account::class, 'update'])->middleware('throttle:8,1');
        Route::view('/akses/admin', 'admin.dashboard')
            ->middleware(RequireKosRole::class.':admin')->name('kos.admin');
        Route::view('/akses/pemilik', 'pemilik.dashboard')
            ->middleware(RequireKosRole::class.':pemilik')->name('kos.pemilik');
        Route::view('/akses/penyewa', 'penghuni.dashboard', ['screen' => 'access', 'role' => 'penyewa'])
            ->middleware(RequireKosRole::class.':penyewa')->name('kos.penyewa');
        Route::middleware(RequireKosRole::class.':penyewa')->prefix('penyewa')->name('penyewa.')->group(function (): void {
            Route::get('tagihan', [TagihanPenyewaController::class, 'index'])->name('tagihan.index');
            Route::get('tagihan/{tagihan}/konfirmasi', [TagihanPenyewaController::class, 'create'])
                ->whereNumber('tagihan')->name('pembayaran.create');
            Route::post('tagihan/{tagihan}/konfirmasi', [TagihanPenyewaController::class, 'store'])
                ->whereNumber('tagihan')->middleware('throttle:10,1')->name('pembayaran.store');
            Route::get('pembayaran/{pembayaran}/bukti', [TagihanPenyewaController::class, 'bukti'])
                ->whereNumber('pembayaran')->name('pembayaran.bukti');
        });
        Route::get('/penyewa/kamar', [PenghuniKamarController::class, 'index'])
            ->middleware(RequireKosRole::class.':penyewa')
            ->name('penyewa.kamar.index');
    });
});
