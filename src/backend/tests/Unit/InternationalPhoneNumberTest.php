<?php

namespace Tests\Unit;

use App\Rules\InternationalPhoneNumber;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class InternationalPhoneNumberTest extends TestCase {
    /**
     * @return array<string, array{string}>
     */
    public static function validNumbers(): array {
        return [
            'Tanzania mobile' => ['+255712345678'],
            'Tanzania mobile with spaces' => ['+255 712 345 678'],
            'Nigeria mobile' => ['+2348063608476'],
            'United States' => ['+1 731 463 6005'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidNumbers(): array {
        return [
            'local format' => ['0712345678', 'The phone number must start with + and the country code, e.g. +255 712 345 678.'],
            'plus only' => ['+', 'The phone number must be a + followed by digits, e.g. +255 712 345 678.'],
            'unknown country code' => ['+999 123456', 'The phone number does not start with a known country code, e.g. +255 for Tanzania.'],
            'too short' => ['+255 123', 'The phone number is too short for a +255 number, e.g. +255 621 234 567.'],
            'too long' => ['+255 7123456789012', 'The phone number is too long for a +255 number, e.g. +255 621 234 567.'],
            'unassigned prefix' => ['+49 1234', 'The phone number is not a valid +49 number. Check the digits after +49, e.g. +49 1512 3456789.'],
        ];
    }

    /**
     * @return array<string, array{string}>
     */
    public static function validPrefixes(): array {
        return [
            'country and network' => ['+25884'],
            'with a space' => ['+258 84'],
            'whole country' => ['+258'],
            'one-digit country code' => ['+1'],
        ];
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function invalidPrefixes(): array {
        return [
            'national prefix' => ['84', 'The phone number must start with + and the country code, e.g. +255 712 345 678.'],
            'letters' => ['+25a', 'The phone number must be a + followed by digits, e.g. +255 712 345 678.'],
            'unknown country code' => ['+999', 'The phone number does not start with a known country code, e.g. +255 for Tanzania.'],
        ];
    }

    #[DataProvider('validNumbers')]
    public function testItAcceptsValidInternationalNumbers(string $number): void {
        $validator = Validator::make(['phone' => $number], ['phone' => [new InternationalPhoneNumber()]]);

        $this->assertTrue($validator->passes(), $validator->errors()->first('phone'));
    }

    #[DataProvider('invalidNumbers')]
    public function testItExplainsWhyANumberIsInvalid(string $number, string $message): void {
        $validator = Validator::make(['phone' => $number], ['phone' => [new InternationalPhoneNumber()]]);

        $this->assertSame($message, $validator->errors()->first('phone'));
    }

    #[DataProvider('validPrefixes')]
    public function testItAcceptsTheStartOfANumberInPrefixMode(string $prefix): void {
        $validator = Validator::make(['phone' => $prefix], ['phone' => [new InternationalPhoneNumber(prefix: true)]]);

        $this->assertTrue($validator->passes(), $validator->errors()->first('phone'));
    }

    #[DataProvider('invalidPrefixes')]
    public function testItExplainsWhyAPrefixIsInvalid(string $prefix, string $message): void {
        $validator = Validator::make(['phone' => $prefix], ['phone' => [new InternationalPhoneNumber(prefix: true)]]);

        $this->assertSame($message, $validator->errors()->first('phone'));
    }
}
