<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\InventarisController;

Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);

Route::get('/health', fn () => ['status' => 'ok', 'time' => now()]);
Route::apiResource('tasks', TaskController::class);

// api resource inventaris
Route::get("/inventaris", [InventarisController::class,'index']);
Route::post("/inventaris", [InventarisController::class, 'store']);