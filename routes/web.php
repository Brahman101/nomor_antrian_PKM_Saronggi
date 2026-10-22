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

Volt::route('kelola-poli', 'kelola-poli')
    ->middleware(['auth', 'verified', 'peran:admin'])
    ->name('kelola-poli');

Volt::route('loket', 'loket')
    ->middleware(['auth', 'verified'])
    ->name('loket');

Volt::route('display', 'display')
    ->name('display');

require __DIR__.'/auth.php';
