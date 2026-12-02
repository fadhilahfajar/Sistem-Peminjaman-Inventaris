<?php

use App\Http\Controllers\Api\Kiosk\CancelKioskController;
use App\Http\Controllers\Api\Kiosk\CategoryController;
use App\Http\Controllers\Api\Kiosk\DivisionController;
use App\Http\Controllers\Api\Kiosk\ExtensionKioskController;
use App\Http\Controllers\Api\Kiosk\ItemController;
use App\Http\Controllers\Api\Kiosk\LoanController;
use App\Http\Controllers\Api\Kiosk\ReturnClaimController;
use App\Http\Controllers\Kiosk\KonfigurasiController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:kiosk-baca')->group(function () {
    Route::get('config', [KonfigurasiController::class, 'tampil']);
    Route::get('items', [ItemController::class, 'index']);
    Route::get('items/stats', [ItemController::class, 'stats']);
    Route::get('categories', [CategoryController::class, 'index']);
    Route::get('divisions', [DivisionController::class, 'index']);
});

Route::middleware('throttle:kiosk-tulis')->group(function () {
    Route::post('loans', [LoanController::class, 'buat']);
    Route::post('loans/lookup', [LoanController::class, 'lookup']);
    Route::post('return-claims', [ReturnClaimController::class, 'buat']);
    Route::post('extensions', [ExtensionKioskController::class, 'simpan']);
    Route::post('loans/cancel', [CancelKioskController::class, 'batalkan']);
});
