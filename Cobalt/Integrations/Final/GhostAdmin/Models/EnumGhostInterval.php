<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostInterval: string
{
    case year = "year";
    case month = "month";
    case null = "null";
}
