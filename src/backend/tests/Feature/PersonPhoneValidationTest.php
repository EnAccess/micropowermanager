<?php

namespace Tests\Feature;

use App\Models\Person\Person;
use Database\Factories\UserFactory;
use Tests\CreateEnvironments;
use Tests\TestCase;

class PersonPhoneValidationTest extends TestCase {
    use CreateEnvironments;

    public function testCreatingCustomerWithInvalidPhoneExplainsWhy(): void {
        $user = UserFactory::new()->create();
        $this->user = $user;
        $this->assignRole($user, 'admin');
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);

        $response = $this->actingAs($user)->postJson('/api/people', [
            'name' => 'Asha',
            'surname' => 'Mussa',
            'city_id' => $this->city->id,
            'phone' => '+49 1234',
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors([
            'phone' => 'The phone number is not a valid +49 number. Check the digits after +49, e.g. +49 1512 3456789.',
        ]);
        $this->assertSame(0, Person::query()->where('name', 'Asha')->count());
    }

    public function testCreatingCustomerStoresPhoneInInternationalFormat(): void {
        $user = UserFactory::new()->create();
        $this->user = $user;
        $this->assignRole($user, 'admin');
        $this->createCluster(1);
        $this->createMiniGrid(1);
        $this->createCity(1);

        $response = $this->actingAs($user)->postJson('/api/people', [
            'name' => 'Asha',
            'surname' => 'Mussa',
            'city_id' => $this->city->id,
            'phone' => '+255 712 345 678',
        ]);

        $response->assertStatus(201);
        $person = Person::query()->where('name', 'Asha')->firstOrFail();
        $this->assertSame('+255712345678', (string) $person->addresses()->firstOrFail()->phone);
    }
}
