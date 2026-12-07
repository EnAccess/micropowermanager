<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\MpmPlugin;
use App\Models\Plugins;
use App\Plugins\WhatsappMessaging\Models\WhatsappConsentLog;
use App\Plugins\WhatsappMessaging\Models\WhatsappContact;
use Database\Factories\CityFactory;
use Tests\CreateEnvironments;
use Tests\TestCase;

class PersonWhatsappConsentTest extends TestCase {
    use CreateEnvironments;

    public function testCreatingCustomerWithWhatsappOptInRecordsConsentWhenPluginIsActive(): void {
        $this->createTestData();
        Plugins::query()->create([
            'mpm_plugin_id' => MpmPlugin::WHATSAPP_MESSAGING,
            'status' => Plugins::ACTIVE,
        ]);
        $city = CityFactory::new()->create();

        $response = $this->actingAs($this->user)->postJson('/api/people', [
            'name' => 'Amina',
            'surname' => 'Bakari',
            'phone' => '+255712345689',
            'city_id' => $city->id,
            'is_customer' => true,
            'is_primary' => true,
            'whatsapp_opt_in' => true,
            'whatsapp_consent_note' => 'Agreed at registration desk',
        ]);

        $response->assertCreated();
        $personId = (int) $response->json('data.id');

        $contact = WhatsappContact::query()->where('person_id', $personId)->sole();
        $this->assertSame('+255712345689', $contact->phone);
        $this->assertSame(WhatsappContact::OPT_IN_STATUS_OPTED_IN, $contact->opt_in_status);

        $log = $contact->consentLogs()->sole();
        $this->assertSame(WhatsappConsentLog::ACTION_OPT_IN, $log->action);
        $this->assertSame(WhatsappConsentLog::SOURCE_OPERATOR, $log->source);
        $this->assertSame($this->user->id, $log->user_id);
        $this->assertSame('Agreed at registration desk', $log->raw_message);
    }

    public function testCreatingCustomerSkipsWhatsappConsentWhenPluginIsInactive(): void {
        $this->createTestData();
        $city = CityFactory::new()->create();

        $response = $this->actingAs($this->user)->postJson('/api/people', [
            'name' => 'Juma',
            'surname' => 'Hassan',
            'phone' => '+255712345690',
            'city_id' => $city->id,
            'is_customer' => true,
            'is_primary' => true,
            'whatsapp_opt_in' => true,
        ]);

        $response->assertCreated();
        $this->assertSame(0, WhatsappContact::query()->count());
    }

    public function testUpdatingCustomerWhatsappOptInRecordsOptOutWithoutBreakingPersonUpdate(): void {
        $this->createTestData();
        Plugins::query()->create([
            'mpm_plugin_id' => MpmPlugin::WHATSAPP_MESSAGING,
            'status' => Plugins::ACTIVE,
        ]);
        $city = CityFactory::new()->create();

        $createResponse = $this->actingAs($this->user)->postJson('/api/people', [
            'name' => 'Neema',
            'surname' => 'Saidi',
            'phone' => '+255712345691',
            'city_id' => $city->id,
            'is_customer' => true,
            'is_primary' => true,
            'whatsapp_opt_in' => true,
        ]);
        $personId = (int) $createResponse->json('data.id');

        $updateResponse = $this->actingAs($this->user)->putJson(sprintf('/api/people/%d', $personId), [
            'name' => 'Neema',
            'surname' => 'Updated',
            'whatsapp_opt_in' => false,
            'whatsapp_consent_note' => 'Customer requested SMS only',
        ]);

        $updateResponse->assertOk();
        $updateResponse->assertJsonPath('data.surname', 'Updated');

        $contact = WhatsappContact::query()->where('person_id', $personId)->sole();
        $this->assertSame(WhatsappContact::OPT_IN_STATUS_OPTED_OUT, $contact->opt_in_status);
        $this->assertSame(2, $contact->consentLogs()->count());
        $this->assertSame('Customer requested SMS only', $contact->consentLogs()->latest('id')->first()?->raw_message);
    }
}
