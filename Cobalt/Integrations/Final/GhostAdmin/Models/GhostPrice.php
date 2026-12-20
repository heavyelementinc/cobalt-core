<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use Cobalt\Integrations\Final\GhostAdmin\Models\EnumGhostInterval;

class GhostPrice
{
    public function __construct(
        public string $price_id,
        public string $nickname,
        public int $amount,
        public EnumGhostInterval $interval,
        public EnumGhostType $type,
        public string $currency,
        public array $tier
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            price_id: (string) ($data['price_id'] ?? ''),
            nickname: (string) ($data['nickname'] ?? ''),
            amount: (int) ($data['amount'] ?? 0),
            interval: EnumGhostInterval::tryFrom((string) ($data['interval'] ?? '')) ?? EnumGhostInterval::null,
            type: EnumGhostType::tryFrom((string) ($data['type'] ?? 'recurring')) ?? EnumGhostType::recurring,
            currency: (string) ($data['currency'] ?? ''),
            tier: is_array($data['tier'] ?? null) ? $data['tier'] : [],
        );
    }
}
