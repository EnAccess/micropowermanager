<?php

namespace Tests\Feature;

use App\Exceptions\MessageNotSentException;
use App\Exceptions\MessagingGatewayNotConfiguredException;
use App\Jobs\MessageProcessor;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\MainSettings;
use App\Models\Message;
use App\Models\User;
use App\Plugins\AfricasTalking\AfricasTalkingGateway;
use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\TextbeeSmsGateway;
use App\Plugins\ViberMessaging\Models\ViberCredential;
use App\Plugins\ViberMessaging\Providers\ViberMessagingServiceProvider;
use App\Plugins\ViberMessaging\Services\ViberContactService;
use App\Plugins\ViberMessaging\Services\ViberCredentialService;
use App\Plugins\ViberMessaging\ViberGateway;
use App\Services\MessageService;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Database\ModelIdentifier;
use Illuminate\Queue\Jobs\FakeJob;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\TestCase;

class MessageDeliveryStatusTest extends TestCase {
    private const string RECEIVER = '+255712345678';
    private const string MESSAGE = 'Your token is 1234';

    private User $user;

    protected function setUp(): void {
        parent::setUp();

        // AbstractJob resolves the tenant it belongs to from the first user on record.
        $this->user = UserFactory::new()->create(['company_id' => $this->companyId]);
    }

    public function testSuccessfulSendMarksTheMessageAsSentOverSms(): void {
        $this->configureTextbeeGateway();
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')->once()->withArgs(fn (Message $message): bool => $message->receiver === self::RECEIVER && $message->body === self::MESSAGE);
        });

        $this->dispatchedMessageProcessor()->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => TextbeeSmsGatewayServiceProvider::SLUG,
            'error_message' => null,
        ], 'tenant');
    }

    /**
     * The queue worker unserializes the job before the tenant connection is set up,
     * so the job must not carry a model that would be loaded at that point.
     */
    public function testJobSurvivesTheQueueWithoutCarryingTheMessageModel(): void {
        $this->configureTextbeeGateway();
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')->once();
        });

        $payload = serialize($this->dispatchedMessageProcessor());

        $this->assertStringNotContainsString(ModelIdentifier::class, $payload);

        $job = unserialize($payload);
        $this->assertInstanceOf(MessageProcessor::class, $job);
        $job->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_SENT,
        ], 'tenant');
    }

    public function testSendThroughViberRecordsTheViberPlugin(): void {
        $this->configureMessagingGateway(ViberMessagingServiceProvider::SLUG);
        $this->mock(ViberGateway::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')->once();
        });

        $this->dispatchedMessageProcessor()->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => ViberMessagingServiceProvider::SLUG,
        ], 'tenant');
    }

    public function testViberSendFailsForAReceiverWithoutAViberContact(): void {
        $this->configureMessagingGateway(ViberMessagingServiceProvider::SLUG);
        $this->mockViberWithoutContacts();

        $this->dispatchedMessageProcessor()->withFakeQueueInteractions()->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_FAILED,
            'error_message' => 'Viber Messaging: '.self::RECEIVER.' has not registered with the Viber bot.',
        ], 'tenant');
    }

    public function testTheSecondaryProviderSendsWhenThePrimaryCannot(): void {
        $this->configureMessagingGateway(ViberMessagingServiceProvider::SLUG);
        $this->configureSecondaryGateway(AfricasTalkingServiceProvider::SLUG);
        $this->mockViberWithoutContacts();
        $this->mock(AfricasTalkingGateway::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')->once();
        });
        Log::spy();

        $this->dispatchedMessageProcessor()->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => AfricasTalkingServiceProvider::SLUG,
            'error_message' => null,
        ], 'tenant');
        Log::shouldHaveReceived('warning')->once()->withArgs(
            fn (string $logMessage, array $context): bool => $context['reason'] === 'Viber Messaging: '.self::RECEIVER.' has not registered with the Viber bot.',
        );
    }

    public function testAMessageEveryProviderRefusedRecordsEachReason(): void {
        $this->configureTextbeeGateway();
        $this->configureSecondaryGateway(AfricasTalkingServiceProvider::SLUG);
        $this->mockGatewayFailure(TextbeeSmsGateway::class, 'Monthly SMS limit reached');
        $this->mockGatewayFailure(AfricasTalkingGateway::class, 'Invalid API key');

        $this->dispatchedMessageProcessor()->withFakeQueueInteractions()->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_FAILED,
            'messaging_plugin_slug' => null,
            'error_message' => 'TextBee SMS Gateway: Monthly SMS limit reached; Africa\'s Talking: Invalid API key',
        ], 'tenant');
    }

    public function testDeliveryWithoutAnActiveProviderThrows(): void {
        MainSettings::query()->firstOrFail()->update(['messaging_plugin_slug_primary' => TextbeeSmsGatewayServiceProvider::SLUG]);
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('send');
        });
        $message = Message::query()->create([
            'receiver' => self::RECEIVER,
            'body' => self::MESSAGE,
            'status' => Message::STATUS_STORED,
            'direction' => Message::DIRECTION_OUTGOING,
        ]);

        $this->expectException(MessagingGatewayNotConfiguredException::class);

        $this->app->make(MessageService::class)->deliver($message);
    }

    public function testAFailedSendIsMarkedFailedAndRetriedFiveMinutesLater(): void {
        $this->configureTextbeeGateway();
        $this->mockGatewayFailure(TextbeeSmsGateway::class, 'Monthly SMS limit reached');
        Log::spy();

        $job = $this->dispatchedMessageProcessor()->withFakeQueueInteractions();
        $job->handle();

        $job->assertReleased(delay: 300);
        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_FAILED,
            'error_message' => 'TextBee SMS Gateway: Monthly SMS limit reached',
        ], 'tenant');
        Log::shouldNotHaveReceived('warning');
    }

    public function testAMessageWithoutAnActiveProviderIsAlsoRetried(): void {
        $job = $this->dispatchedMessageProcessor()->withFakeQueueInteractions();
        $job->handle();

        $job->assertReleased(delay: 300);
        $message = Message::query()->where('receiver', self::RECEIVER)->firstOrFail();
        $this->assertSame(Message::STATUS_FAILED, $message->status);
        $this->assertStringContainsString('No active messaging provider', (string) $message->error_message);
    }

    public function testTheRetryThatFailsAgainLogsOneWarningWithoutFailingTheJob(): void {
        $this->configureTextbeeGateway();
        $this->mockGatewayFailure(TextbeeSmsGateway::class, 'Monthly SMS limit reached');
        Log::spy();

        $job = $this->asRetry($this->dispatchedMessageProcessor());
        $job->handle();

        $job->assertNotReleased()->assertNotFailed();
        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_FAILED,
            'error_message' => 'TextBee SMS Gateway: Monthly SMS limit reached',
        ], 'tenant');
        Log::shouldHaveReceived('warning')->once();
        Log::shouldNotHaveReceived('error');
    }

    public function testARetryThatSucceedsClearsTheFailure(): void {
        $this->configureTextbeeGateway();
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')->once()->andThrow(new MessageNotSentException('Monthly SMS limit reached'));
            $mock->shouldReceive('send')->once();
        });

        $job = $this->dispatchedMessageProcessor()->withFakeQueueInteractions();
        $job->handle();
        $job->assertReleased(delay: 300);

        $this->asRetry($job)->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => TextbeeSmsGatewayServiceProvider::SLUG,
            'error_message' => null,
        ], 'tenant');
    }

    public function testAManualSendDeliversDuringTheRequest(): void {
        $this->configureTextbeeGateway();
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')->once();
        });

        $this->actingAs($this->user)
            ->postJson('/api/messages/storeandsend', ['message' => self::MESSAGE, 'phone' => self::RECEIVER])
            ->assertCreated()
            ->assertJsonPath('data.status', Message::STATUS_SENT)
            ->assertJsonPath('data.messaging_provider', ['slug' => TextbeeSmsGatewayServiceProvider::SLUG, 'display_name' => 'TextBee SMS Gateway', 'channel' => 'sms']);
    }

    public function testAManualSendTheProviderRefusesReturnsTheReason(): void {
        $this->configureTextbeeGateway();
        $this->mockGatewayFailure(TextbeeSmsGateway::class, 'Invalid API key');

        $this->actingAs($this->user)
            ->postJson('/api/messages/storeandsend', ['message' => self::MESSAGE, 'phone' => self::RECEIVER])
            ->assertStatus(502)
            ->assertJsonPath('message', 'TextBee SMS Gateway: Invalid API key');

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_FAILED,
            'error_message' => 'TextBee SMS Gateway: Invalid API key',
        ], 'tenant');
    }

    public function testAManualSendWithoutAnActiveProviderIsRejected(): void {
        $this->actingAs($this->user)
            ->postJson('/api/messages/storeandsend', ['message' => self::MESSAGE, 'phone' => self::RECEIVER])
            ->assertUnprocessable()
            ->assertJsonPath('message', new MessagingGatewayNotConfiguredException()->getMessage());
    }

    public function testAManualSendWithoutAPhoneNumberIsRejected(): void {
        $this->configureTextbeeGateway();

        $this->actingAs($this->user)
            ->postJson('/api/messages/storeandsend', ['message' => self::MESSAGE, 'person_id' => 999999])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('phone');
    }

    public function testAMessageNamesTheProviderThatCarriedItEvenAfterThePluginIsDeactivated(): void {
        $message = $this->storedMessage(ViberMessagingServiceProvider::SLUG);

        $this->assertSame(['slug' => ViberMessagingServiceProvider::SLUG, 'display_name' => 'Viber Messaging', 'channel' => 'viber'], $message->toArray()['messaging_provider']);
    }

    public function testAMessageWithoutAKnownProviderNamesNone(): void {
        $this->assertNull($this->storedMessage(null)->toArray()['messaging_provider']);
        $this->assertNull($this->storedMessage('removed_messaging_plugin')->toArray()['messaging_provider']);
    }

    private function configureTextbeeGateway(): void {
        $this->configureMessagingGateway(TextbeeSmsGatewayServiceProvider::SLUG);
    }

    private function configureSecondaryGateway(string $messagingPluginSlug): void {
        MainSettings::query()->firstOrFail()->update(['messaging_plugin_slug_secondary' => $messagingPluginSlug]);
        $this->activatePlugin($messagingPluginSlug);
    }

    /**
     * @param class-string $gateway
     */
    private function mockGatewayFailure(string $gateway, string $reason): void {
        $this->mock($gateway, function (MockInterface $mock) use ($reason): void {
            $mock->shouldReceive('send')->andThrow(new MessageNotSentException($reason));
        });
    }

    private function mockViberWithoutContacts(): void {
        $credential = new ViberCredential();
        $credential->api_token = 'viber-token';
        $this->mock(ViberCredentialService::class, function (MockInterface $mock) use ($credential): void {
            $mock->shouldReceive('getCredentials')->andReturn($credential);
        });
        $this->mock(ViberContactService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getByReceiverPhoneNumber')->with(self::RECEIVER)->andReturnNull();
        });
    }

    private function storedMessage(?string $messagingPluginSlug): Message {
        return Message::query()->create([
            'receiver' => self::RECEIVER,
            'body' => self::MESSAGE,
            'status' => Message::STATUS_SENT,
            'direction' => Message::DIRECTION_OUTGOING,
            'messaging_plugin_slug' => $messagingPluginSlug,
        ]);
    }

    private function asRetry(MessageProcessor $job): MessageProcessor {
        $retry = new FakeJob();
        $retry->attempts = 2;
        $job->setJob($retry);

        return $job;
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
