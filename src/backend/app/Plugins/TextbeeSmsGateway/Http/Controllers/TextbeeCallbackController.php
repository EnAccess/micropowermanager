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
    private const int SIGNATURE_TOLERANCE_SECONDS = 300;

    public function __construct(
        private TextbeeCredentialService $credentialService,
        private MessageService $messageService,
    ) {}

    public function incoming(Request $request, string $slug): JsonResponse {
        $credentials = $this->credentialService->getCredentials();

        if ($credentials?->webhook_secret && !$this->hasValidSignature($request, $credentials->webhook_secret)) {
            return response()->json(['status' => 'unauthorized'], 401);
        }

        $this->messageService->receive(
            $request->string('sender')->toString(),
            $request->string('message')->toString(),
            TextbeeSmsGatewayServiceProvider::SLUG,
        );

        return response()->json(['status' => 'success']);
    }

    /**
     * TextBee signs `<t>.<raw body>` and sends `X-Textbee-Signature: t=<unix seconds>,v1=<hex>`.
     * Signing the timestamp lets a replayed delivery be refused once it is older than the tolerance.
     */
    private function hasValidSignature(Request $request, string $secret): bool {
        parse_str(str_replace(',', '&', (string) $request->header('X-Textbee-Signature')), $parts);
        $timestamp = $parts['t'] ?? null;
        $signature = $parts['v1'] ?? null;

        if (!is_string($timestamp) || !is_string($signature) || abs(now()->timestamp - (int) $timestamp) > self::SIGNATURE_TOLERANCE_SECONDS) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $timestamp.'.'.$request->getContent(), $secret), $signature);
    }
}
