<?php

namespace Tests\Feature;

use App\Events\MessageReceivedEvent;
use App\Models\Address\Address;
use App\Models\Message;
use App\Plugins\TextbeeSmsGateway\Models\TextbeeCredential;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use Database\Factories\Address\AddressFactory;
use Database\Factories\Person\PersonFactory;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class TextbeeIncomingSmsTest extends TestCase {
    private string $webhookUrl;
    private string $webhookSecret = 'test-webhook-secret';

    protected function setUp(): void {
        parent::setUp();
        $this->webhookUrl = '/api/textbee-sms-gateway/callback/'.$this->companyId.'/incoming-messages';
    }

    private function createCredentialWithSecret(): void {
        TextbeeCredential::query()->create([
            'api_key' => Crypt::encryptString('test-api-key'),
            'device_id' => Crypt::encryptString('test-device-id'),
            'webhook_secret' => Crypt::encryptString($this->webhookSecret),
        ]);
    }

    private function createCredentialWithoutSecret(): void {
        TextbeeCredential::query()->create([
            'api_key' => Crypt::encryptString('test-api-key'),
            'device_id' => Crypt::encryptString('test-device-id'),
            'webhook_secret' => null,
        ]);
    }

    private function createCustomerAddress(string $phone): Address {
        $person = PersonFactory::new()->create();
        $address = AddressFactory::new()->make(['phone' => $phone]);
        $address->owner()->associate($person);
        $address->save();

        return $address;
    }

    private function buildPayload(string $sender = '+255712345678', string $message = 'Hello from SMS'): array {
        return [
            'smsId' => 'sms-123',
            'sender' => $sender,
            'message' => $message,
            'receivedAt' => '2025-10-05T13:00:35.208Z',
            'deviceId' => 'device-123',
            'webhookSubscriptionId' => 'sub-123',
            'webhookEvent' => 'MESSAGE_RECEIVED',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function signatureHeader(array $payload, ?int $timestamp = null): array {
        $timestamp ??= now()->timestamp;
        $signature = hash_hmac('sha256', $timestamp.'.'.json_encode($payload), $this->webhookSecret);

        return ['X-Textbee-Signature' => 't='.$timestamp.',v1='.$signature];
    }

    public function testValidWebhookCreatesIncomingSmsRecord(): void {
        $this->createCredentialWithSecret();
        $this->createCustomerAddress('+255712345678');
        Event::fake([MessageReceivedEvent::class]);

        $payload = $this->buildPayload();
        $response = $this->postJson($this->webhookUrl, $payload, $this->signatureHeader($payload));

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);

        $this->assertDatabaseHas('messages', [
            'receiver' => '+255712345678',
            'body' => 'Hello from SMS',
            'messaging_plugin_slug' => TextbeeSmsGatewayServiceProvider::SLUG,
            'direction' => Message::DIRECTION_INCOMING,
            'status' => Message::STATUS_DELIVERED,
        ], 'tenant');
    }

    public function testInvalidSignatureReturns401(): void {
        $this->createCredentialWithSecret();

        $payload = $this->buildPayload();

        $response = $this->postJson($this->webhookUrl, $payload, [
            'X-Textbee-Signature' => 't='.now()->timestamp.',v1=invalid-signature',
        ]);

        $response->assertStatus(401);
        $response->assertJson(['status' => 'unauthorized']);
    }

    public function testSignatureOlderThanFiveMinutesReturns401(): void {
        $this->createCredentialWithSecret();

        $payload = $this->buildPayload();

        $response = $this->postJson($this->webhookUrl, $payload, $this->signatureHeader($payload, now()->subSeconds(301)->timestamp));

        $response->assertStatus(401);
    }

    public function testMessageReceivedEventIsDispatched(): void {
        $this->createCredentialWithSecret();
        $this->createCustomerAddress('+255787654321');
        Event::fake([MessageReceivedEvent::class]);

        $payload = $this->buildPayload('+255787654321', 'Test message');
        $response = $this->postJson($this->webhookUrl, $payload, $this->signatureHeader($payload));

        $response->assertStatus(200);

        Event::assertDispatched(MessageReceivedEvent::class, fn (MessageReceivedEvent $event): bool => $event->sender === '+255787654321'
            && $event->body === 'Test message'
            && $event->message instanceof Message);
    }

    public function testWebhookWorksWithoutSecret(): void {
        $this->createCredentialWithoutSecret();
        Event::fake([MessageReceivedEvent::class]);

        $payload = $this->buildPayload();

        $response = $this->postJson($this->webhookUrl, $payload);

        $response->assertStatus(200);
        $response->assertJson(['status' => 'success']);
    }
}
