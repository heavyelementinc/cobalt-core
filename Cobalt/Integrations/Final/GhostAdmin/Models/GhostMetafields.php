<?php

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostMetafields {
    function __construct(
        public ?array $custom
    ) {}

    static function fromArray($data) {
        return new self(custom: $data['custom'] ?? null);
    }

    function toArray():array {
        return ['custom' => $this->custom];
    }
}