<?php

use App\Plugins\BuyiMeter\Http\Controllers\BuyiCredentialController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'buyi-meter'], function () {
    Route::group(['prefix' => 'credential'], function () {
        Route::get('/', [BuyiCredentialController::class, 'show']);
        Route::put('/', [BuyiCredentialController::class, 'update']);
    });
});
