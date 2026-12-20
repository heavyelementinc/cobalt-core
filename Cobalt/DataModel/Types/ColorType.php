<?php

namespace Cobalt\DataModel\Types;

use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\HTML\Field;

class ColorType extends StringType {
    function field(string|null $input = null, string|null $type = null, array $misc = []): Field {
        return parent::field($input, $type ?? "color", $misc);
    }
}