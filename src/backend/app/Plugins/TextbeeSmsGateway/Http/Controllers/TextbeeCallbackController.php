<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Controllers;

use App\Events\MessageStoredEvent;
use App\Models\Address\Address;
use App\Models\Message;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeCredentialService;
use App\Services\AddressesService;
use App\Services\MessageService;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

#[Group('Plugins / Textbee SMS Gateway')]
class TextbeeCallbackController extends Controller {
    public function __construct(
        private TextbeeCredentialService $credentialService,
        private MessageService $messageService,
        private AddressesService $addressesService,
    ) {}

    public function incoming(Request $request, string $slug): JsonResponse {
        $credentials = $this->credentialService->getCredentials();

        if ($credentials?->webhook_secret) {
            $signature = $request->header('x-signature');
            $expectedSignature = hash_hmac('sha256', $request->getContent(), $credentials->webhook_secret);

            if (!$signature || !hash_equals($expectedSignature, $signature)) {
                return response()->json(['status' => 'unauthorized'], 401);
            }
        }

        $data = $request->all();
        $phoneNumber = $data['sender'];
        $message = $data['message'];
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
}
