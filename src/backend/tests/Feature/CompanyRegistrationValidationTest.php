<?php

namespace Tests\Feature;

use Tests\TestCase;

class CompanyRegistrationValidationTest extends TestCase {
    public function testRegisteringCompanyWithInvalidPhoneExplainsWhy(): void {
        $response = $this->postJson('/api/companies', [
            'name' => 'Sunny Grid Ltd',
            'address' => 'Dar es Salaam',
            'phone' => '+999 123456',
            'email' => 'sunny-grid@example.com',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'phone' => 'The phone number does not start with a known country code, e.g. +255 for Tanzania.',
        ]);
    }
}
