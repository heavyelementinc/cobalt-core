<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostTier
{
    public function __construct(
        public string $id,//: "622727ad96a190e914ab6665",
        public string $name, // "Bronze",
        public ?string $description, // "Access to basic features",
        public string $slug, // "default-product",
        public bool $active, // true,
        public EnumGhostTierType $type, // "paid",
        public ?string $welcome_page_url, // null,
        public ?DateTime $created_at, // "2022-03-08T09:53:49.000Z",
        public ?DateTime $updated_at, // "2022-03-14T19:22:46.000Z",
        public ?string $stripe_prices, // null,
        public int $monthly_price, // 500,
        public int $yearly_price, // 5000,
        public string $currency, // "usd",
        /** @var ?array<int,string> $benefits */
        public ?array $benefits, // ["Free daily newsletter", "3 posts a week"]
        public EnumGhostVisibility $visibility, // "public"
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? ''),
            name: (string) ($data['name'] ?? ''),
            description: isset($data['description']) ? (string) $data['description'] : null,
            slug: (string) ($data['slug'] ?? ''),
            active: (bool) ($data['active'] ?? false),
            type: EnumGhostTierType::tryFrom((string) ($data['type'] ?? '')) ?? EnumGhostTierType::free,
            welcome_page_url: isset($data['welcome_page_url']) ? (string) $data['welcome_page_url'] : null,
            created_at: isset($data['created_at']) ? new DateTime((string) $data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime((string) $data['updated_at']) : null,
            stripe_prices: isset($data['stripe_prices']) ? (string) $data['stripe_prices'] : null,
            monthly_price: (int) ($data['monthly_price'] ?? 0),
            yearly_price: (int) ($data['yearly_price'] ?? 0),
            currency: (string) ($data['currency'] ?? ''),
            benefits: is_array($data['benefits'] ?? null) ? array_values($data['benefits']) : null,
            visibility: EnumGhostVisibility::tryFrom((string) ($data['visibility'] ?? '')) ?? EnumGhostVisibility::Public,
        );
    }
}
