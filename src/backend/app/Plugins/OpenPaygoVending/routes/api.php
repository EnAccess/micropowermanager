<?php

use App\Plugins\OpenPaygoVending\Http\Controllers\OpenPaygoVendingController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'openpaygo-vending', 'middleware' => ['auth:api', 'permission:customers']], static function () {
    Route::get('/status', [OpenPaygoVendingController::class, 'status']);
    Route::get('/devices', [OpenPaygoVendingController::class, 'devices']);
    Route::post('/devices', [OpenPaygoVendingController::class, 'registerDevice']);
    Route::post('/keys/import', [OpenPaygoVendingController::class, 'importKeys']);
    Route::get('/keys/template', [OpenPaygoVendingController::class, 'keyTemplate']);
});
