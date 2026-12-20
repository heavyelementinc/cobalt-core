<?php

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use DateTime;

class GhostMemberMetafield {
    function __construct(
        public EnumGhostMetafieldNamespace $namespace,//: "custom",
        public string $key,//: "company",
        public string $name,//: "Company",
        public EnumGhostMetafieldType $type,// "short_text",
        public EnumGhostMetafieldStatus $status,// "active",
        public GhostMetafieldAccess $access,//: {"member": "none"},
        public DateTime $created_at,//: "2026-11-02T10:15:00.000Z",
        public ?DateTime $updated_at,//: null
    ) {}

    public static function fromArray(array $data): self {
        return new GhostMemberMetafield(
            namespace: EnumGhostMetafieldNamespace::tryFrom($data['namespace']),
            key: $data['key'],
            name: $data['name'],
            type: EnumGhostMetafieldType::tryFrom($data['type']),
            status: EnumGhostMetafieldStatus::tryFrom($data['status']),
            access: GhostMetafieldAccess::fromArray($data['access']),
            created_at: new DateTime($data['created_at']),
            updated_at: ($data['updated_at']) ? new DateTime($data['updated_at']) : null,
        );
    }
}