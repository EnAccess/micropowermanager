<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Jobs\MessageProcessor;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\MainSettings;
use App\Models\Message;
use App\Plugins\AirtelSmsGateway\Exceptions\MessageNotSentException;
use App\Plugins\AirtelSmsGateway\Models\AirtelSmsCredential;
use App\Plugins\AirtelSmsGateway\Models\AirtelSmsMessage;
use App\Plugins\AirtelSmsGateway\Providers\AirtelSmsGatewayServiceProvider;
use App\Plugins\AirtelSmsGateway\Services\AirtelSmsCredentialService;
use App\Plugins\AirtelSmsGateway\Smpp\SmppTransmitter;
use App\Services\MessageService;
use Database\Factories\UserFactory;
use Illuminate\Support\Facades\Queue;
use Mockery\MockInterface;
use Tests\TestCase;

class AirtelSmsGatewayTest extends TestCase {
    private const string RECEIVER = '+255712345678';
    private const string MESSAGE = 'Your token is 1234';
    private const array CREDENTIALS = [
        'host' => 'smsc.test',
        'port' => 2775,
        'system_id' => 'system',
        'password' => 'secret',
        'source_address' => 'OPERATOR',
    ];

    protected function setUp(): void {
        parent::setUp();

        // AbstractJob resolves the tenant it belongs to from the first user on record.
        UserFactory::new()->create(['company_id' => $this->companyId]);
        MainSettings::query()->firstOrFail()->update(['sms_gateway_plugin_slug' => AirtelSmsGatewayServiceProvider::SLUG]);
    }

    public function testAnSmsIsSubmittedOverSmppAndMarkedAsSent(): void {
        $this->saveCredentials();
        $this->mock(SmppTransmitter::class, function (MockInterface $mock): void {
            $mock->shouldReceive('send')
                ->once()
                ->with('smsc.test', 2775, 'system', 'secret', 'OPERATOR', '255712345678', self::MESSAGE)
                ->andReturn('smsc-message-1');
        });

        $this->dispatchedMessageProcessor()->handle();

        $message = Message::query()->where('receiver', self::RECEIVER)->firstOrFail();
        $this->assertSame(Message::STATUS_SENT, $message->status);
        $this->assertSame(AirtelSmsGatewayServiceProvider::SLUG, $message->messaging_plugin_slug);
        $airtelSmsMessage = $message->providerMessage;
        $this->assertInstanceOf(AirtelSmsMessage::class, $airtelSmsMessage);
        $this->assertSame('smsc-message-1', $airtelSmsMessage->external_message_id);
    }

    public function testAFailedSubmissionIsMarkedAsFailedWithTheReason(): void {
        $this->saveCredentials();
        $reason = 'The SMSC rejected the request: Invalid password (status 0x0000000E)';
        $this->mock(SmppTransmitter::class, function (MockInterface $mock) use ($reason): void {
            $mock->shouldReceive('send')->andThrow(new MessageNotSentException($reason));
        });

        $this->assertSmsFailsWith($reason);
    }

    public function testNoConnectionIsOpenedWhenCredentialsAreMissing(): void {
        $this->mock(SmppTransmitter::class, function (MockInterface $mock): void {
            $mock->shouldNotReceive('send');
        });

        $this->assertSmsFailsWith('Airtel SMS credentials are not configured.');
    }

    public function testCredentialsAreStoredWithAnEncryptedPassword(): void {
        $response = $this->actingAs(UserFactory::new()->create())
            ->putJson('/api/airtel-sms-gateway/credential', self::CREDENTIALS);

        $response->assertOk();
        $response->assertJsonPath('data.host', 'smsc.test');
        $response->assertJsonPath('data.port', 2775);
        $response->assertJsonPath('data.source_address', 'OPERATOR');
        $this->assertNotSame('secret', AirtelSmsCredential::query()->firstOrFail()->password);
        $this->assertSame('secret', $this->app->make(AirtelSmsCredentialService::class)->getCredentials()?->password);
    }

    public function testCredentialsWithAnInvalidPortAreRejected(): void {
        $response = $this->actingAs(UserFactory::new()->create())
            ->putJson('/api/airtel-sms-gateway/credential', [...self::CREDENTIALS, 'port' => 70000]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors('port');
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

    private function saveCredentials(): void {
        $this->app->make(AirtelSmsCredentialService::class)->updateCredentials(self::CREDENTIALS);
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
