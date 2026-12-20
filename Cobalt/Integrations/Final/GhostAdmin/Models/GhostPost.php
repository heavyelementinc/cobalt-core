<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostPost
{
    public function __construct(
        public string $id,
        public string $uuid,
        public string $title,
        public string $slug,
        public ?string $mobiledoc,
        public ?string $lexical,
        public ?string $html,
        public string $comment_id,
        public ?string $plaintext,
        public ?string $feature_image,
        public bool $featured,
        public EnumGhostPostType $type,
        public EnumGhostPostStatus $status,
        public ?string $locale,
        public EnumGhostVisibility $visibility,
        public string $email_recipient_filter,
        public ?DateTime $created_at,
        public ?DateTime $updated_at,
        public ?DateTime $published_at,
        public ?string $published_by,
        public ?string $custom_excerpt,
        public ?string $codeinjection_head,
        public ?string $codeinjection_foot,
        public ?string $custom_template,
        public ?string $canonical_url,
        public ?string $newsletter_id,
        public bool $show_title_and_feature_image,
        public array $authors = [],
        public array $tags = [],
        public ?GhostPostMeta $meta = null,
    ) {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $date = static fn ($value) => isset($value) ? new DateTime((string) $value) : null;
        $authors = [];
        foreach (is_array($data['authors'] ?? null) ? $data['authors'] : [] as $author) {
            if (is_array($author)) {
                $authors[] = GhostUser::fromArray($author);
            }
        }
        $tags = [];
        foreach (is_array($data['tags'] ?? null) ? $data['tags'] : [] as $tag) {
            if (is_array($tag)) {
                $tags[] = GhostTag::fromArray($tag);
            }
        }
        $meta = is_array($data['meta'] ?? null) ? GhostPostMeta::fromArray($data['meta']) : null;
        return new self(
            id: (string)($data['id'] ?? ''),
            uuid: (string)($data['uuid'] ?? ''),
            title: (string)($data['title'] ?? ''),
            slug: (string)($data['slug'] ?? ''),
            mobiledoc: isset($data['mobiledoc']) ? (string)$data['mobiledoc'] : null,
            lexical: isset($data['lexical']) ? (string)$data['lexical'] : null,
            html: isset($data['html']) ? (string)$data['html'] : null,
            comment_id: (string)($data['comment_id'] ?? ''),
            plaintext: isset($data['plaintext']) ? (string)$data['plaintext'] : null,
            feature_image: isset($data['feature_image']) ? (string)$data['feature_image'] : null,
            featured: (bool)($data['featured'] ?? false),
            type: EnumGhostPostType::tryFrom((string)($data['type'] ?? '')) ?? EnumGhostPostType::Post,
            status: EnumGhostPostStatus::tryFrom((string)($data['status'] ?? '')) ?? EnumGhostPostStatus::Draft,
            locale: isset($data['locale']) ? (string)$data['locale'] : null,
            visibility: EnumGhostVisibility::tryFrom((string)($data['visibility'] ?? '')) ?? EnumGhostVisibility::Public,
            email_recipient_filter: (string)($data['email_recipient_filter'] ?? ''),
            created_at: $date($data['created_at'] ?? null),
            updated_at: $date($data['updated_at'] ?? null),
            published_at: $date($data['published_at'] ?? null),
            published_by: isset($data['published_by']) ? (string)$data['published_by'] : null,
            custom_excerpt: isset($data['custom_excerpt']) ? (string)$data['custom_excerpt'] : null,
            codeinjection_head: isset($data['codeinjection_head']) ? (string)$data['codeinjection_head'] : null,
            codeinjection_foot: isset($data['codeinjection_foot']) ? (string)$data['codeinjection_foot'] : null,
            custom_template: isset($data['custom_template']) ? (string)$data['custom_template'] : null,
            canonical_url: isset($data['canonical_url']) ? (string)$data['canonical_url'] : null,
            newsletter_id: isset($data['newsletter_id']) ? (string)$data['newsletter_id'] : null,
            show_title_and_feature_image: (bool)($data['show_title_and_feature_image'] ?? false),
            authors: $authors,
            tags: $tags,
            meta: $meta
        );
    }
}
