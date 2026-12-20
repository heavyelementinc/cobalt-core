<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostOfferType: string
{
    case Percent = 'percent';
    case Fixed = 'fixed';
}
