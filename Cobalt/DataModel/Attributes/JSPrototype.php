<?php

namespace Cobalt\DataModel\Attributes;

use Attribute;

#[Attribute()]
class JSPrototype {
    public function __construct(readonly public string $type) {}
}