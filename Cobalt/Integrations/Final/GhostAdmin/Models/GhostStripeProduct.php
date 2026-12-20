<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostStripeProduct
{
    public function __construct(
        public string $id,
        public ?string $product_id,
        public string $stripe_product_id,
        public ?DateTime $created_at = null,
        public ?DateTime $updated_at = null
    ) {
    }

    /** @param array<string,mixed> $data */ public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            product_id: isset($data['product_id']) ? (string)$data['product_id'] : null,
            stripe_product_id: (string)($data['stripe_product_id'] ?? ''),
            created_at: isset($data['created_at']) ? new DateTime((string)$data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime((string)$data['updated_at']) : null
        );
    }
}
