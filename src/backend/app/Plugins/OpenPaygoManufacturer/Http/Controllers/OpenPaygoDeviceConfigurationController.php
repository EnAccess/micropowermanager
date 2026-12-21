<?php

namespace App\Plugins\OpenPaygoManufacturer\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\EBike;
use App\Models\Meter\Meter;
use App\Models\SolarHomeSystem;
use App\Plugins\OpenPaygoManufacturer\Exceptions\OpenPaygoDeviceConfigurationException;
use App\Plugins\OpenPaygoManufacturer\Http\Requests\OpenPaygoDeviceConfigurationRequest;
use App\Plugins\OpenPaygoManufacturer\Services\OpenPaygoDeviceConfigurationService;
use App\Services\DeviceControlService;
use Illuminate\Http\JsonResponse;

class OpenPaygoDeviceConfigurationController extends Controller {
    public function __construct(
        private readonly OpenPaygoDeviceConfigurationService $configurationService,
        private readonly DeviceControlService $deviceControlService,
    ) {}

    public function store(
        OpenPaygoDeviceConfigurationRequest $request,
        Device $device,
    ): JsonResponse {
        $data = $request->validated();

        /** @var Meter|SolarHomeSystem|EBike|null $deviceUnit */
        $deviceUnit = $device->device()->first();
        if (!$deviceUnit instanceof SolarHomeSystem && !$deviceUnit instanceof EBike
            || $deviceUnit->manufacturer?->api_name !== 'OpenPaygoTokenIssuer') {
            throw new OpenPaygoDeviceConfigurationException('Select an OpenPAYGO solar home system or e-bike before configuring provisioning.');
        }

        $configuration = $this->configurationService->saveForDevice(
            device: $device,
            secretKeyHex: $data['secretKeyHex'],
            startingCode: (int) $data['startingCode'],
            nextCounter: isset($data['nextCounter']) ? (int) $data['nextCounter'] : null,
            timeDivider: isset($data['timeDivider'])
                ? (int) $data['timeDivider']
                : null,
        );
        $this->deviceControlService->refreshManufacturerMapping($device);

        return response()->json([
            'data' => [
                'device_id' => $device->getKey(),
                'configured' => true,
                'configuration_id' => $configuration->getKey(),
            ],
            'message' => 'OpenPAYGO device configuration saved successfully.',
        ], $configuration->wasRecentlyCreated ? 201 : 200);
    }
}
