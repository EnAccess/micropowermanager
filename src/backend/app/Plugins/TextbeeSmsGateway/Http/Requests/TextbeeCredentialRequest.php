<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Requests;

use App\Rules\InternationalPhoneNumber;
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
            'routes.*.prefixes.*' => ['required', 'string', new InternationalPhoneNumber(prefix: true), 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array {
        return [
            'routes.*.device_id' => 'device',
            'routes.*.sim_slot_index' => 'SIM',
            'routes.*.prefixes' => 'prefixes',
            'routes.*.prefixes.*' => 'prefix',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array {
        return [
            'routes.*.prefixes.*.distinct' => 'Each prefix can only belong to one route.',
        ];
    }

    /**
     * Recipients are stored in E.164 without spaces, and routing matches prefixes against them as text.
     */
    protected function prepareForValidation(): void {
        if (!$this->has('routes')) {
            return;
        }

        $this->merge(['routes' => array_map(static function (mixed $route): mixed {
            if (!is_array($route) || !is_array($route['prefixes'] ?? null)) {
                return $route;
            }

            $route['prefixes'] = array_map(static fn (mixed $prefix): mixed => is_string($prefix) ? str_replace(' ', '', $prefix) : $prefix, $route['prefixes']);

            return $route;
        }, $this->array('routes'))]);
    }
}
