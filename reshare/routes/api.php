<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BarangController;
use App\Http\Controllers\Api\KategoriController;
use Illuminate\Support\Facades\Route;

// ===== Publik (tanpa token) =====
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

Route::get('/kategori', [KategoriController::class, 'index']);
Route::get('/kategori/{id}', [KategoriController::class, 'show'])->whereNumber('id');

Route::get('/barang', [BarangController::class, 'index']);
Route::get('/barang/{id}', [BarangController::class, 'show'])->whereNumber('id');

// ===== Wajib membawa token =====
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/logout', [AuthController::class, 'logout']);

    // Barang donasi: admin atau pemilik barang
    Route::post('/barang', [BarangController::class, 'store']);
    Route::patch('/barang/{id}', [BarangController::class, 'update'])->whereNumber('id');
    Route::delete('/barang/{id}', [BarangController::class, 'destroy'])->whereNumber('id');

    // Kategori: hanya admin
    Route::middleware('role:admin')->group(function () {
        Route::post('/kategori', [KategoriController::class, 'store']);
        Route::patch('/kategori/{id}', [KategoriController::class, 'update'])->whereNumber('id');
        Route::delete('/kategori/{id}', [KategoriController::class, 'destroy'])->whereNumber('id');
    });
});
