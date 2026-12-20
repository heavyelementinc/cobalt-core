<?php

namespace Cobalt\DataModel\Directives;

use Attribute;
use Cobalt\DataModel\Directives\Base\AbstractStringDirective;

#[Attribute()]
class Field extends AbstractStringDirective {
    function __construct(
        readonly string $tag,
        readonly string $inputType,
        bool $isMethod = false
    ) {
        parent::__construct($tag, $isMethod);
    }
}