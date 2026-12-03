<?php

namespace App\Http\Requests;

use App\Rules\InternationalPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class AndroidAppRequest extends FormRequest {
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'name' => ['required', 'min:3'],
            'surname' => ['required', 'min:3'],
            'phone' => ['required', new InternationalPhoneNumber(), 'numeric'],
            'tariff_id' => ['required'],
            'geo_points' => ['required'],
            'serial_number' => ['required', 'string'],
            'manufacturer' => ['required'],
            'meter_type' => ['required'],
        ];
    }
}
