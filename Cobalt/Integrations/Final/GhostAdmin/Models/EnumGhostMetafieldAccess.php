<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostMetafieldAccess: string {
    case None = "none";
    case Read = "read";
    case Write = "write";
}
