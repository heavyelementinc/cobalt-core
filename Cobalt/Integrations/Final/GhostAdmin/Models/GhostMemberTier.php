<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;
use Cobalt\Integrations\Final\GhostAdmin\ModelsEnumGhostTierType;
use Cobalt\Integrations\Final\GhostAdmin\ModelsEnumGhostVisibility;

class GhostMemberTier
{
    public function __construct(
        public string $id,
        public string $name,
        public ?string $description,
        public string $slug,
        public bool $active,
        public EnumGhostTierType $type,
        public ?string $welcome_page_url,
        public ?DateTime $created_at,
        public ?DateTime $updated_at,
        // public string $stripe_prices,
        public int $trial_days,
        public string $currency,
        public ?int $monthly_price,
        public ?int $yearly_price,
        public ?string $monthly_price_id,
        public ?string $yearly_price_id,
        public ?DateTime $expiry_at,
        public EnumGhostVisibility $visibility,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            slug: (string) ($data['slug'] ?? ''),
            active: (bool) ($data['active'] ?? false),
            welcome_page_url: isset($data['welcome_page_url']) ? (string) $data['welcome_page_url'] : null,
            visibility: EnumGhostVisibility::tryFrom((string) ($data['visibility'] ?? '')) ?? EnumGhostVisibility::Public,
            trial_days: (int) ($data['trial_days'] ?? 0),
            description: isset($data['description']) ? (string) $data['description'] : null,
            type: EnumGhostTierType::tryFrom((string) ($data['type'] ?? '')) ?? EnumGhostTierType::free,
            currency: (string) ($data['currency'] ?? ''),
            monthly_price: isset($data['monthly_price']) ? (int) $data['monthly_price'] : null,
            yearly_price: isset($data['yearly_price']) ? (int) $data['yearly_price'] : null,
            // created_at: (string) ($data['created_at'] ?? ''),
            // updated_at: (string) ($data['updated_at'] ?? ''),
            created_at: isset($data['created_at']) ? new DateTime($data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime($data['updated_at']) : null,
            monthly_price_id: isset($data['monthly_price_id']) ? (string) $data['monthly_price_id'] : null,
            yearly_price_id: isset($data['yearly_price_id']) ? (string) $data['yearly_price_id'] : null,
            expiry_at: isset($data['expiry_at']) ? new DateTime($data['expiry_at']) : null,
            // stripe_prices: isset($data['stripe_prices']) ? (string) $data['stripe_prices'] : null,
        );
    }
}
