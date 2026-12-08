<?php

namespace App\Listeners;

use App\Events\TransactionSuccessfulEvent;
use App\Messaging\MessageTypes;
use App\Messaging\Senders\MessageConfigs;
use App\Models\MainSettings;
use App\Models\Transaction\Transaction;
use App\Services\MessageService;
use Illuminate\Support\Facades\Log;

/**
 * Sends unified transaction confirmation SMS for all channels (cash, Paystack, etc.).
 * Token-focused: meter → token + kWh; SHS/PayGo → token + duration; no token → amount only.
 */
class SendTransactionConfirmationSmsListener {
    public function __construct(private MessageService $messageService) {}

    public function handle(TransactionSuccessfulEvent $event): void {
        $this->onTransactionSuccess($event->transaction);
    }

    private function onTransactionSuccess(Transaction $transaction): void {
        if ($transaction->triggeredMessage()->exists()) {
            return;
        }

        $mainSettings = MainSettings::query()->first();
        if ($mainSettings && !$mainSettings->transaction_sms_enabled) {
            return;
        }

        try {
            if ($transaction->device()->exists()) {
                $transaction->load([
                    'token',
                    'device.person.addresses',
                ]);
            } else {
                $transaction->load([
                    'token',
                    'nonPaygoAppliance.person.addresses',
                ]);
            }
            // For now we only limit sending sms confirmation for token enabled transaction
            // we potentionally will include other usecases in the future.
            if ($transaction->token) {
                $this->messageService->send($transaction, MessageTypes::TRANSACTION_CONFIRMATION, MessageConfigs::class);
            }
        } catch (\RuntimeException $e) {
            Log::error('SendTransactionConfirmationSms failed', [
                'transaction_id' => $transaction->id,
                'message' => $e->getMessage(),
            ]);
            if (str_contains($e->getMessage(), 'No phone available')) {
                return;
            }
            throw $e;
        } catch (\Throwable $e) {
            Log::error('SendTransactionConfirmationSms failed', [
                'transaction_id' => $transaction->id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
