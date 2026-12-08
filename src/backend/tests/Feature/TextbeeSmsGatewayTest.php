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

    public function testPollingFollowsTheCursorAndSkipsMessagesSeenInThePreviousPoll(): void {
        $this->saveCredentials();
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
        $this->assertSame(['direction' => 'received', 'order' => 'asc', 'limit' => 100, 'deviceIds' => self::DEFAULT_DEVICE], $requests[0]->data());
        $this->assertSame('cursor-1', $requests[1]['cursor']);
        $this->assertSame('2026-12-08T10:05:00.000Z', $requests[2]['from']);
    }

    private function saveCredentials(): void {
        $credentialService = $this->app->make(TextbeeCredentialService::class);
        $credential = $credentialService->createCredentials();
        $credentialService->updateCredentials([
            'id' => $credential->id,
            'api_key' => self::API_KEY,
            'device_id' => self::DEFAULT_DEVICE,
            'webhook_secret' => null,
        ]);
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
