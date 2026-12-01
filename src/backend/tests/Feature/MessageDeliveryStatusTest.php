<?php

namespace Tests\Feature;

use App\Enums\MessageChannel;
use App\Jobs\MessageProcessor;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\MainSettings;
use App\Models\Message;
use App\Plugins\TextbeeSmsGateway\Exceptions\MessageNotSentException;
use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\TextbeeSmsGateway;
use App\Plugins\ViberMessaging\Models\ViberContact;
use App\Plugins\ViberMessaging\Providers\ViberMessagingServiceProvider;
use App\Plugins\ViberMessaging\Services\ViberContactService;
use App\Plugins\ViberMessaging\ViberGateway;
use App\Services\MessageService;
use Database\Factories\UserFactory;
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
            $mock->shouldReceive('sendSms')->once();
        });

        $this->dispatchedMessageProcessor()->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => TextbeeSmsGatewayServiceProvider::SLUG,
            'channel' => MessageChannel::Sms->value,
            'error_message' => null,
        ], 'tenant');
    }

    public function testSendThroughViberRecordsTheViberChannel(): void {
        MainSettings::query()->firstOrFail()->update(['sms_gateway_plugin_slug' => ViberMessagingServiceProvider::SLUG]);
        $viberContact = new ViberContact();
        $viberContact->viber_id = 'viber-receiver-id';
        $this->mock(ViberContactService::class, function (MockInterface $mock) use ($viberContact): void {
            $mock->shouldReceive('getByReceiverPhoneNumber')->andReturn($viberContact);
        });
        $this->mock(ViberGateway::class, function (MockInterface $mock): void {
            $mock->shouldReceive('sendSms')->once()->withArgs(fn (string $body, string $viberId): bool => $viberId === 'viber-receiver-id');
        });

        $this->dispatchedMessageProcessor()->handle();

        $this->assertDatabaseHas('messages', [
            'receiver' => self::RECEIVER,
            'status' => Message::STATUS_SENT,
            'messaging_plugin_slug' => ViberMessagingServiceProvider::SLUG,
            'channel' => MessageChannel::Viber->value,
        ], 'tenant');
    }

    public function testGatewayFailureRecordsTheReasonOnTheMessage(): void {
        $this->configureTextbeeGateway();
        $reason = 'TextBee message sending failed: Monthly SMS limit reached';
        $this->mock(TextbeeSmsGateway::class, function (MockInterface $mock) use ($reason): void {
            $mock->shouldReceive('sendSms')->andThrow(new MessageNotSentException($reason));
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
        // No main settings, so no gateway can be resolved for the receiver.
        $this->dispatchedMessageProcessor()->handle();

        $sms = Message::query()->where('receiver', self::RECEIVER)->firstOrFail();

        $this->assertSame(Message::STATUS_FAILED, $sms->status);
        $this->assertStringContainsString('No active SMS provider', (string) $sms->error_message);
    }

    private function configureTextbeeGateway(): void {
        MainSettings::query()->firstOrFail()->update(['sms_gateway_plugin_slug' => TextbeeSmsGatewayServiceProvider::SLUG]);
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
