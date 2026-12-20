<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostOffer
{
    public function __construct(
        public string $id = '',
        public string $name = '',
        public string $code = '',
        public string $display_title = '',
        public string $display_description = '',
        public EnumGhostOfferType $type,
        public EnumGhostOfferCadence $cadence,
        public int $duration_in_months = 0,
        public int $amount = 0,
        public string $currency = '',
        public string $tier_id = '',
        public EnumGhostOfferStatus $status,
        public ?DateTime $created_at = null,
        public ?DateTime $updated_at = null
    ) {
    }
    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $date = fn (string $k) => isset($data[$k]) ? new DateTime((string)$data[$k]) : null;
        return new self(
            id: (string)($data['id'] ?? ''),
            name: (string)($data['name'] ?? ''),
            code: (string)($data['code'] ?? ''),
            display_title: (string)($data['display_title'] ?? ''),
            display_description: (string)($data['display_description'] ?? ''),
            type: EnumGhostOfferType::tryFrom((string)($data['type'] ?? '')) ?? EnumGhostOfferType::Percent,
            cadence: EnumGhostOfferCadence::tryFrom((string)($data['cadence'] ?? '')) ?? EnumGhostOfferCadence::Month,
            duration_in_months: (int)($data['duration_in_months'] ?? 0),
            amount: (int)($data['amount'] ?? 0),
            currency: (string)($data['currency'] ?? ''),
            tier_id: (string)($data['tier_id'] ?? ''),
            status: EnumGhostOfferStatus::tryFrom((string)($data['status'] ?? '')) ?? EnumGhostOfferStatus::Active,
            created_at: $date('created_at'),
            updated_at: $date('updated_at')
        );
    }
}
