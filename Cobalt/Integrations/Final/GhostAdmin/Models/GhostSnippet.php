<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostSnippet
{
    public function __construct(
        public string $id = '',
        public string $name = '',
        public ?string $mobiledoc = null,
        public ?string $lexical = null,
        public ?DateTime $created_at = null,
        public ?DateTime $updated_at = null
    ) {
    }
    /** @param array<string,mixed> $data */ public static function fromArray(array $data): self
    {
        return new self(
            id: (string)($data['id'] ?? ''),
            name: (string)($data['name'] ?? ''),
            mobiledoc: isset($data['mobiledoc']) ? (string)$data['mobiledoc'] : null,
            lexical: isset($data['lexical']) ? (string)$data['lexical'] : null,
            created_at: isset($data['created_at']) ? new DateTime((string)$data['created_at']) : null,
            updated_at: isset($data['updated_at']) ? new DateTime((string)$data['updated_at']) : null
        );
    }
}
