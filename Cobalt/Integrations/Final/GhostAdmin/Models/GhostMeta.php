<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostMeta
{
    public function __construct(public GhostPagination $pagination)
    {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $pagination = is_array($data['pagination'] ?? null) ? $data['pagination'] : [];
        return new self(GhostPagination::fromArray($pagination));
    }
}
