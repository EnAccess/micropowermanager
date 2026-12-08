<?php

namespace App\Http\Controllers;

use App\DTO\MessageDataContainer;
use App\Events\MessageStoredEvent;
use App\Exceptions\SmsGatewayNotConfiguredException;
use App\Http\Requests\MessageRequest;
use App\Http\Requests\StoreMessageRequest;
use App\Http\Resources\ApiResource;
use App\Http\Resources\MessageSearchResultResource;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\Address\Address;
use App\Models\Message;
use App\Models\Meter\Meter;
use App\Models\Person\Person;
use App\Services\MessageService;
use App\Services\SmsGatewayResolverService;
use App\Services\TicketCommentService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MessageController extends Controller {
    public function __construct(
        private Message $message,
        private Person $person,
        private Meter $meter,
        private MessageService $messageService,
        private TicketCommentService $commentService,
        private SmsGatewayResolverService $smsGatewayResolverService,
    ) {}

    private function ensureSmsGatewayIsConfigured(): void {
        if (!$this->smsGatewayResolverService->isSmsGatewayConfigured()) {
            throw new SmsGatewayNotConfiguredException();
        }
    }

    public function index(Request $request): ApiResource {
        $term = trim($request->string('term')->toString());

        $list = $this->message::with('address.owner')
            ->select('receiver', DB::raw('COUNT(*) AS total'))
            ->when($term !== '', fn (Builder $query) => $this->constrainToSearchTerm($query, $term))
            ->groupBy('receiver')
            ->orderByDesc(DB::raw('MAX(created_at)'))
            ->orderBy('receiver')
            ->paginate(20);

        $transformedData = $list->through(fn (object $item): array => MessageDataContainer::fromQuery($item)->toArray());

        return new ApiResource($transformedData);
    }

    /**
     * Narrow the conversation list to receivers whose number, or whose customer's
     * name, contains the term. Conversations are keyed by phone number, so the
     * customer match resolves to the numbers registered against those people.
     *
     * @param Builder<Message> $query
     */
    private function constrainToSearchTerm(Builder $query, string $term): void {
        $pattern = '%'.$term.'%';

        $query->where(function (Builder $conversationQuery) use ($pattern): void {
            $conversationQuery
                ->where('receiver', 'LIKE', $pattern)
                ->orWhereIn('receiver', Address::query()
                    ->select('phone')
                    ->whereHasMorph(
                        'owner',
                        [Person::class],
                        fn (Builder $ownerQuery) => $ownerQuery
                            ->where('name', 'LIKE', $pattern)
                            ->orWhere('surname', 'LIKE', $pattern)
                    ));
        });
    }

    public function storeBulk(Request $request): ApiResource {
        $this->ensureSmsGatewayIsConfigured();

        $type = $request->string('type')->toString();
        $message = $request->string('message')->toString();
        $senderId = $request->integer('senderId');
        $receivers = $request->array('receivers');

        $phoneNumbers = match ($type) {
            'person' => $receivers,
            'group', 'type', 'all' => $this->resolveBulkPhoneNumbers($type, $receivers, $request->integer('miniGrid')),
            default => [],
        };

        $queued = 0;
        $failedReceivers = [];

        foreach ($phoneNumbers as $phone) {
            $outgoingMessage = $this->messageService->create([
                'receiver' => $phone,
                'body' => $message,
                'direction' => Message::DIRECTION_OUTGOING,
                'sender_id' => $senderId,
                'status' => Message::STATUS_STORED,
            ]);

            try {
                $this->messageService->send(
                    ['message' => $message, 'phone' => $phone],
                    MessageTypes::MANUAL,
                    MessageConfigs::class,
                    $outgoingMessage
                );
                ++$queued;
            } catch (\Throwable $exception) {
                Log::error('Bulk message send failed.', ['receiver' => $phone, 'message' => $exception->getMessage()]);
                $this->messageService->markFailed($outgoingMessage, $exception);
                $failedReceivers[] = $phone;
            }
        }

        return new ApiResource([
            'queued' => $queued,
            'failed' => count($failedReceivers),
            'failed_receivers' => $failedReceivers,
        ]);
    }

    /**
     * @param array<int, mixed> $receivers
     *
     * @return array<int, string>
     */
    private function resolveBulkPhoneNumbers(string $type, array $receivers, int $miniGrid): array {
        $query = $this->meter::with([
            'device.person.addresses' => static function ($q) {
                $q->where('is_primary', 1);
            },
        ])->whereHas('device.person.addresses', static function ($q) use ($miniGrid) {
            if ($miniGrid === 0) {
                $q->where('city_id', '>', 0);
            } else {
                $q->where('city_id', $miniGrid);
            }
        });

        $connectionRelation = match ($type) {
            'group' => 'connectionGroup',
            'type' => 'connectionType',
            default => null,
        };

        if ($connectionRelation !== null) {
            $query->whereHas($connectionRelation, static function ($q) use ($receivers) {
                $q->where('id', $receivers);
            });
        }

        return $query->get()
            ->pluck('device.person.addresses')
            ->filter()
            ->map(static fn ($addresses) => $addresses[0]->phone ?? null)
            ->filter()
            ->values()
            ->all();
    }

    public function store(StoreMessageRequest $request): ApiResource {
        $sender = $request->input('sender');
        $body = $request->input('message');
        $incomingMessage = $this->messageService->create([
            'receiver' => $sender,
            'body' => $body,
            'direction' => Message::DIRECTION_INCOMING,
            'sender_id' => null,
            'status' => Message::STATUS_DELIVERED,
        ]);

        match ($this->messageService->checkMessageType($body)) {
            $this->messageService::FEEDBACK => event(new MessageStoredEvent($sender, $body, $incomingMessage)),
            $this->messageService::TICKET => $this->commentService->storeComment($sender, $body),
            default => new ApiResource($incomingMessage),
        };

        return new ApiResource($incomingMessage);
    }

    public function storeAndSend(MessageRequest $request): ApiResource {
        $this->ensureSmsGatewayIsConfigured();

        $personId = $request->input('person_id');
        $message = $request->input('message');
        $senderId = $request->input('senderId');
        if ($personId !== null) {
            // get person primary phone; fall back to request phone if missing
            $phone = Address::where('owner_type', 'person')
                ->where('owner_id', $personId)
                ->where('is_primary', 1)
                ->value('phone')
                ?? $request->input('phone');
        } else {
            $phone = $request->input('phone');
        }

        if (!$phone) {
            // raise exception
            throw new \Exception('Phone number is required for sending a message.');
        }

        $outgoingMessage = $this->messageService->createAndSend([
            'receiver' => $phone,
            'body' => $message,
            'direction' => Message::DIRECTION_OUTGOING,
            'sender_id' => $senderId,
            'status' => Message::STATUS_STORED,
        ]);

        return new ApiResource($outgoingMessage);
    }

    public function show(int $person_id): ApiResource {
        $personAddresses = $this->person::with(
            [
                'addresses' => function ($q) {
                    $q->select(DB::raw('phone'), 'owner_id');
                },
            ]
        )
            ->where('id', $person_id)
            ->first();
        $numbers = $personAddresses->addresses->toArray();
        $messages = $this->message::whereIn('receiver', $numbers)->orderBy('id', 'ASC')->get();

        return new ApiResource($messages);
    }

    public function byPhone(string $phone): ApiResource {
        $messages = $this->message->where('receiver', $phone)->get();

        return new ApiResource($messages);
    }

    public function search(string $search): AnonymousResourceCollection {
        // search in people
        $list = $this->person::with('addresses')
            ->whereHas(
                'addresses',
                function ($q) use ($search) {
                    $q->where('phone', 'like', '%'.$search.'%')
                        ->where('is_primary', 1);
                }
            )
            ->orWhere('name', 'like', '%'.$search.'%')
            ->orWhere('surname', 'like', '%'.$search.'%')
            ->get();

        return MessageSearchResultResource::collection($list);
    }
}
