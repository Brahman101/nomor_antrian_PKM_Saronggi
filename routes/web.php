<?php

use App\Http\Controllers\CetakTiketAntreanController;
use App\Http\Controllers\EksporRiwayatController;
use Illuminate\Support\Facades\Route;
use Livewire\Volt\Volt;

Route::view('/', 'welcome');

Route::view('dashboard', 'dashboard')
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Volt::route('kelola-loket', 'kelola-loket')
    ->middleware(['auth', 'verified', 'peran:admin'])
    ->name('kelola-loket');

Volt::route('riwayat', 'riwayat')
    ->middleware(['auth', 'verified', 'peran:admin'])
    ->name('riwayat');

Route::get('riwayat/ekspor', EksporRiwayatController::class)
    ->middleware(['auth', 'verified', 'peran:admin'])
    ->name('riwayat.ekspor');

Route::get('antrean/{antrean}/tiket', CetakTiketAntreanController::class)
    ->middleware(['auth', 'verified'])
    ->name('antrean.tiket');

Volt::route('kelola-display', 'kelola-display')
    ->middleware(['auth', 'verified', 'peran:admin'])
    ->name('kelola-display');

Volt::route('loket', 'loket')
    ->middleware(['auth', 'verified', 'peran:petugas'])
    ->name('loket');

Volt::route('display', 'display')
    ->name('display');

require __DIR__.'/auth.php';
