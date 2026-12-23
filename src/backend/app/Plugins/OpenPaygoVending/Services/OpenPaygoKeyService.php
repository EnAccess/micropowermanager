<?php

namespace App\Plugins\OpenPaygoVending\Services;

use App\Models\Appliance;
use App\Models\Device;
use App\Models\EBike;
use App\Models\Meter\Meter;
use App\Models\SolarHomeSystem;
use App\Plugins\BulkRegistration\Helpers\CsvFileParser;
use App\Plugins\OpenPaygoVending\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoVending\Providers\OpenPaygoVendingServiceProvider;
use App\Services\DeviceService;
use App\Services\ImportServices\DeviceImportService;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class OpenPaygoKeyService {
    /** @var list<string> */
    public const array SERIAL_NUMBER_RULES = ['required', 'string', 'min:8', 'max:15'];
    private const string DEFAULT_TOKEN_COUNT = '0';
    private const string DEFAULT_TIME_DIVIDER = '1';

    public function __construct(
        private CsvFileParser $csvFileParser,
        private DeviceService $deviceService,
        private DeviceImportService $deviceImportService,
        private OpenPaygoDeviceConfigurationService $configurationService,
    ) {}

    /**
     * Rows whose serial has no device are listed as unregistered. When a manufacturer
     * and appliance are given, those devices are created instead, but only for rows
     * whose key is accepted.
     *
     * @return array{imported: int, created: int, skipped: list<array{serial: string, reason: string}>, unregistered: list<string>}
     */
    public function importCsv(UploadedFile $file, ?int $manufacturerId = null, ?Appliance $appliance = null): array {
        $rows = $this->csvFileParser->parseCsvFromFilePath($file->getRealPath());
        $imported = 0;
        $created = 0;
        $skipped = [];
        $unregistered = [];

        foreach ($rows as $row) {
            $serial = $this->column($row, 'serial');

            if ($serial === '') {
                $skipped[] = ['serial' => $serial, 'reason' => 'Missing serial.'];
                continue;
            }

            $device = $this->deviceService->getBySerialNumber($serial);

            if (!$device instanceof Device && ($manufacturerId === null || !$appliance instanceof Appliance)) {
                $skipped[] = ['serial' => $serial, 'reason' => 'No device registered with this serial.'];
                $unregistered[] = $serial;
                continue;
            }

            if ($device?->device instanceof Meter) {
                $skipped[] = ['serial' => $serial, 'reason' => 'Not a solar home system or e-bike.'];
                continue;
            }

            $provisioning = [
                'secret_key' => $this->column($row, 'secret_key'),
                'starting_code' => $this->column($row, 'starting_code'),
                'token_count' => $this->column($row, 'token_count', self::DEFAULT_TOKEN_COUNT),
                'time_divider' => $this->column($row, 'time_divider', self::DEFAULT_TIME_DIVIDER),
            ];

            try {
                Validator::validate($provisioning, OpenPaygoDeviceConfigurationService::rules(), OpenPaygoDeviceConfigurationService::messages());

                if ($device instanceof Device) {
                    $this->configurationService->provision($device, $provisioning);
                } else {
                    Validator::validate(['serial' => $serial], ['serial' => self::SERIAL_NUMBER_RULES]);
                    $this->registerDevice($serial, $manufacturerId, $appliance, $provisioning);
                    ++$created;
                }
            } catch (ValidationException $exception) {
                $skipped[] = ['serial' => $serial, 'reason' => $exception->validator->errors()->first()];
                continue;
            }

            ++$imported;
        }

        return ['imported' => $imported, 'created' => $created, 'skipped' => $skipped, 'unregistered' => $unregistered];
    }

    /**
     * @param array{secret_key: string, starting_code: int|string, token_count: int|string, time_divider: int|string} $provisioning
     */
    public function registerDevice(string $serialNumber, int $manufacturerId, Appliance $appliance, array $provisioning): Device {
        return DB::connection('tenant')->transaction(function () use ($serialNumber, $manufacturerId, $appliance, $provisioning): Device {
            $device = $this->deviceImportService->createApplianceDevice($serialNumber, $manufacturerId, $appliance);
            $this->configurationService->provision($device, $provisioning);

            return $device;
        });
    }

    public function keyFileTemplate(): string {
        $example = ['SHS00000001', '0123456789abcdef0123456789abcdef', '123456789', self::DEFAULT_TOKEN_COUNT, self::DEFAULT_TIME_DIVIDER];

        return implode(',', ['serial', 'secret_key', 'starting_code', 'token_count', 'time_divider'])."\n".implode(',', $example)."\n";
    }

    /**
     * Each device carries its key record, or null, as the `openPaygoConfiguration` relation.
     *
     * @return LengthAwarePaginator<int, Device>
     */
    public function paginateManagedDevices(int $perPage): LengthAwarePaginator {
        $devices = Device::query()
            ->where('vending_plugin_slug', OpenPaygoVendingServiceProvider::SLUG)
            ->with(['person', 'device'])
            ->orderByDesc('id')
            ->paginate($perPage)
            ->loadMorph('device', [
                Meter::class => ['manufacturer'],
                SolarHomeSystem::class => ['appliance', 'manufacturer'],
                EBike::class => ['appliance', 'manufacturer'],
            ]);

        $configurations = OpenPaygoDeviceConfiguration::query()
            ->whereIn('device_id', $devices->pluck('id'))
            ->get()
            ->keyBy('device_id');

        foreach ($devices as $device) {
            $device->setRelation('openPaygoConfiguration', $configurations->get($device->id));
        }

        return $devices;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function column(array $row, string $name, string $default = ''): string {
        $value = trim((string) ($row[$name] ?? ''));

        return $value === '' ? $default : $value;
    }
}
