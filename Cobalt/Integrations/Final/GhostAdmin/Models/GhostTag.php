<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostTag
{
    public function __construct(
        public string $id,
        public string $name,
        public string $slug,
        public ?string $description,
        public ?string $feature_image,
        public ?string $parent_id,
        public EnumGhostVisibility $visibility,
        public ?string $og_image,
        public ?string $og_title,
        public ?string $og_description,
        public ?string $twitter_image,
        public ?string $twitter_title,
        public ?string $twitter_description,
        public ?string $meta_title,
        public ?string $meta_description,
        public ?string $codeinjection_head,
        public ?string $codeinjection_foot,
        public ?string $canonical_url,
        public ?string $accent_color,
        public ?DateTime $created_at,
        public ?DateTime $updated_at,
        public array $count = []
    ) {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $text = fn (string $key) => isset($data[$key]) ? (string)$data[$key] : null;
        $date = fn (string $key) => isset($data[$key]) ? new DateTime((string)$data[$key]) : null;
        return new self(
            id: (string)($data['id'] ?? ''),
            name: (string)($data['name'] ?? ''),
            slug: (string)($data['slug'] ?? ''),
            description: $text('description'),
            feature_image: $text('feature_image'),
            parent_id: $text('parent_id'),
            visibility: EnumGhostVisibility::tryFrom((string)($data['visibility'] ?? 'public')) ?? EnumGhostVisibility::Public,
            og_image: $text('og_image'),
            og_title: $text('og_title'),
            og_description: $text('og_description'),
            twitter_image: $text('twitter_image'),
            twitter_title: $text('twitter_title'),
            twitter_description: $text('twitter_description'),
            meta_title: $text('meta_title'),
            meta_description: $text('meta_description'),
            codeinjection_head: $text('codeinjection_head'),
            codeinjection_foot: $text('codeinjection_foot'),
            canonical_url: $text('canonical_url'),
            accent_color: $text('accent_color'),
            created_at: $date('created_at'),
            updated_at: $date('updated_at'),
            count: is_array($data['count'] ?? null) ? $data['count'] : []
        );
    }
}
