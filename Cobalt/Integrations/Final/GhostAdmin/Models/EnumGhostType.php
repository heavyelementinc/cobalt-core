<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostType: string
{
    case recurring = "recurring";
    case one_time = "one_time";
    case donation = "donation";
}
