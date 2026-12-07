<?php

declare(strict_types=1);

namespace App\Plugins\WhatsappMessaging\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WhatsappContactFilterRequest extends FormRequest {
    public function authorize(): bool {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'string', Rule::in(['all', 'opted_in', 'opted_out', 'pending'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }

    public function search(): string {
        return $this->string('search')->trim()->toString();
    }

    public function status(): string {
        return $this->string('status')->trim()->toString() ?: 'all';
    }

    public function perPage(): int {
        return max(1, min(100, $this->integer('per_page', 15)));
    }
}
