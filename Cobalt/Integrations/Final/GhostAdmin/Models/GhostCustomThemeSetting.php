<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostCustomThemeSetting
{
    public function __construct(
        public string $id,
        public string $theme,
        public string $key,
        public string $type,
        public mixed $value
    ) {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            theme: (string)($data['theme'] ?? ''),
            key: (string)($data['key'] ?? ''),
            type: (string)($data['type'] ?? ''),
            value: $data['value'] ?? null
        );
    }
}
