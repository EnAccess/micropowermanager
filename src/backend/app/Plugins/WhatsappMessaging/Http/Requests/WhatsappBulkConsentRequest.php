<?php

declare(strict_types=1);

namespace App\Plugins\WhatsappMessaging\Http\Requests;

use App\Plugins\WhatsappMessaging\Models\WhatsappConsentLog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WhatsappBulkConsentRequest extends FormRequest {
    public function authorize(): bool {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array {
        return [
            'action' => ['required', 'string', Rule::in([WhatsappConsentLog::ACTION_OPT_IN, WhatsappConsentLog::ACTION_OPT_OUT])],
            'person_ids' => ['required', 'array', 'min:1', 'max:500'],
            'person_ids.*' => ['integer', 'distinct'],
            'consent_note' => [
                'nullable',
                'string',
                'max:500',
                Rule::requiredIf(fn (): bool => $this->string('action')->toString() === WhatsappConsentLog::ACTION_OPT_IN),
            ],
        ];
    }

    /**
     * @return list<int>
     */
    public function personIds(): array {
        /** @var array<int, int|string> $rawIds */
        $rawIds = $this->validated()['person_ids'] ?? [];

        return array_values(array_map(static fn (int|string $id): int => (int) $id, $rawIds));
    }
}
