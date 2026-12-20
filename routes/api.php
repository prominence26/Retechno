<?php

use App\Http\Controllers\CatalogController;
use App\Http\Controllers\TradeController;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:90,1,catalog-api')->group(function () {
    Route::get('/v1/listings', [CatalogController::class, 'api']);
    Route::get('/v1/search/suggestions', [CatalogController::class, 'suggestions']);
});
Route::post('/v1/payments/webhook', [TradeController::class, 'webhook'])->middleware('throttle:120,1,webhook');
