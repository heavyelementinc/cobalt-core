<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostMetafieldType: string {
    case Short_text = "short_text";
    case Long_text = "long_text";
    case List = "list";
    case Address = "address";
    case Phone = "phone";
}