<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

use Cobalt\Integrations\Final\GhostAdmin\Models\EnumGhostInterval;
use Cobalt\Integrations\Final\GhostAdmin\Models\EnumGhostType;

class GhostPlan
{
    public function __construct(
        public string $id = '',
        public string $nickname = '',
        public int $amount = 0,
        public string $currency = '',
        public EnumGhostInterval $interval = EnumGhostInterval::null,
        public EnumGhostType $type = EnumGhostType::recurring,
        public array $tier = [],
    ) {
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        return new self(
            id: (string) ($data['id'] ?? $data['plan_id'] ?? ''),
            nickname: (string) ($data['nickname'] ?? ''),
            amount: (int) ($data['amount'] ?? 0),
            currency: (string) ($data['currency'] ?? ''),
            interval: EnumGhostInterval::tryFrom((string) ($data['interval'] ?? '')) ?? EnumGhostInterval::null,
            type: EnumGhostType::tryFrom((string) ($data['type'] ?? 'recurring')) ?? EnumGhostType::recurring,
            tier: is_array($data['tier'] ?? null) ? $data['tier'] : [],
        );
    }
}
