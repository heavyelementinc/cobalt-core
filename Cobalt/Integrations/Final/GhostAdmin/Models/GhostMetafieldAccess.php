<?php

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

class GhostMetafieldAccess {
    function __construct(public EnumGhostMetafieldAccess $member) {}

    static function fromArray(array $data):self {
        return new self(
            member: EnumGhostMetafieldAccess::tryFrom($data['member'])
        );
    }

    function toArray():array {
        return ['member' => $this->member->value];
    }
}