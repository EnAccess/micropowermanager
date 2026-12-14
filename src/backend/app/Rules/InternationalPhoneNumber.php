<?php

namespace App\Rules;

use Illuminate\Contracts\Validation\ValidationRule;
use libphonenumber\NumberParseException;
use libphonenumber\PhoneNumber;
use libphonenumber\PhoneNumberFormat;
use libphonenumber\PhoneNumberType;
use libphonenumber\PhoneNumberUtil;
use libphonenumber\ValidationResult;

/**
 * Phone numbers are stored in E.164 (see the Address model's E164PhoneNumberCast),
 * so every phone field must carry a country code. Unlike laravel-phone's
 * pass/fail rule, this one tells the user what is wrong with the number.
 */
class InternationalPhoneNumber implements ValidationRule {
    /**
     * @param bool $prefix accept the start of a number, such as `+25884`, which only needs a known country code
     */
    public function __construct(
        private bool $prefix = false,
    ) {}

    public function validate(string $attribute, mixed $value, \Closure $fail): void {
        $util = PhoneNumberUtil::getInstance();
        $number = is_string($value) ? trim($value) : '';

        if (!str_starts_with($number, '+')) {
            $fail('validation.phone.missing_plus')->translate();

            return;
        }

        if ($this->prefix) {
            $this->validatePrefix($number, $fail);

            return;
        }

        try {
            $phone = $util->parse($number);
        } catch (NumberParseException $exception) {
            $fail($exception->getErrorType() === NumberParseException::INVALID_COUNTRY_CODE
                ? 'validation.phone.unknown_country_code'
                : 'validation.phone.not_a_number')->translate();

            return;
        }

        $reason = match ($util->isPossibleNumberWithReason($phone)) {
            ValidationResult::IS_POSSIBLE => $util->isValidNumber($phone) ? null : 'invalid',
            ValidationResult::INVALID_COUNTRY_CODE => 'unknown_country_code',
            ValidationResult::TOO_SHORT, ValidationResult::IS_POSSIBLE_LOCAL_ONLY => 'too_short',
            ValidationResult::TOO_LONG => 'too_long',
            ValidationResult::INVALID_LENGTH => 'invalid_length',
        };

        if ($reason === null) {
            return;
        }

        $fail("validation.phone.{$reason}")->translate([
            'code' => (string) $phone->getCountryCode(),
            'example' => $this->exampleFor($phone),
        ]);
    }

    private function validatePrefix(string $prefix, \Closure $fail): void {
        $digits = str_replace(' ', '', substr($prefix, 1));

        if (!ctype_digit($digits)) {
            $fail('validation.phone.not_a_number')->translate();

            return;
        }

        $nationalPart = '';

        if (PhoneNumberUtil::getInstance()->extractCountryCode($digits, $nationalPart) === 0) {
            $fail('validation.phone.unknown_country_code')->translate();
        }
    }

    private function exampleFor(PhoneNumber $phone): string {
        $util = PhoneNumberUtil::getInstance();
        // Most numbers entered here are customers' mobiles.
        $example = $util->getExampleNumberForType(
            $util->getRegionCodeForCountryCode($phone->getCountryCode()),
            PhoneNumberType::MOBILE,
        );

        return $example instanceof PhoneNumber
            ? $util->format($example, PhoneNumberFormat::INTERNATIONAL)
            : '+'.$phone->getCountryCode().' …';
    }
}
