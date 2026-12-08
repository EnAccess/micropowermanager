<?php

namespace App\Plugins\TextbeeSmsGateway\Services;

use App\Plugins\TextbeeSmsGateway\Models\TextbeeCredential;
use App\Traits\EncryptsCredentials;

class TextbeeCredentialService {
    use EncryptsCredentials;

    public function __construct(
        private TextbeeCredential $credential,
    ) {}

    /**
     * This function uses one time on installation of the package.
     */
    public function createCredentials(): TextbeeCredential {
        return $this->credential->newQuery()->firstOrCreate(['id' => 1], [
            'api_key' => null,
            'device_id' => null,
            'routes' => [],
            'webhook_secret' => null,
        ]);
    }

    public function getCredentials(): ?TextbeeCredential {
        $credential = $this->credential->newQuery()->first();

        return $this->decryptCredentialFields($credential, ['api_key', 'device_id', 'webhook_secret']);
    }

    /**
     * @param array<string, mixed> $data
     */
    public function updateCredentials(array $data): TextbeeCredential {
        $credential = $this->credential->newQuery()->find($data['id']);

        $encryptedData = $this->encryptCredentialFields($data, ['api_key', 'device_id', 'webhook_secret']);

        $credential->update($encryptedData);
        $credential->save();

        $credential->fresh();

        return $this->decryptCredentialFields($credential, ['api_key', 'device_id', 'webhook_secret']);
    }
}
