<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\PinjamKembaliController;

Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);

Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);

// api resource inventaris
Route::get("/inventaris", [InventarisController::class,'index']);
Route::post("/inventaris", [InventarisController::class, 'store']);

//api resource peminjaman_pengembalian
Route::get("/pinjamkembalis", [PinjamKembaliController::class,'index']);
Route::post("/pinjamkembalis", [PinjamKembaliController::class, 'store']);
Route::put('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'update']);
Route::delete('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'destroy']);
Route::get('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'show']);