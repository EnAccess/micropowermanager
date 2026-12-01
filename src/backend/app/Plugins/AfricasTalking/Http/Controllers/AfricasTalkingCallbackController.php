<?php

namespace App\Plugins\AfricasTalking\Http\Controllers;

use App\Events\MessageStoredEvent;
use App\Models\Address\Address;
use App\Models\Message;
use App\Plugins\AfricasTalking\Services\AfricasTalkingMessageService;
use App\Services\AddressesService;
use App\Services\MessageService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

#[Group('Plugins / Africas Talking')]
class AfricasTalkingCallbackController extends Controller {
    public function __construct(
        private AfricasTalkingMessageService $africasTalkingMessageService,
        private MessageService $messageService,
        private AddressesService $addressesService,
    ) {}

    public function incoming(Request $request): JsonResponse {
        $data = $request->all();
        $phoneNumber = $data['from'];
        $message = $data['text'];
        $address = $this->addressesService->getAddressByPhoneNumber(str_replace(' ', '', $phoneNumber));

        if (!$address instanceof Address) {
            event(new MessageStoredEvent($phoneNumber, $message));

            return response()->json(['status' => 'success']);
        }

        $incomingMessage = $this->messageService->create([
            'receiver' => $address->phone,
            'body' => $message,
            'sender_id' => $address->owner->getKey(),
            'direction' => Message::DIRECTION_INCOMING,
            'status' => Message::STATUS_DELIVERED,
        ]);

        event(new MessageStoredEvent($phoneNumber, $message, $incomingMessage));

        return response()->json(['status' => 'success']);
    }

    public function delivery(Request $request): JsonResponse {
        $data = $request->all();
        $status = $data['status'];
        $id = $data['id'];
        $africasTalkingMessage = $this->africasTalkingMessageService->getByProviderMessageId($id);

        $africasTalkingMessage->update([
            'status' => $status,
        ]);

        $africasTalkingMessage->message()->update([
            'status' => $status === 'Success'
                ? Message::STATUS_DELIVERED
                : ($status === 'Rejected' || $status === 'Failed'
                    ? Message::STATUS_FAILED
                    : Message::STATUS_STORED),
        ]);

        return response()->json(['status' => 'success']);
    }
}
