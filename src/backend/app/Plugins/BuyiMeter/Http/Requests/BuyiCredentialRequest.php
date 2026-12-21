<?php

namespace App\Plugins\BuyiMeter\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BuyiCredentialRequest extends FormRequest {
    /**
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'api_url' => ['required', 'url'],
            // An AES-128 key, written as hexadecimal characters.
            'secret_key' => ['required', 'string', 'regex:/^[0-9A-Fa-f]{32}$/'],
            'sgc' => ['required', 'integer', 'min:0'],
            'ti' => ['required', 'integer', 'min:0'],
            'krn' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array{api_url: string, secret_key: string, sgc: int, ti: int, krn: int}
     */
    public function credentials(): array {
        return [
            'api_url' => $this->string('api_url')->toString(),
            'secret_key' => $this->string('secret_key')->toString(),
            'sgc' => $this->integer('sgc'),
            'ti' => $this->integer('ti'),
            'krn' => $this->integer('krn'),
        ];
    }
}
