<?php

namespace Cobalt\DataModel\Directives;

use Attribute;
use Cobalt\DataModel\Directives\Base\AbstractBoolDirective;
use Override;

#[Attribute()]
class ExcludeFromEditor extends AbstractBoolDirective {
    protected string $name = "exclude_from_editor";

    function __construct(false $label) {
        return parent::__construct($label);
    }
}