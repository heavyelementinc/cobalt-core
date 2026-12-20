<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostNewsletterStatus: string
{
    case Active = 'active';
    case Archived = 'archived';
}
