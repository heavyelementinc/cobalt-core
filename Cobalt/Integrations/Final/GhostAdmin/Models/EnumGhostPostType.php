<?php

declare(strict_types=1);

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

enum EnumGhostPostType: string
{
    case Post = 'post';
    case Page = 'page';
}
