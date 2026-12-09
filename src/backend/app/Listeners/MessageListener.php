<?php

namespace App\Listeners;

use App\Events\MessageReceivedEvent;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\Transaction\Transaction;
use App\Services\MessageService;
use App\Services\SmsResendInformationKeyService;
use Illuminate\Support\Facades\Log;

class MessageListener {
    public function __construct(private SmsResendInformationKeyService $smsResendInformationKeyService, private Transaction $transaction, private MessageService $messageService) {}

    public function onMessageStored(string $sender, string $message): void {
        $resendInformationKey = $this->smsResendInformationKeyService->getResendInformationKeys()->first();

        if (!$resendInformationKey) {
            return;
        }

        if (str_contains(strtolower($message), strtolower($resendInformationKey->key))) {
            $wordsInMessage = explode(' ', $message);
            $meterSerial = end($wordsInMessage);

            try {
                $transaction = $this->transaction->newQuery()->with('paymentHistories', 'device.person')
                    ->where('message', $meterSerial)->latest()->firstOrFail();

                $this->messageService->send($transaction->toArray(), MessageTypes::RESEND_INFORMATION, MessageConfigs::class);
            } catch (\Exception $ex) {
                Log::error('Message resend failed to '.$sender, ['message : ' => $ex->getMessage()]);
            }
        }
    }

    public function handle(MessageReceivedEvent $event): void {
        $this->onMessageStored($event->sender, $event->body);
    }
}
