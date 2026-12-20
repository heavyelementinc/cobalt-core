<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostProduct
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public bool $active,
        public ?string $welcome_page_url,
        public EnumGhostVisibility $visibility,
        public int $trial_days,
        public ?string $description,
        public EnumGhostTierType $type,
        public ?string $currency,
        public ?int $monthly_price,
        public ?int $yearly_price,
        public ?DateTime $created_at,
        public ?DateTime $updated_at,
        public ?string $monthly_price_id,
        public ?string $yearly_price_id,
        public array $benefits = [],
        public array $stripe_prices = []
    ) {
    }
    /** @param array<string,mixed> $data */ public static function fromArray(array $data): self
    {
        $benefits = [];
        foreach (is_array($data['benefits'] ?? null) ? $data['benefits'] : [] as $v) {
            if (is_array($v)) {
                $benefits[] = GhostBenefit::fromArray($v);
            }
        }
        $prices = [];
        foreach (is_array($data['stripe_prices'] ?? null) ? $data['stripe_prices'] : [] as $v) {
            if (is_array($v)) {
                $prices[] = GhostStripePrice::fromArray($v);
            }
        }
        return new self(
            id: (string)($data['id'] ?? ''),
            name: (string)($data['name'] ?? ''),
            slug: (string)($data['slug'] ?? ''),
            active: (bool)($data['active'] ?? false),
            welcome_page_url: isset($data['welcome_page_url']) ? (string)$data['welcome_page_url'] : null,
            visibility: EnumGhostVisibility::tryFrom((string)($data['visibility'] ?? 'public')) ?? EnumGhostVisibility::Public,
            trial_days: (int)($data['trial_days'] ?? 0),
            description: isset($data['description']) ? (string)$data['description'] : null,
            type: EnumGhostTierType::tryFrom((string)($data['type'] ?? '')) ?? EnumGhostTierType::free,
            currency: isset($data['currency']) ? (string)$data['currency'] : null,
            monthly_price: isset($data['monthly_price']) ? (int)$data['monthly_price'] : null,
            yearly_price: isset($data['yearly_price']) ? (int)$data['yearly_price'] : null,
            created_at: isset($data['created_at']) ? new DateTime((string)$data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime((string)$data['updated_at']) : null,
            monthly_price_id: isset($data['monthly_price_id']) ? (string)$data['monthly_price_id'] : null,
            yearly_price_id: isset($data['yearly_price_id']) ? (string)$data['yearly_price_id'] : null,
            benefits: $benefits,
            stripe_prices: $prices
        );
    }
}
