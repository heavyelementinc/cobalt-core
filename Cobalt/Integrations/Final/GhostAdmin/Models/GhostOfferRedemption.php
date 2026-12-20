<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostOfferRedemption
{
    public function __construct(
        public string $id,
        public string $offer_id,
        public string $subscription_id,
        public string $member_id,
        public ?DateTime $created_at = null
    ) {
    }

    /** @param array<string,mixed> $data */ public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            offer_id: (string)($data['offer_id'] ?? ''),
            subscription_id: (string)($data['subscription_id'] ?? ''),
            member_id: (string)($data['member_id'] ?? ''),
            created_at: isset($data['created_at']) ? new DateTime((string)$data['created_at']) : null
        );
    }
}
