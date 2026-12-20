<?php

namespace Cobalt\DataModel\Traits;

use Cobalt\HTML\Field;
use Cobalt\DataModel\Types\Generic;

/**
 * @mixin Generic
 */
trait GenericFields {
    function field(?string $input = null, ?string $type = null, array $misc = ['include_value' => true]):Field {
        $field = new Field(
            $this, 
            $input ?? $this->directives?->field->value ?? "input", 
            $type ?? $this->directives?->field->inputType ?? "text"
            );
        if($misc['include_value'] ?? false) $field->setValue((string)$this);
        return $field;
    }
    
    function getFieldInnerHTMLBefore():string {
        return "";
    }

    function getFieldInnerHTMLAfter():string {
        return "";
    }
}