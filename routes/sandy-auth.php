<?php

use App\Http\Controllers\SandyAuthController as Account;
use App\Http\Middleware\RequireKosRole;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\PenghuniKamarController;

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
        Route::view('/akses/pemilik', 'admin.dashboard')
            ->middleware(RequireKosRole::class.':pemilik')->name('kos.pemilik');
        Route::view('/akses/penyewa', 'penghuni.dashboard', ['screen' => 'access', 'role' => 'penyewa'])
            ->middleware(RequireKosRole::class.':penyewa')->name('kos.penyewa');
        Route::view('/penyewa/tagihan', 'penghuni.tagihan.index')
            ->middleware(RequireKosRole::class.':penyewa')
            ->name('penyewa.tagihan.index');
        Route::get('/penyewa/kamar', [PenghuniKamarController::class, 'index'])
            ->middleware(RequireKosRole::class.':penyewa')
            ->name('penyewa.kamar.index');
    });
});
