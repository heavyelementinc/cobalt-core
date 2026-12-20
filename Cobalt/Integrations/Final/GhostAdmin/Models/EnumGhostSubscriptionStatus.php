<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostSubscriptionStatus: string
{
    case Active = 'active';
    case Canceled = 'canceled';
}
