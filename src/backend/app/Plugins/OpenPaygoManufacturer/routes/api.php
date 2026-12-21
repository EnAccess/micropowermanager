<?php

use App\Plugins\OpenPaygoManufacturer\Http\Controllers\OpenPaygoDeviceConfigurationController;
use App\Plugins\OpenPaygoManufacturer\Http\Controllers\OpenPaygoDeviceRegistrationController;
use Illuminate\Support\Facades\Route;

Route::group(['prefix' => 'openpaygo-manufacturer', 'middleware' => ['auth:api', 'permission:customers']], static function () {
    Route::get('/manufacturers', [OpenPaygoDeviceRegistrationController::class, 'manufacturers']);
    Route::post('/devices', [OpenPaygoDeviceRegistrationController::class, 'store']);
    Route::post('/devices/{device}/configuration', [OpenPaygoDeviceConfigurationController::class, 'store']);
});
