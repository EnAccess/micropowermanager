<?php

namespace Tests\Feature;

use App\Models\Person\Person;
use App\Models\User;
use App\Plugins\WhatsappMessaging\Models\WhatsappConsentLog;
use App\Plugins\WhatsappMessaging\Models\WhatsappContact;
use Database\Factories\Address\AddressFactory;
use Database\Factories\Person\PersonFactory;
use Database\Factories\UserFactory;
use Tests\RefreshMultipleDatabases;
use Tests\TestCase;

class WhatsappContactControllerTest extends TestCase {
    use RefreshMultipleDatabases;

    private const string PHONE = '+255712345678';

    private User $user;

    protected function setUp(): void {
        parent::setUp();
        $this->user = UserFactory::new()->create();
    }

    public function testOptInWithoutConsentNoteReturns422(): void {
        $person = $this->createCustomerWithPrimaryPhone();

        $response = $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-in', $person->id));

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('consent_note');
        $this->assertSame(0, WhatsappContact::query()->count());
    }

    public function testOptInAlwaysUsesPrimaryPhoneAndLogsOperator(): void {
        $person = $this->createCustomerWithPrimaryPhone();

        $response = $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-in', $person->id), [
                'phone' => '+255787654321',
                'consent_note' => 'Agreed on the registration form',
            ]);

        $response->assertCreated();
        $response->assertJsonPath('data.phone', self::PHONE);
        $response->assertJsonPath('data.person_id', $person->id);
        $response->assertJsonPath('data.opt_in_status', WhatsappContact::OPT_IN_STATUS_OPTED_IN);
        $response->assertJsonCount(1, 'data.consent_logs');

        $log = WhatsappConsentLog::query()->sole();
        $this->assertSame(WhatsappConsentLog::SOURCE_OPERATOR, $log->source);
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame('Agreed on the registration form', $log->raw_message);
    }

    public function testOptInWithoutPrimaryPhoneReturns422(): void {
        $person = PersonFactory::new()->create();

        $response = $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-in', $person->id), [
                'consent_note' => 'Agreed in person',
            ]);

        $response->assertStatus(422);
        $response->assertJsonPath('message', 'The customer has no primary phone number. Add a phone number to an address in the customer\'s Address section and mark it as Primary.');
        $this->assertSame(0, WhatsappContact::query()->count());
    }

    public function testOptOutAfterOptInReturnsNewestConsentLogFirst(): void {
        $person = $this->createCustomerWithPrimaryPhone();
        $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-in', $person->id), [
                'consent_note' => 'Agreed in person',
            ]);

        $response = $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-out', $person->id));

        $response->assertStatus(200);
        $response->assertJsonPath('data.opt_in_status', WhatsappContact::OPT_IN_STATUS_OPTED_OUT);
        $response->assertJsonCount(2, 'data.consent_logs');
        $response->assertJsonPath('data.consent_logs.0.action', WhatsappConsentLog::ACTION_OPT_OUT);
        $response->assertJsonPath('data.consent_logs.0.user.name', $this->user->name);
    }

    public function testShowReturnsNullWhenCustomerHasNoContact(): void {
        $person = $this->createCustomerWithPrimaryPhone();

        $response = $this->actingAs($this->user)
            ->getJson(sprintf('/api/whatsapp-messaging/contacts/%d', $person->id));

        $response->assertStatus(200);
        $response->assertExactJson(['data' => null]);
        $this->assertSame(0, WhatsappContact::query()->count());
    }

    public function testShowReturnsStatusAndConsentHistoryOfPrimaryPhone(): void {
        $person = $this->createCustomerWithPrimaryPhone();
        $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-in', $person->id), [
                'consent_note' => 'Agreed in person',
            ]);

        $response = $this->actingAs($this->user)
            ->getJson(sprintf('/api/whatsapp-messaging/contacts/%d', $person->id));

        $response->assertStatus(200);
        $response->assertJsonPath('data.phone', self::PHONE);
        $response->assertJsonPath('data.opt_in_status', WhatsappContact::OPT_IN_STATUS_OPTED_IN);
        $response->assertJsonCount(1, 'data.consent_logs');
        $response->assertJsonPath('data.consent_logs.0.raw_message', 'Agreed in person');
    }

    public function testIndexListsCustomersWithSearchAndStatusFilters(): void {
        $optedInPerson = $this->createCustomerWithPrimaryPhone('+255712345601', 'Alice', 'Kato');
        $optedOutPerson = $this->createCustomerWithPrimaryPhone('+255712345602', 'Bob', 'Juma');
        $pendingPerson = $this->createCustomerWithPrimaryPhone('+255712345603', 'Carol', 'Moshi');

        $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-in', $optedInPerson->id), [
                'consent_note' => 'Signed form',
            ]);
        $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-out', $optedOutPerson->id), [
                'consent_note' => 'Requested pause',
            ]);

        $allResponse = $this->actingAs($this->user)->getJson('/api/whatsapp-messaging/contacts');
        $allResponse->assertStatus(200);
        $allResponse->assertJsonPath('meta.total', 3);

        $optedInResponse = $this->actingAs($this->user)->getJson('/api/whatsapp-messaging/contacts?status=opted_in');
        $optedInResponse->assertStatus(200);
        $optedInResponse->assertJsonCount(1, 'data');
        $optedInResponse->assertJsonPath('data.0.person_id', $optedInPerson->id);
        $optedInResponse->assertJsonPath('data.0.latest_consent_log.raw_message', 'Signed form');

        $pendingResponse = $this->actingAs($this->user)->getJson('/api/whatsapp-messaging/contacts?status=pending');
        $pendingResponse->assertStatus(200);
        $pendingResponse->assertJsonCount(1, 'data');
        $pendingResponse->assertJsonPath('data.0.person_id', $pendingPerson->id);
        $this->assertNull($pendingResponse->json('data.0.opt_in_status'));

        $searchResponse = $this->actingAs($this->user)->getJson('/api/whatsapp-messaging/contacts?search=255712345602');
        $searchResponse->assertStatus(200);
        $searchResponse->assertJsonCount(1, 'data');
        $searchResponse->assertJsonPath('data.0.person_id', $optedOutPerson->id);
    }

    public function testStatsReturnsCustomerConsentCounts(): void {
        $optedInPerson = $this->createCustomerWithPrimaryPhone('+255712345611');
        $optedOutPerson = $this->createCustomerWithPrimaryPhone('+255712345612');
        $this->createCustomerWithPrimaryPhone('+255712345613');

        $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-in', $optedInPerson->id), [
                'consent_note' => 'Paper consent',
            ]);
        $this->actingAs($this->user)
            ->postJson(sprintf('/api/whatsapp-messaging/contacts/%d/opt-out', $optedOutPerson->id));

        $response = $this->actingAs($this->user)->getJson('/api/whatsapp-messaging/contacts/stats');

        $response->assertStatus(200);
        $response->assertJsonPath('data.total_customers', 3);
        $response->assertJsonPath('data.opted_in', 1);
        $response->assertJsonPath('data.opted_out', 1);
        $response->assertJsonPath('data.pending', 1);
    }

    public function testBulkOptInRequiresConsentNoteAndSkipsCustomersWithoutPrimaryPhone(): void {
        $first = $this->createCustomerWithPrimaryPhone('+255712345621', 'First', 'Customer');
        $withoutPhone = PersonFactory::new()->create(['name' => 'NoPhone', 'surname' => 'Customer']);

        $validationError = $this->actingAs($this->user)->postJson('/api/whatsapp-messaging/contacts/bulk', [
            'action' => WhatsappConsentLog::ACTION_OPT_IN,
            'person_ids' => [$first->id],
        ]);
        $validationError->assertStatus(422);
        $validationError->assertJsonValidationErrors('consent_note');

        $response = $this->actingAs($this->user)->postJson('/api/whatsapp-messaging/contacts/bulk', [
            'action' => WhatsappConsentLog::ACTION_OPT_IN,
            'person_ids' => [$first->id, $withoutPhone->id],
            'consent_note' => 'Community registration drive',
        ]);

        $response->assertStatus(200);
        $response->assertJsonPath('data.updated_count', 1);
        $response->assertJsonPath('data.unchanged_count', 0);
        $response->assertJsonCount(1, 'data.skipped_without_phone');
        $response->assertJsonPath('data.skipped_without_phone.0.person_id', $withoutPhone->id);

        $contact = WhatsappContact::query()->where('person_id', $first->id)->sole();
        $this->assertSame(WhatsappContact::OPT_IN_STATUS_OPTED_IN, $contact->opt_in_status);
        $this->assertSame('Community registration drive', $contact->consentLogs()->sole()->raw_message);
    }

    private function createCustomerWithPrimaryPhone(
        string $phone = self::PHONE,
        string $name = 'Test',
        string $surname = 'Customer',
    ): Person {
        $person = PersonFactory::new()->create([
            'name' => $name,
            'surname' => $surname,
        ]);
        $address = AddressFactory::new()->make(['phone' => $phone, 'is_primary' => 1]);
        $address->owner()->associate($person);
        $address->save();

        return $person;
    }
}
