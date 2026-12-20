<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostMemberStatus: string
{
    case Free = 'free';
    case Paid = 'paid';
    case Comped = 'comped';
}
