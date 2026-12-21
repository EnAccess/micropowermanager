<?php

namespace App\Plugins\OpenPaygoManufacturer\Services;

use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Models\Device;
use App\Plugins\OpenPaygoManufacturer\Exceptions\OpenPaygoDeviceConfigurationException;
use App\Plugins\OpenPaygoManufacturer\Exceptions\OpenPaygoWebserverException;
use App\Plugins\OpenPaygoManufacturer\Http\Clients\OpenPaygoWebserverClient;
use App\Plugins\OpenPaygoManufacturer\Models\OpenPaygoDeviceConfiguration;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class OpenPaygoIssuanceService {
    public const string ADD_TIME = 'ADD_TIME';

    public const string SET_TIME = 'SET_TIME';

    public const string DISABLE_PAYG = 'DISABLE_PAYG';

    public function __construct(private OpenPaygoWebserverClient $webserverClient) {}

    public function addTime(Device $device, float $creditDays): string {
        return $this->generate($device, self::ADD_TIME, fn (OpenPaygoDeviceConfiguration $configuration): int => $this->creditValue($creditDays, $configuration->time_divider));
    }

    public function setTime(Device $device): string {
        return $this->generate($device, self::SET_TIME, fn (): int => 0);
    }

    public function disablePayg(Device $device): string {
        return $this->generate($device, self::DISABLE_PAYG, fn (): ?int => null);
    }

    /**
     * Holds the configuration row lock while asking the webserver, so a device's tokens get
     * consecutive counters. A token is fully determined by secret, starting code, counter, type
     * and value: when anything fails before commit the counter stays put and a retry produces
     * the same token, so no intermediate state has to be recorded.
     *
     * @param \Closure(OpenPaygoDeviceConfiguration): ?int $value
     */
    private function generate(Device $device, string $tokenType, \Closure $value): string {
        return DB::connection('tenant')->transaction(function () use ($device, $tokenType, $value): string {
            $configuration = OpenPaygoDeviceConfiguration::query()
                ->where('device_id', $device->getKey())
                ->lockForUpdate()
                ->first();
            if ($configuration === null) {
                throw new OpenPaygoDeviceConfigurationException('OpenPAYGO configuration is missing for this device.');
            }

            $counter = $configuration->next_counter;
            $expectedNextCounter = $this->expectedNextCounter($counter, $tokenType);
            if ($expectedNextCounter > OpenPaygoDeviceConfigurationService::MAXIMUM_COUNTER) {
                throw new OpenPaygoDeviceConfigurationException('OpenPAYGO counter is exhausted for this device.');
            }

            try {
                $secretKeyHex = Crypt::decryptString($configuration->secret_key_hex);
            } catch (\Throwable) {
                throw new OpenPaygoDeviceConfigurationException('OpenPAYGO secret could not be decrypted.');
            }

            $payload = [
                'secretKeyHex' => $secretKeyHex,
                'startingCode' => $configuration->starting_code,
                'counter' => $counter,
                'tokenType' => $tokenType,
            ];
            $tokenValue = $value($configuration);
            if ($tokenValue !== null) {
                $payload['value'] = $tokenValue;
            }

            $generated = $this->webserverClient->generateToken($payload);
            if ($generated['nextCounter'] !== $expectedNextCounter) {
                throw new OpenPaygoWebserverException('OpenPAYGO webserver returned an invalid next counter.');
            }

            $configuration->next_counter = $generated['nextCounter'];
            $configuration->save();

            return $generated['token'];
        });
    }

    private function expectedNextCounter(int $counter, string $tokenType): int {
        $isOdd = $counter % 2 === 1;
        if ($tokenType === self::ADD_TIME) {
            return $counter + ($isOdd ? 1 : 2);
        }

        return $counter + ($isOdd ? 2 : 1);
    }

    private function creditValue(float $creditDays, ?int $timeDivider): int {
        if (!is_finite($creditDays) || $creditDays <= 0 || floor($creditDays) !== $creditDays) {
            throw new ApiCallDoesNotSupportedException('OpenPAYGO credit issuance requires positive whole credit days calculated by MPM.');
        }

        if ($timeDivider === null || $timeDivider < 1 || $timeDivider > 255) {
            throw new OpenPaygoDeviceConfigurationException('OpenPAYGO time divider is missing or invalid; configure an integer from 1 to 255 for this device.');
        }

        // The OpenPAYGO token customization specification defines each unit as 1 / divider day.
        $value = $creditDays * $timeDivider;
        if ($value > 995) {
            throw new ApiCallDoesNotSupportedException('Calculated OpenPAYGO credit must convert to an integer value from 1 to 995.');
        }

        return (int) $value;
    }
}
