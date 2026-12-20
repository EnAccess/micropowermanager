<?php

namespace App\Jobs;

use App\DTO\TransactionDataContainer;
use App\Enums\VendingCapability;
use App\Events\PaymentSuccessEvent;
use App\Events\TransactionFailedEvent;
use App\Events\TransactionSuccessfulEvent;
use App\Exceptions\VendingPluginUnavailableException;
use App\Lib\IPersistsTokenForTransaction;
use App\Lib\ITokenIssuer;
use App\Models\AppliancePerson;
use App\Models\ApplianceRate;
use App\Models\Token;
use App\Plugins\OpenPaygo\Exceptions\OpenPaygoIssuanceException;
use App\Services\DeviceControlService;
use Illuminate\Bus\Queueable;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

const MAX_TRIES = 3;

class TokenProcessor extends AbstractJob {
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public function __construct(
        int $companyId,
        private TransactionDataContainer $transactionContainer,
        private bool $reCreate = false,
        private int $counter = MAX_TRIES,
    ) {
        $this->onConnection('redis');
        $this->onQueue('token');

        parent::__construct($companyId);
    }

    public function executeJob(): void {
        try {
            $api = resolve(DeviceControlService::class)->resolveVendingApi($this->transactionContainer->device);
        } catch (VendingPluginUnavailableException $exception) {
            Log::critical($exception->getMessage());
            event(new TransactionFailedEvent($this->transactionContainer->transaction, $exception->getMessage()));

            return;
        }

        $token = $this->handleExistingToken($api);

        if (!$token instanceof Token) {
            $this->generateToken($api);
        }
        if ($token instanceof Token && !($api instanceof IPersistsTokenForTransaction)) {
            $this->handlePaymentEvents($token);
        }
    }

    private function handleExistingToken(ITokenIssuer $api): ?Token {
        $token = $this->transactionContainer->transaction->token()->first();

        if ($token !== null && $this->reCreate && !($api instanceof IPersistsTokenForTransaction)) {
            $token->delete();
            $token = null;
        }

        return $token;
    }

    private function generateToken(ITokenIssuer $api): void {
        try {
            $isEnergyService = $this->transactionContainer->appliancePerson instanceof AppliancePerson
                && $this->transactionContainer->appliancePerson->isEnergyService();

            $capability = !$isEnergyService && $this->transactionContainer->applianceInstallmentsFullFilled
                ? VendingCapability::UnlockPaygo
                : VendingCapability::AddCredit;

            if ($api instanceof IPersistsTokenForTransaction) {
                $token = $api->issuePersisted($this->transactionContainer, $capability);
                $this->handlePaymentEvents($token);

                return;
            }

            if ($capability === VendingCapability::UnlockPaygo) {
                $tokenData = $api->unlockPaygo($this->transactionContainer);
            } else {
                $tokenData = $api->addCredit($this->transactionContainer);
            }
        } catch (\Exception $e) {
            $this->handleTokenGenerationFailure($e, $api instanceof IPersistsTokenForTransaction);

            return;
        }

        $this->saveToken($tokenData);
    }

    private function handleTokenGenerationFailure(\Throwable $e, bool $usesPersistedTokenIssuance = false): void {
        if ($usesPersistedTokenIssuance || $e instanceof OpenPaygoIssuanceException) {
            Log::critical(
                'Token issuance is incomplete; the payment is preserved for recovery.',
                [
                    'transaction_id' => $this->transactionContainer->transaction->getKey(),
                    'device_id' => $this->transactionContainer->device?->getKey(),
                    'message' => $e->getMessage(),
                ],
            );

            return;
        }

        if (MAX_TRIES > $this->counter) {
            $this->retryTokenGeneration();

            return;
        }
        Log::critical(
            $this->transactionContainer->manufacturer->name.' Token listener failed after  '.
            $this->counter.' times ',
            ['message' => $e->getMessage()]
        );

        $this->handleRollbackInFailure();

        event(new TransactionFailedEvent(
            $this->transactionContainer->transaction,
            'Manufacturer Api did not succeed after 3 times with the following error: '.$e->getMessage(),
        ));
    }

    private function retryTokenGeneration(): void {
        ++$this->counter;
        dispatch(new self($this->companyId, $this->transactionContainer, false, $this->counter))->allOnConnection('redis')->onQueue(config('services.queues.token'))->delay(5);
    }

    /**
     * @param array<string, mixed> $tokenData
     */
    private function saveToken(array $tokenData): void {
        $token = Token::query()->make($tokenData);
        $token->device_id = $this->transactionContainer->device->id;
        $token->transaction()->associate($this->transactionContainer->transaction);
        $token->save();

        $this->handlePaymentEvents($token);
    }

    private function handlePaymentEvents(Token $token): void {
        $owner = $this->transactionContainer->device->person;

        if (Token::TYPE_ENERGY == $token->token_type) {
            event(new PaymentSuccessEvent(
                amount: (int) $this->transactionContainer->transaction->amount,
                paymentService: $this->transactionContainer->transaction->original_transaction_type,
                paymentType: 'energy',
                sender: $this->transactionContainer->transaction->sender,
                paidFor: $token,
                payer: $owner,
                transaction: $this->transactionContainer->transaction,
            ));
        }

        event(new TransactionSuccessfulEvent($this->transactionContainer->transaction));
    }

    private function handleRollbackInFailure(): void {
        $paidRates = $this->transactionContainer->paidRates;
        collect($paidRates)->map(function (array $paidRate) {
            $applianceRate = ApplianceRate::query()->find($paidRate['appliance_rate_id']);
            $applianceRate->remaining += $paidRate['paid'];
            $applianceRate->update();
            $applianceRate->save();
        });
        $paymentHistories = $this->transactionContainer->transaction->paymentHistories()->get();
        $paymentHistories->map(function ($paymentHistory) {
            $paymentHistory->delete();
        });
    }
}
