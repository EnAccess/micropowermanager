<?php

namespace Tests\Feature;

use App\Events\MessageReceivedEvent;
use App\Listeners\MessageListener;
use App\Models\Address\Address;
use App\Models\Message;
use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Services\MessageService;
use App\Services\TicketCommentService;
use Database\Factories\Address\AddressFactory;
use Database\Factories\Person\PersonFactory;
use Illuminate\Support\Facades\Event;
use Mockery\MockInterface;
use Tests\TestCase;

class IncomingMessageTest extends TestCase {
    private const string SENDER = '+255712345678';

    public function testAMessageFromAKnownSenderIsLoggedAgainstThePluginThatReceivedIt(): void {
        $address = $this->createAddress();
        Event::fake([MessageReceivedEvent::class]);

        $message = $this->receive('Hello');

        $this->assertInstanceOf(Message::class, $message);
        $this->assertDatabaseHas('messages', [
            'id' => $message->id,
            'receiver' => self::SENDER,
            'body' => 'Hello',
            'sender_id' => $address->owner_id,
            'messaging_plugin_slug' => AfricasTalkingServiceProvider::SLUG,
            'direction' => Message::DIRECTION_INCOMING,
            'status' => Message::STATUS_DELIVERED,
        ], 'tenant');
        Event::assertDispatched(MessageReceivedEvent::class, fn (MessageReceivedEvent $event): bool => $event->message?->is($message) ?? false);
    }

    public function testAMessageFromAnUnknownSenderIsNotLoggedButStillReachesListeners(): void {
        Event::fake([MessageReceivedEvent::class]);

        $this->assertNull($this->receive('PAID 5000 TZS'));

        $this->assertDatabaseCount('messages', 0, 'tenant');
        Event::assertDispatched(MessageReceivedEvent::class, fn (MessageReceivedEvent $event): bool => $event->sender === self::SENDER
            && $event->body === 'PAID 5000 TZS'
            && !$event->message instanceof Message);
    }

    public function testATicketReplyBecomesATicketCommentWhicheverPluginReceivedIt(): void {
        $this->createAddress();
        Event::fake([MessageReceivedEvent::class]);
        $this->mock(TicketCommentService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('storeComment')->once()->with(self::SENDER, 'Ticket fixed the cable');
        });

        $this->receive('Ticket fixed the cable');

        Event::assertNotDispatched(MessageReceivedEvent::class);
    }

    public function testAnIncomingMessageIsHandledByTheResendInformationListenerOnlyOnce(): void {
        $this->configureMessagingGateway(AfricasTalkingServiceProvider::SLUG);
        $this->createAddress();
        $this->mock(MessageListener::class, function (MockInterface $mock): void {
            $mock->shouldReceive('handle')->once();
        });

        $this->receive('resend 47000123');
    }

    private function receive(string $body): ?Message {
        return $this->app->make(MessageService::class)->receive(self::SENDER, $body, AfricasTalkingServiceProvider::SLUG);
    }

    private function createAddress(): Address {
        $person = PersonFactory::new()->create();
        $address = AddressFactory::new()->make(['phone' => self::SENDER]);
        $address->owner()->associate($person);
        $address->save();

        return $address;
    }
}
