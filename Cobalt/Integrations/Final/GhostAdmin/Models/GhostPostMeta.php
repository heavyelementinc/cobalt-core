<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostPostMeta
{
    public function __construct(
        public string $id = '',
        public string $post_id = '',
        public ?string $og_image = null,
        public ?string $og_title = null,
        public ?string $og_description = null,
        public ?string $twitter_image = null,
        public ?string $twitter_title = null,
        public ?string $twitter_description = null,
        public ?string $meta_title = null,
        public ?string $meta_description = null,
        public ?string $email_subject = null,
        public ?string $frontmatter = null,
        public ?string $feature_image_alt = null,
        public ?string $feature_image_caption = null,
        public bool $email_only = false
    ) {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $text = fn (string $key) => isset($data[$key]) ? (string)$data[$key] : null;
        return new self(
            id: (string)($data['id'] ?? ''),
            post_id: (string)($data['post_id'] ?? ''),
            og_image: $text('og_image'),
            og_title: $text('og_title'),
            og_description: $text('og_description'),
            twitter_image: $text('twitter_image'),
            twitter_title: $text('twitter_title'),
            twitter_description: $text('twitter_description'),
            meta_title: $text('meta_title'),
            meta_description: $text('meta_description'),
            email_subject: $text('email_subject'),
            frontmatter: $text('frontmatter'),
            feature_image_alt: $text('feature_image_alt'),
            feature_image_caption: $text('feature_image_caption'),
            email_only: (bool)($data['email_only'] ?? false)
        );
    }
}
