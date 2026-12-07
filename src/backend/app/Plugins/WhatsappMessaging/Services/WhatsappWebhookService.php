<?php

namespace App\Plugins\WhatsappMessaging\Services;

use App\Models\MainSettings;
use App\Models\Person\Person;
use App\Plugins\WhatsappMessaging\Http\Clients\WhatsappApiClient;
use App\Plugins\WhatsappMessaging\Models\WhatsappConsentLog;
use App\Plugins\WhatsappMessaging\Models\WhatsappContact;
use App\Plugins\WhatsappMessaging\Models\WhatsappCredential;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class WhatsappWebhookService {
    private const array TEMPLATE_FIELDS = ['message_template_status_update', 'template_category_update'];

    public function __construct(
        private WhatsappContactService $contactService,
        private WhatsappMessageService $messageService,
        private WhatsappSelfServiceService $selfService,
        private WhatsappTemplateService $templateService,
        private WhatsappApiClient $apiClient,
        private MainSettings $mainSettings,
    ) {}

    /**
     * @param array<string, mixed> $payload
     */
    public function handle(array $payload, WhatsappCredential $credential): void {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $field = $change['field'] ?? null;

                if (in_array($field, self::TEMPLATE_FIELDS, true) && (string) ($entry['id'] ?? '') === $credential->business_account_id) {
                    $this->safely(fn () => $this->templateService->applyWebhook($credential, $change['value'] ?? []));
                } elseif ($field === 'messages' && ($change['value']['metadata']['phone_number_id'] ?? null) === $credential->phone_number_id) {
                    array_map(fn (array $status) => $this->safely(fn () => $this->messageService->applyStatus($status)), $change['value']['statuses'] ?? []);
                    array_map(fn (array $message) => $this->safely(fn () => $this->handleMessage($message, $credential)), $change['value']['messages'] ?? []);
                }
            }
        }
    }

    /** @param array<string, mixed> $message never an SmsStoredEvent, which would turn a customer-typed "payment" text into a real payment */
    private function handleMessage(array $message, WhatsappCredential $credential): void {
        $contact = $this->contactService->receiveFrom($message['from'], (int) $message['timestamp']);
        [$text, $interactiveId] = $this->extractInboundContent($message);
        $messageType = (string) ($message['type'] ?? '');

        $action = $messageType === 'text'
            ? (WhatsappConsentLog::KEYWORD_ACTIONS[mb_strtoupper(trim($text))] ?? null)
            : null;

        if ($action !== null) {
            if ($this->contactService->changeConsent($contact, $action, WhatsappConsentLog::SOURCE_KEYWORD, null, $text)) {
                $this->apiClient->sendMessage($credential, $contact->phone, ['type' => 'text', 'text' => ['body' => WhatsappConsentLog::CONFIRMATIONS[$action]]]);

                if ($action === WhatsappConsentLog::ACTION_OPT_IN && $contact->person instanceof Person) {
                    $companyName = $this->mainSettings->newQuery()->first()?->company_name;
                    $this->apiClient->sendMessage($credential, $contact->phone, $this->selfService->buildInteractiveMenuPayload($companyName));
                }
            }

            return;
        }

        if (
            in_array($messageType, ['text', 'interactive', 'button'], true)
            && $contact->opt_in_status === WhatsappContact::OPT_IN_STATUS_OPTED_IN
            && Cache::add('whatsapp-inbound:'.$message['id'], true, now()->addDays(7))
        ) {
            $responsePayload = $this->selfService->respond($contact, $text, $interactiveId);
            $this->apiClient->sendMessage($credential, $contact->phone, $responsePayload);
        }
    }

    /**
     * @param array<string, mixed> $message
     *
     * @return array{0: string, 1: string|null}
     */
    private function extractInboundContent(array $message): array {
        $type = (string) ($message['type'] ?? '');

        if ($type === 'text') {
            return [(string) ($message['text']['body'] ?? ''), null];
        }

        if ($type === 'interactive') {
            $interactive = is_array($message['interactive'] ?? null) ? $message['interactive'] : [];
            $interactiveId = $interactive['list_reply']['id']
                ?? $interactive['button_reply']['id']
                ?? null;
            $title = $interactive['list_reply']['title']
                ?? $interactive['button_reply']['title']
                ?? '';

            return [(string) $title, is_string($interactiveId) ? $interactiveId : null];
        }

        if ($type === 'button') {
            $button = is_array($message['button'] ?? null) ? $message['button'] : [];
            $payload = $button['payload'] ?? null;

            return [(string) ($button['text'] ?? ''), is_string($payload) ? $payload : null];
        }

        return ['', null];
    }

    private function safely(callable $handler): void {
        try {
            $handler();
        } catch (\Throwable $exception) {
            Log::error('Failed to process a WhatsApp webhook item', ['error' => $exception->getMessage()]);
        }
    }
}
