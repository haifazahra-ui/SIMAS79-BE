<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;
<<<<<<< HEAD
=======

use App\Http\Controllers\TaskController;
>>>>>>> 26ad05d (menambahkan api index dan create dan menambahkan beberapa controller models data dumy dan membuat file migrations)
use App\Http\Controllers\InventarisController;
use App\Http\Controllers\PinjamKembaliController;
use App\Http\Controllers\KaryawanController;
use App\Http\Controllers\KendalaBarangController;
use App\Http\Controllers\stok_barangController;
use App\Http\Controllers\PenjualanAssetController;
<<<<<<< HEAD
use App\Http\Controllers\HistoriStokController;
=======
use App\Http\Controllers\KendalaBarangController;
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)

<<<<<<< HEAD
Route::group(['prefix' => 'auth'], function () {
    Route::post('register', [AuthController::class, 'register']);
    Route::post('login', [AuthController::class, 'login']);
    Route::post('refresh', [AuthController::class, 'refresh']);

    Route::middleware('auth:api')->group(function () {
        Route::post('logout', [AuthController::class, 'logout']);
        Route::post('me', [AuthController::class, 'me']);
    });
});
=======
Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);
<<<<<<< HEAD
Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);
>>>>>>> 26ad05d (menambahkan api index dan create dan menambahkan beberapa controller models data dumy dan membuat file migrations)
=======
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)

// api resource inventaris
Route::get("/inventaris", [InventarisController::class,'index']);
Route::post("/inventaris", [InventarisController::class, 'store']);
Route::get('/inventaris/{id}', [InventarisController::class, 'show']);
Route::put('/inventaris/{id}', [InventarisController::class, 'update']); 
Route::delete('/inventaris/{id}', [InventarisController::class, 'destroy']);
Route::get('/inventaris_search', [InventarisController::class, 'search']);
Route::get('/aset/{id}', [InventarisController::class, 'showQrDetail']);

// api resource peminjaman_pengembalian
Route::get('/pinjamkembalis/search', [PinjamKembaliController::class, 'search']);
Route::get("/pinjamkembalis", [PinjamKembaliController::class,'index']);
Route::post("/pinjamkembalis", [PinjamKembaliController::class, 'store']);
Route::put('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'update']);
Route::delete('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'destroy']);
Route::get('/pinjamkembalis/{id_peminjaman}', [PinjamKembaliController::class, 'show']);

// api resource karyawan
Route::get('/karyawans', [KaryawanController::class, 'index']);
Route::post('/karyawans', [KaryawanController::class, 'store']);
Route::put('/karyawans/{id}', [KaryawanController::class, 'update']);
Route::delete('/karyawans/{id}', [KaryawanController::class, 'destroy']);
Route::get('/karyawans/{id}', [KaryawanController::class, 'show']);

<<<<<<< HEAD
// api resource kendalabarang
=======
//api resource kendalabarang
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
Route::get('/kendala-barang', [KendalaBarangController::class, 'index']);
Route::post('/kendala-barang', [KendalaBarangController::class, 'store']);
Route::get('/kendala-barang/{id}', [KendalaBarangController::class, 'show']);
Route::put('/kendala-barang/{id}', [KendalaBarangController::class, 'update']);
Route::delete('/kendala-barang/{id}', [KendalaBarangController::class, 'destroy']);
Route::get('/available-karyawan', [KendalaBarangController::class, 'availableKaryawan']);
Route::get('/available-inventaris/{id_karyawan}', [KendalaBarangController::class, 'availableInventaris']);

<<<<<<< HEAD
// stok barang
Route::get("/stok_barang", [stok_barangController::class, 'index']); 
Route::post("/stok_barang", [stok_barangController::class, 'store']);
Route::put("/stok_barang/{id}", [stok_barangController::class, 'update']);
Route::get("/stok_barang/{id}", [stok_barangController::class, 'show']);
Route::delete("/stok_barang/{id}", [stok_barangController::class, 'destroy']);
=======
//stok kebutuhan

Route::get("/stok_kebutuhan", [stok_kebutuhanController::class, 'index']); 
Route::post("/stok_kebutuhan/store", [stok_kebutuhanController::class, 'store']);
Route::put("/stok_kebutuhan/update/{id}", [stok_kebutuhanController::class, 'update']);
Route::get("/stok_kebutuhan/show/{id}", [stok_kebutuhanController::class, 'show']);
Route::delete("/stok_kebutuhan/delete/{id}", [stok_kebutuhanController::class, 'destroy']);

// Add routes for PenjualanAsset
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)

// penjualan asset
Route::get("/penjualan_asset", [PenjualanAssetController::class, 'index']); 
<<<<<<< HEAD
Route::post("/penjualan_asset", [PenjualanAssetController::class, 'store']);
Route::put("/penjualan_asset/{id}", [PenjualanAssetController::class, 'update']);
Route::get("/penjualan_asset/{id}", [PenjualanAssetController::class, 'show']);
Route::delete("/penjualan_asset/{id}", [PenjualanAssetController::class, 'destroy']);

// api resource histori stok
Route::get('/histori-stok', [HistoriStokController::class, 'index']);
Route::post('/histori-stok', [HistoriStokController::class, 'store']);
Route::get('/histori-stok/{id}', [HistoriStokController::class, 'show']);
=======
Route::post("/penjualan_asset/store", [PenjualanAssetController::class, 'store']);
Route::put("/penjualan_asset/update/{id}", [PenjualanAssetController::class, 'update']);
Route::get("/penjualan_asset/show/{id}", [PenjualanAssetController::class, 'show']);
Route::delete("/penjualan_asset/delete/{id}", [PenjualanAssetController::class, 'desroy']);
<<<<<<< HEAD

// api resource inventaris
Route::get("/inventaris", [InventarisController::class,'index']);
Route::post("/inventaris", [InventarisController::class, 'store']);
<<<<<<< HEAD
>>>>>>> 26ad05d (menambahkan api index dan create dan menambahkan beberapa controller models data dumy dan membuat file migrations)
=======
=======
Route::delete('/inventaris/{id}', [InventarisController::class, 'destroy']);
>>>>>>> 7f44ae9 (menambahkan api update delete dan detail dan menambahkan validasi pada update delete dan detail di controller)
<<<<<<< HEAD
>>>>>>> 8622e05 (menambahkan api update delete dan detail dan menambahkan validasi pada update delete dan detail di controller)
=======
=======
Route::delete('/inventaris/{id}', [InventarisController::class, 'destroy']);
Route::get('/inventaris_search', [InventarisController::class, 'search']);
>>>>>>> 3b0b1e9 (fix: set primary key id_barang di model Inventaris agar find, update, dan delete berfungsi dengan benar)
>>>>>>> dacb71f (fix: set primary key id_barang di model Inventaris agar find, update, dan delete berfungsi dengan benar)
=======
>>>>>>> af33ae0 (refactor: pindahin semua response message di controller ke file konstanta biar rapi dan konsisten)
