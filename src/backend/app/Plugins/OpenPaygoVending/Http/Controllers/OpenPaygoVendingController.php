<?php

namespace App\Plugins\OpenPaygoVending\Http\Controllers;

use App\Events\NewLogEvent;
use App\Http\Controllers\Controller;
use App\Http\Resources\ApiResource;
use App\Models\Device;
use App\Plugins\OpenPaygoVending\Http\Clients\OpenPaygoWebserverClient;
use App\Plugins\OpenPaygoVending\Http\Requests\ImportOpenPaygoKeysRequest;
use App\Plugins\OpenPaygoVending\Http\Requests\OpenPaygoDeviceRegistrationRequest;
use App\Plugins\OpenPaygoVending\Http\Resources\OpenPaygoManagedDeviceResource;
use App\Plugins\OpenPaygoVending\Services\OpenPaygoKeyService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OpenPaygoVendingController extends Controller {
    public function __construct(
        private OpenPaygoWebserverClient $client,
        private OpenPaygoKeyService $keyService,
    ) {}

    public function status(): ApiResource {
        return ApiResource::make($this->client->serviceInfo());
    }

    public function importKeys(ImportOpenPaygoKeysRequest $request): ApiResource {
        $result = $this->keyService->importCsv($request->file('csv'), $request->manufacturerId(), $request->appliance());

        event(new NewLogEvent([
            'user_id' => auth('api')->user()->id,
            'affected' => auth('api')->user(),
            'action' => "Imported {$result['imported']} OpenPAYGO key(s), created {$result['created']} device(s), skipped ".count($result['skipped']).'.',
        ]));

        return ApiResource::make($result);
    }

    public function keyTemplate(): StreamedResponse {
        $template = $this->keyService->keyFileTemplate();

        return response()->streamDownload(function () use ($template): void {
            echo $template;
        }, 'openpaygo-vending-keys-template.csv', ['Content-Type' => 'text/csv']);
    }

    public function devices(Request $request): ApiResource {
        return ApiResource::make(
            $this->keyService->paginateManagedDevices($request->integer('per_page', 15))
                ->through(fn (Device $device): OpenPaygoManagedDeviceResource => OpenPaygoManagedDeviceResource::make($device)),
        );
    }

    public function registerDevice(OpenPaygoDeviceRegistrationRequest $request): ApiResource {
        return ApiResource::make($this->keyService->registerDevice(
            $request->string('serial_number')->toString(),
            $request->integer('manufacturer_id'),
            $request->appliance(),
            $request->safe(['secret_key', 'starting_code', 'token_count', 'time_divider']),
        ));
    }
}
