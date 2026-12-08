<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Exceptions\MessageNotSentException;
use App\Jobs\MessageProcessor;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\Message;
use App\Plugins\TextbeeSmsGateway\Models\TextbeeMessage;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeCredentialService;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeSmsPollingService;
use App\Services\MessageService;
use Database\Factories\UserFactory;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class TextbeeSmsGatewayTest extends TestCase {
    private const string RECEIVER = '+258841234567';
    private const string MESSAGE = 'Your token is 1234';
    private const string API_KEY = 'test-api-key';
    private const string DEFAULT_DEVICE = 'default-device';

    protected function setUp(): void {
        parent::setUp();

        Cache::flush();
        UserFactory::new()->create(['company_id' => $this->companyId]);
        $this->configureMessagingGateway(TextbeeSmsGatewayServiceProvider::SLUG);
    }

    public function testAnSmsIsSentThroughTextbeeAndMarkedAsSent(): void {
        $this->saveCredentials();
        Http::fake(['api.textbee.dev/*' => Http::response(['data' => ['success' => true, 'smsBatchId' => 'batch-1', 'recipientCount' => 1]])]);

        $this->dispatchedMessageProcessor()->handle();

        $sms = Message::query()->where('receiver', self::RECEIVER)->firstOrFail();
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.textbee.dev/api/v1/gateway/send-sms'
            && $request->hasHeader('x-api-key', self::API_KEY)
            && $request->hasHeader('Idempotency-Key', 'mpm-message-'.$sms->id)
            && $request['recipients'] === [self::RECEIVER]
            && $request['message'] === self::MESSAGE
            && $request['deviceId'] === self::DEFAULT_DEVICE);
        $this->assertSame(Message::STATUS_SENT, $sms->status);
        $textbeeMessage = $sms->providerMessage;
        $this->assertInstanceOf(TextbeeMessage::class, $textbeeMessage);
        $this->assertSame('batch-1', $textbeeMessage->external_message_id);
        $this->assertSame('pending', $textbeeMessage->external_status);
    }

    public function testARefusedSmsIsMarkedAsFailedWithTheReasonTextbeeGave(): void {
        $this->saveCredentials();
        Http::fake(['api.textbee.dev/*' => Http::response(['success' => false, 'error' => 'No enabled device found.'], 400)]);

        $this->assertSmsFailsWith('TextBee refused the request (400): No enabled device found.');
    }

    public function testAnSmsFailsWhenTextbeeCannotBeReached(): void {
        $this->saveCredentials();
        Http::fake(['api.textbee.dev/*' => fn () => throw new ConnectionException('Connection timed out')]);

        $this->assertSmsFailsWith('TextBee could not be reached: Connection timed out');
    }

    public function testTheLongestMatchingPrefixPicksTheDeviceAndSim(): void {
        $this->saveCredentials([
            ['prefix' => '+258', 'device_id' => 'phone-a', 'sim_slot_index' => 0],
            ['prefix' => '+25884', 'device_id' => 'phone-b', 'sim_slot_index' => 1],
        ]);
        $this->fakeAcceptedSend();

        $this->dispatchedMessageProcessor()->handle();

        Http::assertSent(fn (Request $request): bool => $request['deviceId'] === 'phone-b' && $request['simSlotIndex'] === 1);
    }

    public function testANumberMatchingNoRouteIsSentFromTheDefaultDeviceAndItsDefaultSim(): void {
        $this->saveCredentials([['prefix' => '+25886', 'device_id' => 'phone-b', 'sim_slot_index' => 1]]);
        $this->fakeAcceptedSend();

        $this->dispatchedMessageProcessor()->handle();

        Http::assertSent(fn (Request $request): bool => $request['deviceId'] === self::DEFAULT_DEVICE && !isset($request['simSlotIndex']));
    }

    public function testARouteWithoutASimLeavesTheChoiceOfSimToThePhone(): void {
        $this->saveCredentials([['prefix' => '+25884', 'device_id' => 'phone-a', 'sim_slot_index' => null]]);
        $this->fakeAcceptedSend();

        $this->dispatchedMessageProcessor()->handle();

        Http::assertSent(fn (Request $request): bool => $request['deviceId'] === 'phone-a' && !isset($request['simSlotIndex']));
    }

    public function testRoutesAreSavedWithTheCredentials(): void {
        $routes = [
            ['prefix' => '+25884', 'device_id' => 'phone-a', 'sim_slot_index' => 0],
            ['prefix' => '+25885', 'device_id' => 'phone-a', 'sim_slot_index' => 0],
        ];

        $response = $this->putCredentials(['routes' => $routes]);

        $response->assertOk();
        $response->assertJsonPath('data.device_id', self::DEFAULT_DEVICE);
        $this->assertEquals($routes, $response->json('data.routes'));
        $this->assertEquals($routes, $this->app->make(TextbeeCredentialService::class)->getCredentials()?->routes);
    }

    public function testAPrefixCanOnlyBelongToOneRoute(): void {
        $response = $this->putCredentials(['routes' => [
            ['prefix' => '+25884', 'device_id' => 'phone-a', 'sim_slot_index' => 0],
            ['prefix' => '+25884', 'device_id' => 'phone-b', 'sim_slot_index' => 1],
        ]]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['routes.1.prefix' => 'Each prefix can only belong to one route.']);
    }

    public function testAPrefixWithoutTheCountryCodeIsRejected(): void {
        $response = $this->putCredentials(['routes' => [['prefix' => '84', 'device_id' => 'phone-a', 'sim_slot_index' => 0]]]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['routes.0.prefix' => 'The prefix number must start with + and the country code, e.g. +255 712 345 678.']);
    }

    public function testAPrefixWithAnUnknownCountryCodeIsRejected(): void {
        $response = $this->putCredentials(['routes' => [['prefix' => '+999', 'device_id' => 'phone-a', 'sim_slot_index' => 0]]]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['routes.0.prefix' => 'The prefix number does not start with a known country code, e.g. +255 for Tanzania.']);
    }

    public function testAPrefixIsSavedWithoutSpaces(): void {
        $response = $this->putCredentials(['routes' => [['prefix' => '+258 84', 'device_id' => 'phone-a', 'sim_slot_index' => 0]]]);

        $response->assertOk();
        $response->assertJsonPath('data.routes.0.prefix', '+25884');
    }

    public function testARouteWithoutADeviceIsRejected(): void {
        $response = $this->putCredentials(['routes' => [['prefix' => '+25884', 'device_id' => null, 'sim_slot_index' => null]]]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['routes.0.device_id' => 'The device field is required.']);
        $response->assertJsonMissingValidationErrors('routes.0.sim_slot_index');
    }

    public function testASimSlotOutsideTextbeesRangeIsRejected(): void {
        $response = $this->putCredentials(['routes' => [['prefix' => '+25884', 'device_id' => 'phone-a', 'sim_slot_index' => 8]]]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('routes.0.sim_slot_index');
    }

    public function testDevicesAreListedWithTheirSimsForTheSavedApiKey(): void {
        $this->saveCredentials();
        Http::fake(['api.textbee.dev/*' => Http::response(['data' => [[
            '_id' => 'phone-a',
            'name' => 'Office phone',
            'brand' => 'Samsung',
            'model' => 'A14',
            'enabled' => true,
            'isDefault' => true,
            'lastHeartbeat' => '2026-12-08T10:00:00.000Z',
            'simInfo' => ['sims' => [
                ['simSlotIndex' => 0, 'carrierName' => 'Vodacom', 'displayName' => 'SIM 1'],
                ['simSlotIndex' => 1, 'carrierName' => 'Movitel', 'displayName' => 'SIM 2'],
            ]],
        ]]])]);

        $response = $this->actingAs(UserFactory::new()->create())->getJson('/api/textbee-sms-gateway/credential/devices');

        $response->assertOk();
        $response->assertExactJson(['data' => [[
            'id' => 'phone-a',
            'name' => 'Office phone',
            'model' => 'Samsung A14',
            'enabled' => true,
            'is_default' => true,
            'last_heartbeat' => '2026-12-08T10:00:00.000Z',
            'sims' => [
                ['slot_index' => 0, 'carrier_name' => 'Vodacom', 'display_name' => 'SIM 1'],
                ['slot_index' => 1, 'carrier_name' => 'Movitel', 'display_name' => 'SIM 2'],
            ],
        ]]]);
        Http::assertSent(fn (Request $request): bool => $request->url() === 'https://api.textbee.dev/api/v1/gateway/devices'
            && $request->hasHeader('x-api-key', self::API_KEY));
    }

    public function testListingDevicesWithARefusedApiKeyShowsTextbeesReason(): void {
        $this->saveCredentials();
        Http::fake(['api.textbee.dev/*' => Http::response(['error' => 'Unauthorized', 'code' => 'AUTH_INVALID'], 401)]);

        $response = $this->actingAs(UserFactory::new()->create())->getJson('/api/textbee-sms-gateway/credential/devices');

        $response->assertStatus(502);
        $response->assertExactJson(['message' => 'TextBee refused the request (401): Unauthorized']);
    }

    public function testDevicesCannotBeListedBeforeAnApiKeyIsSaved(): void {
        Http::fake();

        $response = $this->actingAs(UserFactory::new()->create())->getJson('/api/textbee-sms-gateway/credential/devices');

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['api_key' => 'Save the API key before loading devices.']);
        Http::assertNothingSent();
    }

    public function testTheApiKeyCanBeSavedBeforeADeviceIsChosen(): void {
        $response = $this->putCredentials(['device_id' => null, 'routes' => []]);

        $response->assertOk();
        $response->assertJsonPath('data.api_key', self::API_KEY);
        $response->assertJsonPath('data.device_id', null);
    }

    public function testPollingFollowsTheCursorAndSkipsMessagesSeenInThePreviousPoll(): void {
        $this->saveCredentials([['prefix' => '+25886', 'device_id' => 'phone-b', 'sim_slot_index' => 1]]);
        Http::fake(['api.textbee.dev/*' => Http::sequence()
            ->push($this->receivedPage([$this->receivedSms('sms-1', '2026-12-08T10:00:00.000Z')], 'cursor-1', true))
            ->push($this->receivedPage([$this->receivedSms('sms-2', '2026-12-08T10:05:00.000Z')], null, false))
            ->push($this->receivedPage([
                $this->receivedSms('sms-2', '2026-12-08T10:05:00.000Z'),
                $this->receivedSms('sms-3', '2026-12-08T10:05:00.000Z'),
            ], null, false)),
        ]);
        $pollingService = $this->app->make(TextbeeSmsPollingService::class);

        $firstPoll = $pollingService->fetchNewMessages();
        $secondPoll = $pollingService->fetchNewMessages();

        $this->assertSame(['body sms-1', 'body sms-2'], array_column($firstPoll, 'body'));
        $this->assertSame(['body sms-3'], array_column($secondPoll, 'body'));
        $requests = Http::recorded()->map(fn (array $pair): Request => $pair[0])->values();
        $this->assertStringStartsWith('https://api.textbee.dev/api/v1/gateway/messages?', $requests[0]->url());
        $this->assertSame(['direction' => 'received', 'order' => 'asc', 'limit' => 100, 'deviceIds' => self::DEFAULT_DEVICE.',phone-b'], $requests[0]->data());
        $this->assertSame('cursor-1', $requests[1]['cursor']);
        $this->assertSame('2026-12-08T10:05:00.000Z', $requests[2]['from']);
    }

    /**
     * @param list<array{prefix: string, device_id: string, sim_slot_index: int|null}> $routes
     */
    private function saveCredentials(array $routes = []): void {
        $credentialService = $this->app->make(TextbeeCredentialService::class);
        $credential = $credentialService->createCredentials();
        $credentialService->updateCredentials([
            'id' => $credential->id,
            'api_key' => self::API_KEY,
            'device_id' => self::DEFAULT_DEVICE,
            'routes' => $routes,
            'webhook_secret' => null,
        ]);
    }

    /**
     * @param array<string, mixed> $overrides
     */
    private function putCredentials(array $overrides): TestResponse {
        $credential = $this->app->make(TextbeeCredentialService::class)->createCredentials();

        return $this->actingAs(UserFactory::new()->create())->putJson('/api/textbee-sms-gateway/credential', [
            'id' => $credential->id,
            'api_key' => self::API_KEY,
            'device_id' => self::DEFAULT_DEVICE,
            ...$overrides,
        ]);
    }

    private function fakeAcceptedSend(): void {
        Http::fake(['api.textbee.dev/*' => Http::response(['data' => ['success' => true, 'smsBatchId' => 'batch-1']])]);
    }

    /**
     * @param list<array<string, string>> $messages
     *
     * @return array<string, mixed>
     */
    private function receivedPage(array $messages, ?string $nextCursor, bool $hasMore): array {
        return ['data' => $messages, 'meta' => ['limit' => 100, 'nextCursor' => $nextCursor, 'hasMore' => $hasMore]];
    }

    /**
     * @return array<string, string>
     */
    private function receivedSms(string $id, string $createdAt): array {
        return ['_id' => $id, 'sender' => '+258861234567', 'message' => 'body '.$id, 'status' => 'received', 'createdAt' => $createdAt];
    }

    private function assertSmsFailsWith(string $reason): void {
        $job = $this->dispatchedMessageProcessor();

        try {
            $job->handle();
            $this->fail('The gateway failure should propagate so the queue can retry it.');
        } catch (MessageNotSentException $exception) {
            $job->failed($exception);
        }

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_FAILED,
            'error_message' => $reason,
        ], 'tenant');
    }

    private function dispatchedMessageProcessor(): MessageProcessor {
        Queue::fake();

        app()->make(MessageService::class)->send(
            ['message' => self::MESSAGE, 'phone' => self::RECEIVER],
            MessageTypes::MANUAL,
            MessageConfigs::class
        );

        $job = Queue::pushed(MessageProcessor::class)->first();

        if (!$job instanceof MessageProcessor) {
            $this->fail('Sending a message should queue a MessageProcessor.');
        }

        return $job;
    }
}
