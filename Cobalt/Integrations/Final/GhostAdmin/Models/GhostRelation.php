<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostRelation
{
    public function __construct(
        public string $id,
        public string $left_id,
        public string $right_id,
        public int $sort_order = 0,
        public ?string $left_key = null,
        public ?string $right_key = null
    ) {
    }

    /** @param array<string,mixed> $data */ public static function fromArray(array $data): self
    {
        $left = $data['post_id'] ?? $data['role_id'] ?? $data['product_id'] ?? '';
        $right = $data['author_id'] ?? $data['tag_id'] ?? $data['benefit_id'] ?? $data['user_id'] ?? '';
        return new self(
            id: (string)($data['id'] ?? ''),
            left_id: (string)$left,
            right_id: (string)$right,
            sort_order: (int)($data['sort_order'] ?? 0),
            left_key: array_key_exists('post_id', $data) ? 'post_id' : (array_key_exists('role_id', $data) ? 'role_id' : 'product_id'),
            right_key: array_key_exists('author_id', $data) ? 'author_id' : (array_key_exists('tag_id', $data) ? 'tag_id' : (array_key_exists('benefit_id', $data) ? 'benefit_id' : 'user_id'))
        );
    }
}
