<?php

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

Volt::route('penerima', 'penerima')
    ->middleware(['auth', 'verified', 'peran:penerima'])
    ->name('penerima');

Volt::route('loket', 'loket')
    ->middleware(['auth', 'verified', 'peran:petugas'])
    ->name('loket');

Volt::route('display', 'display')
    ->name('display');

require __DIR__.'/auth.php';
