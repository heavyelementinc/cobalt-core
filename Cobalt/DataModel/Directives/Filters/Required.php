<?php

namespace Cobalt\DataModel\Directives\Filters;

use Attribute;
use Cobalt\DataModel\Directives\Base\AbstractBoolDirective;
use Override;

#[Attribute()]
class Required extends AbstractBoolDirective {
    const DEFAULT_VALUE = false;
}