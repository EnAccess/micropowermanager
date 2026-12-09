<?php

namespace App\Plugins\AfricasTalking\Http\Controllers;

use App\Models\Message;
use App\Plugins\AfricasTalking\Providers\AfricasTalkingServiceProvider;
use App\Plugins\AfricasTalking\Services\AfricasTalkingMessageService;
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
    ) {}

    public function incoming(Request $request): JsonResponse {
        $this->messageService->receive(
            $request->string('from')->toString(),
            $request->string('text')->toString(),
            AfricasTalkingServiceProvider::SLUG,
        );

        return response()->json(['status' => 'success']);
    }

    public function delivery(Request $request): JsonResponse {
        $status = $request->string('status')->toString();
        $africasTalkingMessage = $this->africasTalkingMessageService->getByExternalMessageId($request->string('id')->toString());

        $africasTalkingMessage->update([
            'external_status' => $status,
        ]);

        $message = $africasTalkingMessage->message;

        if (!$message instanceof Message) {
            return response()->json(['status' => 'success']);
        }

        match ($status) {
            'Success' => $this->messageService->markDelivered($message),
            'Rejected', 'Failed' => $this->messageService->markDeliveryFailed(
                $message,
                trim("Africa's Talking reported the message as {$status}. ".$request->string('failureReason')->toString()),
            ),
            default => null,
        };

        return response()->json(['status' => 'success']);
    }
}
