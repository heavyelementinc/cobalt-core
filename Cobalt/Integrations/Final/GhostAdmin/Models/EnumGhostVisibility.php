<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostVisibility: string
{
    case Public = 'public';
    case Members = 'members';
    case Paid = 'paid';
}
