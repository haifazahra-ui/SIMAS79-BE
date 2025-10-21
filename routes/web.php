<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\InventarisController;

Route::get('/', function () {
    return view('inventaris'); // tampilan testing API
});

// ✅ route pencarian harus di atas {id}
Route::get('/inventaris_search', [InventarisController::class, 'search'])->name('inventaris.search');

// CRUD utama
Route::get('/inventaris', [InventarisController::class, 'index'])->name('inventaris.index');
Route::post('/inventaris', [InventarisController::class, 'store'])->name('inventaris.store');
Route::get('/inventaris/{id}', [InventarisController::class, 'show'])->name('inventaris.show');
Route::put('/inventaris/{id}', [InventarisController::class, 'update'])->name('inventaris.update');
Route::delete('/inventaris/{id}', [InventarisController::class, 'destroy'])->name('inventaris.destroy');
