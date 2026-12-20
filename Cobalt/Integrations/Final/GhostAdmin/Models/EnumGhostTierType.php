<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostTierType: string
{
    case paid = "paid";
    case free = "free";
}
