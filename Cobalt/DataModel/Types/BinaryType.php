<?php

namespace Cobalt\DataModel\Types;

use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\HTML\Field;
use Override;
use TypeError;

class BinaryType extends Generic {
    #[Override]
    public function getJSPropertyDetails(): array {
        return [
            'jsdoc' => 'number',
            'error' => json_encode('Expected an integer', JSON_THROW_ON_ERROR),
            'validation' => 'typeof __VALUE__ === "number" && Number.isSafeInteger(__VALUE__)',
            'hydration' => '__VALUE__',
        ];
    }

    #[Override]
    public function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS) {
        return $this->value;
    }

    #[Override]
    public function setValue($mixed): void {
        if(!is_int($mixed)) throw new TypeError("BinaryType must be an integer");
        $this->value = $mixed;
    }

    #[Override]
    public function filter(mixed $toValidate, mixed $raw): mixed {
        if(!is_int($toValidate)) {
            throw $this->filterResult->addIssue($this, "Binary values must supplied with an `int`");
        }
        $this->filter_pattern($toValidate);
        $this->isNullable($toValidate);
        $min = $this->directives->min?->value ?? null;
        $max = $this->directives->min?->value ?? null;
        if($min && $max && $min > $max) return $this->filterResult->addIssue($this, "Impossible filter constraints", "Min/max impossibilitiy. Max is smaller than min");
        if($min && $toValidate < $min) $this->filterResult->addIssue($this, "Value too low (must be no lower than $min)");
        if($max && $toValidate > $max) $this->filterResult->addIssue($this, "Value too high (must be no greater than $max)");
        return $toValidate;
    }

    function field(?string $tag = null, ?string $type = null, array $misc = []):Field {
        $field = parent::field($tag ?? "input-binary", $type ?? "number", ['include_value' => false, ...$misc]);
        $field->element->appendChild($field->datalist);
        $none = $field->datalist->querySelector("[value=\"0\"]");
        if($none) $none->remove();
        $value = (int)$this->getValue();
        foreach($this->getValid() as $key => $name) {
            if(($value & $key) === 0) continue;
            $option = $field->datalist->querySelector("[value=\"$key\"]");
            $option->setAttribute("selected","selected");
        }
        return $field;
    }

    function translateSetFlags(array $flagNames, mixed $value):array {
        $val = $this->getValue();
        if(!$val) return [];
        return BinaryType::flagsToArray($val, $flagNames, $value);
    }

    static function flagsToArray(int $number, array $flagNames, mixed $truthyValue):array {
        $names = [];
        foreach($flagNames as $mask => $name) {
            if($number |= $mask) $names[$name] = $truthyValue;
        }
        return $names;
    }

    public function and($value)
    {
        return $this->value & $value;
    }

    public function or($value)
    {
        return $this->value | $value;
    }

    public function xor($value)
    {
        return $this->value ^ $value;
    }

    public function not() {
        return ~$this->value;
    }

    public function left($places = 1) {
        return $this->value << $places;
    }

    public function right($places = 1) {
        return $this->value >> $places;
    }

    public function includes($value) {
        return (bool)$this->and($value);
    }

    public function set(int $flags) {
        $this->value |= $flags;
    }
    public function unset(int $flags) {
        $this->value ^= $flags;
    }
}