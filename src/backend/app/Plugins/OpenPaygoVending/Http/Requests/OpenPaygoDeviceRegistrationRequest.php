<?php

namespace App\Plugins\OpenPaygoVending\Http\Requests;

use App\Models\Appliance;
use App\Models\ApplianceType;
use App\Plugins\OpenPaygoVending\Services\OpenPaygoDeviceConfigurationService;
use App\Plugins\OpenPaygoVending\Services\OpenPaygoKeyService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class OpenPaygoDeviceRegistrationRequest extends FormRequest {
    public function authorize(): bool {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'serial_number' => [...OpenPaygoKeyService::SERIAL_NUMBER_RULES, 'unique:tenant.devices,device_serial'],
            'manufacturer_id' => ['required', 'integer', 'exists:tenant.manufacturers,id'],
            'appliance_id' => ['required', 'integer', self::applianceRule()],
            ...OpenPaygoDeviceConfigurationService::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array {
        return [
            'serial_number.unique' => 'This serial number is already registered.',
            ...OpenPaygoDeviceConfigurationService::messages(),
        ];
    }

    /**
     * OpenPAYGO vends time, so only appliances that are registered as a device credited
     * in days can be chosen.
     */
    public static function applianceRule(): Exists {
        return Rule::exists('tenant.appliances', 'id')
            ->whereIn('appliance_type_id', [ApplianceType::APPLIANCE_TYPE_SHS, ApplianceType::APPLIANCE_TYPE_E_BIKE])
            ->withoutTrashed();
    }

    public function appliance(): Appliance {
        return Appliance::query()->findOrFail($this->integer('appliance_id'));
    }
}
