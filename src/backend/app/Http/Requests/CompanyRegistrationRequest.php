<?php

namespace App\Http\Requests;

use App\Rules\InternationalPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class CompanyRegistrationRequest extends FormRequest {
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'name' => ['required'],
            'address' => ['required'],
            'phone' => ['required', new InternationalPhoneNumber()],
            'email' => ['required', 'unique:database_proxies'],
        ];
    }
}
