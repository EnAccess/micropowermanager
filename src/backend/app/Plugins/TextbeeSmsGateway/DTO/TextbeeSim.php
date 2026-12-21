<?php

namespace App\Plugins\TextbeeSmsGateway\DTO;

readonly class TextbeeSim {
    public function __construct(
        public int $slotIndex,
        public ?string $carrierName,
        public ?string $displayName,
    ) {}

    /**
     * @param array<string, mixed> $sim one entry of a device's `simInfo.sims`
     */
    public static function fromApi(array $sim): self {
        return new self(
            slotIndex: (int) $sim['simSlotIndex'],
            carrierName: $sim['carrierName'] ?? null,
            displayName: $sim['displayName'] ?? null,
        );
    }
}
