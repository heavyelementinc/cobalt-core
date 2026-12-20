<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostNewsletter
{
    public function __construct(
        public ?string $id = null,
        public ?string $uuid = null,
        public ?string $name = null,
        public ?string $description = null,
        public ?string $slug = null,
        public ?EnumGhostNewsletterStatus $status = null,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            id: isset($data['id']) ? (string) $data['id'] : null,
            uuid: isset($data['uuid']) ? (string) $data['uuid'] : null,
            name: isset($data['name']) ? (string) $data['name'] : null,
            description: isset($data['description']) ? (string) $data['description'] : null,
            slug: isset($data['slug']) ? (string) $data['slug'] : null,
            status: isset($data['status']) ? EnumGhostNewsletterStatus::tryFrom((string) $data['status']) : null,
        );
    }
}
