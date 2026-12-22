<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\PermintaanController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

// Login routes (public)
Route::get('/login', [LoginController::class, 'show'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->name('login.proses');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

// Protected routes (Paket A — Reservasi Ruang Kampus)
Route::middleware('auth')->group(function () {
    Route::get('/permintaan', [PermintaanController::class, 'index'])->name('permintaan.index');
    Route::get('/permintaan/create', [PermintaanController::class, 'create'])->name('permintaan.create');
    Route::post('/permintaan', [PermintaanController::class, 'store'])->name('permintaan.store');
    Route::get('/permintaan/{permintaan}', [PermintaanController::class, 'show'])->name('permintaan.show');
    Route::patch('/permintaan/{permintaan}/batal', [PermintaanController::class, 'batal'])->name('permintaan.batal');

    // Aksi putusan khusus admin
    Route::patch('/permintaan/{permintaan}/putusan', [PermintaanController::class, 'putusan'])
        ->middleware('can:kelola-permintaan')
        ->name('permintaan.putusan');
});
