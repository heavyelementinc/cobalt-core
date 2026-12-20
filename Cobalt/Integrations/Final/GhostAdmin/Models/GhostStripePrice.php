<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostStripePrice
{
    public function __construct(
        public string $id,
        public string $stripe_price_id,
        public string $stripe_product_id,
        public bool $active,
        public string $nickname,
        public string $currency,
        public int $amount,
        public EnumGhostType $type,
        public ?EnumGhostInterval $interval,
        public ?string $description,
        public ?DateTime $created_at = null,
        public ?DateTime $updated_at = null
    ) {
    }
    /** @param array<string,mixed> $data */ public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            stripe_price_id: (string)($data['stripe_price_id'] ?? ''),
            stripe_product_id: (string)($data['stripe_product_id'] ?? ''),
            active: (bool)($data['active'] ?? false),
            nickname: (string)($data['nickname'] ?? ''),
            currency: (string)($data['currency'] ?? ''),
            amount: (int)($data['amount'] ?? 0),
            type: EnumGhostType::tryFrom((string)($data['type'] ?? 'recurring')) ?? EnumGhostType::recurring,
            interval: isset($data['interval']) ? EnumGhostInterval::tryFrom((string)$data['interval']) : null,
            description: isset($data['description']) ? (string)$data['description'] : null,
            created_at: isset($data['created_at']) ? new DateTime((string)$data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime((string)$data['updated_at']) : null
        );
    }
}
