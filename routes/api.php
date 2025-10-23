<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\PinjamKembaliController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KendalaBarangController;
use App\Http\Controllers\stok_kebutuhanController;
use App\Http\Controllers\PenjualanAssetController;

Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);

Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);

// api resource inventaris
Route::get("/inventaris", [InventarisController::class,'index']);
Route::post("/inventaris", [InventarisController::class, 'store']);
Route::get('/inventaris/{id}', [InventarisController::class, 'show']);
Route::put('/inventaris/{id}', [InventarisController::class, 'update']); 
Route::delete('/inventaris/{id}', [InventarisController::class, 'destroy']);
Route::get('/inventaris_search', [InventarisController::class, 'search']);


//api resource peminjaman_pengembalian
Route::get('/pinjamkembalis/search', [PinjamKembaliController::class, 'search']);
Route::get("/pinjamkembalis", [PinjamKembaliController::class,'index']);
Route::post("/pinjamkembalis", [PinjamKembaliController::class, 'store']);
Route::put('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'update']);
Route::delete('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'destroy']);
Route::get('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'show']);
Route::get('/pinjamkembalis/available-karyawan', [KendalaBarangController::class, 'availableKaryawan']);
Route::get('/pinjamkembalis/available-inventaris/{id_karyawan}', [KendalaBarangController::class, 'availableInventaris']);


//api resource karyawan
Route::get('/karyawans', [KaryawanController::class, 'index']);
Route::post('/karyawans', [KaryawanController::class, 'store']);
Route::put('/karyawans/{id}', [KaryawanController::class, 'update']);
Route::delete('/karyawans/{id}', [KaryawanController::class, 'destroy']);
Route::get('/karyawans/{id}', [KaryawanController::class, 'show']);


//api resource kendalabarang
Route::get('/kendala-barang', [KendalaBarangController::class, 'index']);
Route::post('/kendala-barang', [KendalaBarangController::class, 'store']);
Route::get('/kendala-barang/{id}', [KendalaBarangController::class, 'show']);
Route::put('/kendala-barang/{id}', [KendalaBarangController::class, 'update']);
Route::delete('/kendala-barang/{id}', [KendalaBarangController::class, 'destroy']);
Route::get('/kendala-barang/available-inventaris/{id_karyawan}', [KendalaBarangController::class, 'availableInventaris']);

//stok barang

<<<<<<< HEAD
Route::get("/stok_barang", [stok_kebutuhanController::class, 'index']); 
Route::post("/stok_barang", [stok_kebutuhanController::class, 'store']);
Route::put("/stok_barang/{id}", [stok_kebutuhanController::class, 'update']);
Route::get("/stok_barang/{id}", [stok_kebutuhanController::class, 'show']);
Route::delete("/stok_barang/{id}", [stok_kebutuhanController::class, 'desroy']);
=======
Route::get("/stok_kebutuhan", [stok_kebutuhanController::class, 'index']); 
Route::post("/stok_kebutuhan", [stok_kebutuhanController::class, 'store']);
Route::put("/stok_kebutuhan/{id}", [stok_kebutuhanController::class, 'update']);
Route::get("/stok_kebutuhan/{id}", [stok_kebutuhanController::class, 'show']);
Route::delete("/stok_kebutuhan/{id}", [stok_kebutuhanController::class, 'destroy']);
>>>>>>> 317d4ad (commit)

// Add routes for PenjualanAsset

Route::get("/penjualan_asset", [PenjualanAssetController::class, 'index']); 
Route::post("/penjualan_asset", [PenjualanAssetController::class, 'store']);
Route::put("/penjualan_asset/{id}", [PenjualanAssetController::class, 'update']);
Route::get("/penjualan_asset/{id}", [PenjualanAssetController::class, 'show']);
<<<<<<< HEAD
Route::delete("/penjualan_asset/{id}", [PenjualanAssetController::class, 'desroy']);
=======
Route::delete("/penjualan_asset/{id}", [PenjualanAssetController::class, 'destroy']);
>>>>>>> 317d4ad (commit)
