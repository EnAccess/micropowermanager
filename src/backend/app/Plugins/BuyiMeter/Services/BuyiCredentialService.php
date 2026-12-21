<?php

namespace App\Plugins\BuyiMeter\Services;

use App\Plugins\BuyiMeter\Models\BuyiCredential;
use App\Traits\EncryptsCredentials;

class BuyiCredentialService {
    use EncryptsCredentials;

    private const array ENCRYPTED_FIELDS = ['secret_key'];

    public function __construct(
        private BuyiCredential $credential,
    ) {}

    public function createCredentials(): BuyiCredential {
        return $this->credential->newQuery()->firstOrCreate(['id' => 1]);
    }

    public function getCredentials(): ?BuyiCredential {
        $credential = $this->credential->newQuery()->first();

        return $this->decryptCredentialFields($credential, self::ENCRYPTED_FIELDS);
    }

    /**
     * @param array{api_url: string, secret_key: string, sgc: int, ti: int, krn: int} $data
     */
    public function updateCredentials(array $data): BuyiCredential {
        $credential = $this->credential->newQuery()->first() ?? $this->createCredentials();
        $credential->update($this->encryptCredentialFields($data, self::ENCRYPTED_FIELDS));

        return $this->decryptCredentialFields($credential->fresh(), self::ENCRYPTED_FIELDS);
    }
}
