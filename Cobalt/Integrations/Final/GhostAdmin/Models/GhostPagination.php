<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostPagination
{
    public function __construct(
        public int $page,
        public int $limit,
        public int $pages,
        public int $total,
        public ?int $next,
        public ?int $prev,
    ) {
    }

    /** @param array<string, mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            page: (int) ($data['page'] ?? 1),
            limit: (int) ($data['limit'] ?? 0),
            pages: (int) ($data['pages'] ?? 1),
            total: (int) ($data['total'] ?? 0),
            next: isset($data['next']) ? (int) $data['next'] : null,
            prev: isset($data['prev']) ? (int) $data['prev'] : null,
        );
    }
}
