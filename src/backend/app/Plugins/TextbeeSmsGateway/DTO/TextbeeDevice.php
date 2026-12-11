<?php

namespace App\Plugins\TextbeeSmsGateway\DTO;

readonly class TextbeeDevice {
    /**
     * @param list<TextbeeSim> $sims
     */
    public function __construct(
        public string $id,
        public string $name,
        public string $model,
        public bool $enabled,
        public bool $isDefault,
        public ?string $lastHeartbeat,
        public array $sims,
    ) {}

    /**
     * @param array<string, mixed> $device one entry of `GET /gateway/devices`
     */
    public static function fromApi(array $device): self {
        return new self(
            id: (string) $device['_id'],
            name: (string) ($device['name'] ?? ''),
            model: trim(($device['brand'] ?? '').' '.($device['model'] ?? '')),
            enabled: (bool) ($device['enabled'] ?? false),
            isDefault: (bool) ($device['isDefault'] ?? false),
            lastHeartbeat: $device['lastHeartbeat'] ?? null,
            sims: array_map(TextbeeSim::fromApi(...), array_values($device['simInfo']['sims'] ?? [])),
        );
    }
}
