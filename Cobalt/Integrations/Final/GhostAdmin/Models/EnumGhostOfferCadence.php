<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostOfferCadence: string
{
    case Month = 'month';
    case Year = 'year';
}
