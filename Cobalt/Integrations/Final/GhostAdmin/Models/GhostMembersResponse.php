<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostMembersResponse
{
    /**
     * @param list<GhostMember> $members
     * @param array<string, mixed> $meta
     */
    public function __construct(
        public array $members,
        public array $meta,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $members = [];
        foreach (is_array($data['members'] ?? null) ? $data['members'] : [] as $item) {
            if (is_array($item)) {
                $members[] = GhostMember::fromArray($item);
            }
        }

        return new self(
            members: $members,
            meta: is_array($data['meta'] ?? null) ? $data['meta'] : [],
        );
    }
}
