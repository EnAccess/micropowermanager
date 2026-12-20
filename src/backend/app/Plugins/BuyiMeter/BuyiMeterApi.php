<?php

namespace App\Plugins\BuyiMeter;

use App\DTO\TransactionDataContainer;
use App\Enums\VendingCapability;
use App\Exceptions\Manufacturer\ApiCallDoesNotSupportedException;
use App\Lib\ITokenIssuer;
use App\Models\Device;
use App\Models\Token;
use App\Plugins\BuyiMeter\Exceptions\BuyiApiResponseException;
use App\Plugins\BuyiMeter\Http\Clients\BuyiApiClient;
use App\Plugins\BuyiMeter\Models\BuyiCredential;
use App\Plugins\BuyiMeter\Models\BuyiTransaction;
use App\Plugins\BuyiMeter\Services\BuyiCredentialService;

class BuyiMeterApi implements ITokenIssuer {
    private const string GENERATE_TOKEN_PATH = '/GenerateToken';
    private const int TOKEN_TYPE_CREDIT = 0;
    private const int TOKEN_TYPE_CLEAR_CREDIT = 3;
    private const int CREDIT_TYPE_CURRENCY = 0;
    private const int CREDIT_TYPE_KWH = 1;

    public function __construct(
        private BuyiCredentialService $credentialService,
        private BuyiApiClient $apiClient,
        private BuyiTransaction $buyiTransaction,
    ) {}

    /**
     * @return list<VendingCapability>
     */
    public function capabilities(): array {
        return [
            VendingCapability::AddCredit,
            VendingCapability::ClearCredit,
        ];
    }

    /**
     * The token is generated from the meter number and the STS values alone, without
     * customer or tariff data on BuYi's side, so the energy is calculated here.
     */
    public function addCredit(TransactionDataContainer $transactionContainer): array {
        $meter = $transactionContainer->device->device;
        $energy = round($transactionContainer->amount / $transactionContainer->tariff->total_price, 1);

        $token = $this->generateToken($meter->serial_number, self::TOKEN_TYPE_CREDIT, self::CREDIT_TYPE_KWH, $energy);

        $transactionContainer->chargeAmount = $energy;
        $transactionContainer->chargeUnit = Token::UNIT_KWH;
        $transactionContainer->chargeType = Token::TYPE_ENERGY;

        $manufacturerTransaction = $this->buyiTransaction->newQuery()->create([]);
        $transactionContainer->transaction->originalTransaction()->first()->update([
            'manufacturer_transaction_id' => $manufacturerTransaction->id,
            'manufacturer_transaction_type' => BuyiTransaction::RELATION_NAME,
        ]);

        return [
            'token' => $token,
            'token_type' => Token::TYPE_ENERGY,
            'token_unit' => Token::UNIT_KWH,
            'token_amount' => $energy,
        ];
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ApiCallDoesNotSupportedException
     */
    public function unlockPaygo(TransactionDataContainer $transactionContainer): array {
        throw new ApiCallDoesNotSupportedException('This api call does not supported');
    }

    /**
     * @return array<string, mixed>
     *
     * @throws ApiCallDoesNotSupportedException
     */
    public function resetCredit(Device $device): array {
        throw new ApiCallDoesNotSupportedException('This api call does not supported');
    }

    public function clearCredit(Device $device): array {
        return [
            'token' => $this->generateToken($device->device_serial, self::TOKEN_TYPE_CLEAR_CREDIT, self::CREDIT_TYPE_CURRENCY, 0),
            'token_type' => Token::TYPE_CLEAR_CREDIT,
            'token_unit' => null,
            'token_amount' => null,
        ];
    }

    /**
     * @throws BuyiApiResponseException
     */
    private function generateToken(string $meterNumber, int $tokenType, int $creditType, float|int $value): string {
        $credentials = $this->credentials();

        $result = $this->apiClient->post(rtrim($credentials->api_url, '/').self::GENERATE_TOKEN_PATH, [
            'MeterNo' => $meterNumber,
            'TokenType' => $tokenType,
            'CreditType' => $creditType,
            'SGC' => $credentials->sgc,
            'TI' => $credentials->ti,
            'KRN' => $credentials->krn,
            'Val' => $value,
        ], $credentials->secret_key);

        if (($result['Result'] ?? false) !== true) {
            $reason = is_string($result['Msg'] ?? null) && $result['Msg'] !== '' ? $result['Msg'] : 'no reason given';
            throw new BuyiApiResponseException("BuYi did not generate a token for meter {$meterNumber}: {$reason}");
        }
        $token = $result['Token'] ?? null;
        if (!is_scalar($token) || (string) $token === '') {
            throw new BuyiApiResponseException("BuYi accepted the request for meter {$meterNumber} but returned no token.");
        }

        return (string) $token;
    }

    /**
     * @throws BuyiApiResponseException
     */
    private function credentials(): BuyiCredential {
        $credentials = $this->credentialService->getCredentials();
        if (!$credentials instanceof BuyiCredential
            || $credentials->api_url === null
            || $credentials->secret_key === null
            || $credentials->sgc === null
            || $credentials->ti === null
            || $credentials->krn === null) {
            throw new BuyiApiResponseException('BuYi credentials are not configured.');
        }

        return $credentials;
    }
}
