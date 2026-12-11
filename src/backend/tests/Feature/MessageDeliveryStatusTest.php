<?php

namespace Tests\Feature;

use App\Exceptions\MessageNotSentException;
use App\Jobs\MessageProcessor;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\MainSettings;
use App\Models\Message;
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
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\TestCase;

class MessageDeliveryStatusTest extends TestCase {
    private const string RECEIVER = '+255712345678';
    private const string MESSAGE = 'Your token is 1234';

    protected function setUp(): void {
        parent::setUp();

        // AbstractJob resolves the tenant it belongs to from the first user on record.
        UserFactory::new()->create(['company_id' => $this->companyId]);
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
        $credential = new ViberCredential();
        $credential->api_token = 'viber-token';
        $this->mock(ViberCredentialService::class, function (MockInterface $mock) use ($credential): void {
            $mock->shouldReceive('getCredentials')->andReturn($credential);
        });
        $this->mock(ViberContactService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('getByReceiverPhoneNumber')->with(self::RECEIVER)->andReturnNull();
        });

        $job = $this->dispatchedMessageProcessor();

        try {
            $job->handle();
            $this->fail('A receiver without a Viber contact cannot be sent to.');
        } catch (MessageNotSentException $exception) {
            $job->failed($exception);
        }

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_FAILED,
            'error_message' => self::RECEIVER.' has not registered with the Viber bot.',
        ], 'tenant');
    }

    public function testGatewayFailureRecordsTheReasonOnTheMessage(): void {
        $this->configureTextbeeGateway();
        $reason = 'TextBee message sending failed: Monthly SMS limit reached';
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock) use ($reason): void {
            $mock->shouldReceive('send')->andThrow(new MessageNotSentException($reason));
        });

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

    public function testUnresolvableGatewayMarksTheMessageFailedWithoutRetrying(): void {
        $this->dispatchedMessageProcessor()->handle();

        $message = Message::query()->where('receiver', self::RECEIVER)->firstOrFail();

        $this->assertSame(Message::STATUS_FAILED, $message->status);
        $this->assertStringContainsString('No active messaging gateway', (string) $message->error_message);
    }

    public function testAConfiguredButInactiveGatewayIsNotUsed(): void {
        MainSettings::query()->firstOrFail()->update(['sms_gateway_plugin_slug' => TextbeeSmsGatewayServiceProvider::SLUG]);
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('send');
        });

        $this->dispatchedMessageProcessor()->handle();

        $message = Message::query()->where('receiver', self::RECEIVER)->firstOrFail();
        $this->assertSame(Message::STATUS_FAILED, $message->status);
        $this->assertStringContainsString('No active messaging gateway', (string) $message->error_message);
    }

    private function configureTextbeeGateway(): void {
        $this->configureMessagingGateway(TextbeeSmsGatewayServiceProvider::SLUG);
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
