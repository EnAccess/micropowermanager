<?php

use App\Plugins\TextbeeSmsGateway\Http\Controllers\TextbeeCallbackController;
use App\Plugins\TextbeeSmsGateway\Http\Controllers\TextbeeCredentialController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'textbee-sms-gateway'], function () {
    Route::group(['prefix' => 'credential'], function () {
        Route::get('/', [TextbeeCredentialController::class, 'show']);
        Route::put('/', [TextbeeCredentialController::class, 'update']);
        Route::post('/devices', [TextbeeCredentialController::class, 'devices']);
    });
    Route::group(['prefix' => 'callback'], function () {
        Route::post('/{slug}/incoming-messages', [TextbeeCallbackController::class, 'incoming']);
    });
});
