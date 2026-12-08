<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TextbeeCredentialRequest extends FormRequest {
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'api_key' => ['required', 'string'],
            'device_id' => ['required', 'string'],
            'webhook_secret' => ['nullable', 'string'],
            'routes' => ['present', 'array', 'list'],
            'routes.*.device_id' => ['required', 'string'],
            'routes.*.sim_slot_index' => ['nullable', 'integer', 'between:0,7'],
            'routes.*.prefixes' => ['required', 'array', 'list', 'min:1'],
            'routes.*.prefixes.*' => ['required', 'string', 'regex:/^\+\d+$/', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array {
        return [
            'routes.*.prefixes.*.regex' => 'A prefix starts with + and the country code, for example +25884.',
            'routes.*.prefixes.*.distinct' => 'Each prefix can only belong to one route.',
        ];
    }
}
