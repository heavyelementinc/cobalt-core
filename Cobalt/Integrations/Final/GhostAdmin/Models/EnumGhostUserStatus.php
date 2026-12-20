<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostUserStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Locked = 'locked';
}
