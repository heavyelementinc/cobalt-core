<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostSubscriptionNextPayment
{
    public function __construct(
        public int $amount,
        public int $original_amount,
        public EnumGhostInterval $interval,
        public string $currency,
        public string $discount,
    ) {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            amount: (int) ($data['amount'] ?? 0),
            original_amount: (int) ($data['original_amount'] ?? 0),
            interval: EnumGhostInterval::tryFrom((string) ($data['interval'] ?? '')) ?? EnumGhostInterval::null,
            currency: (string) ($data['currency'] ?? ''),
            discount: (string) ($data['discount'] ?? ''),
        );
    }
}
