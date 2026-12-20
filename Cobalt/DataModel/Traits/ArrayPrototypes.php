<?php

namespace Cobalt\DataModel\Traits;

use Cobalt\DataModel\Types\ArrayType;

/**
 * @mixin ArrayType
 */
trait ArrayPrototypes {
    public function push(...$values):int {
        $value = $this->getValue();
        $result = array_push($value, ...$values);
        $this->value = $value;
        return $result;
    }

    public function pop():mixed {
        $value = $this->getValue() ?? [];
        $popped = array_pop($value);
        $this->value = $value;
        return $popped;
    }

    public function shift():mixed {
        $value = $this->getValue() ?? [];
        $popped = array_shift($value);
        $this->value = $value;
        return $popped;
    }

    public function unshift(...$values):int {
        $value = $this->getValue() ?? [];
        $popped = array_unshift($value, ...$values);
        $this->value = $value;
        return $popped;
    }
}