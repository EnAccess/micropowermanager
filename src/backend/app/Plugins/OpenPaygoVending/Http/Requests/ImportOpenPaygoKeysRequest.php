<?php

namespace App\Plugins\OpenPaygoVending\Http\Requests;

use App\Models\Appliance;
use Illuminate\Foundation\Http\FormRequest;

class ImportOpenPaygoKeysRequest extends FormRequest {
    public function authorize(): bool {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'csv' => ['required', 'file', 'mimes:csv,txt'],
            'manufacturer_id' => ['nullable', 'integer', 'exists:tenant.manufacturers,id'],
            'appliance_id' => ['required_with:manufacturer_id', 'nullable', 'integer', OpenPaygoDeviceRegistrationRequest::applianceRule()],
        ];
    }

    public function manufacturerId(): ?int {
        return $this->filled('manufacturer_id') ? $this->integer('manufacturer_id') : null;
    }

    public function appliance(): ?Appliance {
        return $this->filled('appliance_id') ? Appliance::query()->findOrFail($this->integer('appliance_id')) : null;
    }
}
