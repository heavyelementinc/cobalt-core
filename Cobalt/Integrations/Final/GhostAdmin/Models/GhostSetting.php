<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostSetting
{
    public function __construct(
        public string $id,
        public string $group,
        public string $key,
        public mixed $value,
        public string $type,
        public ?string $flags = null,
        public ?DateTime $created_at = null,
        public ?DateTime $updated_at = null
    ) {
    }

    /** @param array<string,mixed> $data */ public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            group: (string)($data['group'] ?? ''),
            key: (string)($data['key'] ?? ''),
            value: $data['value'] ?? null,
            type: (string)($data['type'] ?? ''),
            flags: isset($data['flags']) ? (string)$data['flags'] : null,
            created_at: isset($data['created_at']) ? new DateTime((string)$data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime((string)$data['updated_at']) : null
        );
    }
}
