<?php

namespace App\Plugins\OpenPaygoVending\Services;

use App\Models\Device;
use App\Plugins\OpenPaygoVending\Models\OpenPaygoDeviceConfiguration;
use App\Plugins\OpenPaygoVending\Providers\OpenPaygoVendingServiceProvider;
use App\Services\DeviceControlService;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Owns the secret key, starting code and token count of each OpenPAYGO device. The
 * key file import and the registration form both store them here, so a device is
 * accepted under the same rules and becomes vendable the same way from either.
 */
class OpenPaygoDeviceConfigurationService {
    public const int MAXIMUM_COUNTER = 65535;

    public function __construct(private DeviceControlService $deviceControlService) {}

    /**
     * The token count stops short of the maximum so that a new device can be issued
     * at least one token of every type.
     *
     * @return array<string, list<string>>
     */
    public static function rules(): array {
        return [
            'secret_key' => ['required', 'string', 'regex:/\A[0-9a-fA-F]{32}\z/'],
            'starting_code' => ['required', 'integer', 'min:1', 'max:999999999'],
            'token_count' => ['required', 'integer', 'min:0', 'max:65533'],
            'time_divider' => ['required', 'integer', 'min:1', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array {
        return ['secret_key.regex' => 'The secret key must be exactly 32 hexadecimal characters.'];
    }

    /**
     * Stores values that satisfy {@see self::rules()} and makes OpenPAYGO the device's
     * vending provider, together or not at all.
     *
     * @param array{secret_key: string, starting_code: int|string, token_count: int|string, time_divider: int|string} $provisioning
     */
    public function provision(Device $device, array $provisioning): void {
        DB::connection('tenant')->transaction(function () use ($device, $provisioning): void {
            $configuration = OpenPaygoDeviceConfiguration::query()
                ->where('device_id', $device->id)
                ->lockForUpdate()
                ->first() ?? new OpenPaygoDeviceConfiguration(['device_id' => $device->id]);

            // Every issued token advances the count, so for a key already on file the given
            // count is outdated and going back to it would repeat tokens the device has used.
            if (!$configuration->exists || $this->isDifferentKey($configuration, $provisioning['secret_key'])) {
                $configuration->next_counter = (int) $provisioning['token_count'];
            }

            $configuration->secret_key_hex = Crypt::encryptString($provisioning['secret_key']);
            $configuration->starting_code = (int) $provisioning['starting_code'];
            $configuration->time_divider = (int) $provisioning['time_divider'];
            $configuration->save();

            $this->deviceControlService->updateVendingPlugin($device, OpenPaygoVendingServiceProvider::SLUG);
            $this->deviceControlService->refreshManufacturerMapping($device);
        });
    }

    /**
     * A stored key becomes unreadable when APP_KEY changes, and importing the keys again
     * is how to recover from that, so an unreadable key counts as the same one.
     */
    private function isDifferentKey(OpenPaygoDeviceConfiguration $configuration, string $secretKey): bool {
        try {
            $storedKey = Crypt::decryptString($configuration->secret_key_hex);
        } catch (DecryptException) {
            return false;
        }

        return strcasecmp($storedKey, $secretKey) !== 0;
    }
}
