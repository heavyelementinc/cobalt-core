<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostUserCount
{
    public function __construct(public int $posts)
    {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(posts: (int)($data['posts'] ?? 0));
    }
}
