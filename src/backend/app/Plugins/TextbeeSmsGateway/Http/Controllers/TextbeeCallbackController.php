<?php

namespace App\Plugins\TextbeeSmsGateway\Http\Controllers;

use App\Plugins\TextbeeSmsGateway\Providers\TextbeeSmsGatewayServiceProvider;
use App\Plugins\TextbeeSmsGateway\Services\TextbeeCredentialService;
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

        $this->messageService->receive(
            $request->string('sender')->toString(),
            $request->string('message')->toString(),
            TextbeeSmsGatewayServiceProvider::SLUG,
        );

        return response()->json(['status' => 'success']);
    }
}
