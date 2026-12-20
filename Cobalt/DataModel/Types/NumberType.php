<?php

namespace Cobalt\DataModel\Types;

use Cobalt\DataModel\Attributes\PrototypeMethod;
use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\DataModel\Classes\Undefined;
use Cobalt\DataModel\Directives\Filters\Max;
use Cobalt\DataModel\Directives\Filters\Min;
use Cobalt\DataModel\Filters\FilterIssue;
use Cobalt\HTML\Field;
use Override;
use TypeError;

class NumberType extends Generic {
    #[Override]
    public function getJSPropertyDetails(): array {
        return [
            'jsdoc' => 'number',
            'error' => json_encode('Expected a finite number', JSON_THROW_ON_ERROR),
            'validation' => 'typeof __VALUE__ === "number" && Number.isFinite(__VALUE__)',
            'hydration' => '__VALUE__',
        ];
    }

    #[Override]
    public function filter(mixed $toValidate, mixed $raw): mixed {
        if(!is_numeric($toValidate)) throw $this->filterResult->addIssue($this, "This field requires a numeric value.");
        $toValidate = $this->filter_pattern($toValidate);
        $min = $this->directives->min;
        $max = $this->directives->max;
                
        if($min instanceof Min && $toValidate < $min->getValue()) {
            $this->filterResult->addIssue($this, sprintf("Value must be greater than or equal to %d",$min->getValue()));
        }
        if($max instanceof Max && $toValidate > $max->getValue()) {
            $this->filterResult->addIssue($this, sprintf("Value must be less than or equal to %d", $max->getValue()));
        }
        return $toValidate;
    }
    
    #[Override]
    public function setValue($mixed):void {
        if($this->directives?->nullable?->value && !$mixed) {
            $this->value = null;
            return;
        }
        if(!is_numeric($mixed)) throw new TypeError("Value `$mixed` is not numeric");
        $this->value = $mixed;
    }

    static public function fromNumerical(string|int|float $data):self {
        if(!is_numeric($data)) throw new TypeError("$data must be numerical value.");
        $str = new self();
        return $str->setValue($data);
    }

    #[Override]
    public function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS) {
        return $this->value ?? new Undefined();
    }

    #[Override]
    function getValidComparisonValues(): ?array {
        return [$this->getValue()];
    }

    #[PrototypeMethod()]
    protected function add(int|float|NumberType $number) {
        $this->value += $number->value ?? $number;
        return $this;
    }

    #[PrototypeMethod()]
    protected function subtract(int|float|NumberType $number) {
        $this->value -= $number->value ?? $number;
        return $this;
    }

    #[PrototypeMethod()]
    protected function multiply(int|float|NumberType $number) {
        $this->value *= $number->value ?? $number;
        return $this;
    }

    #[PrototypeMethod()]
    protected function divide(int|float|NumberType $number) {
        $number = $number->value ?? $number;
        if($number === 0) throw new TypeError("Cannot divide by zero");
        $this->value /= $number;
        return $this;
    }

    #[PrototypeMethod()]
    protected function inc(int|float|NumberType $by) {
        return $this->add($by);
    }

    #[PrototypeMethod()]
    protected function dec(int|float|NumberType $by) {
        return $this->subtract($by);
    }

    #[PrototypeMethod()]
    protected function modulo(int|float|NumberType $by) {
        $this->value %= $by->value ?? $by;
        return $this;
    }

    #[PrototypeMethod()]
    protected function exponent(int|float|NumberType $by) {
        $this->value **= $by->value ?? $by;
        return $this;
    }

    #[PrototypeMethod()]
    protected function abs() {
        $this->value = abs($this->value);
        return $this;
    }

    #[PrototypeMethod()]
    protected function negate() {
        $this->value *= -1;
        return $this;
    }

    #[PrototypeMethod()]
    protected function format(int $decimals = 0, ?string $decimal_separator = '.', ?string $thousands_separator = ',') {
        return number_format($this->getValue(),$decimals, $decimal_separator, $thousands_separator);
    }

    #[PrototypeMethod()]
    protected function avg(int|float|NumberType ...$numbers) {
        $sum = $this->getValue();
        foreach($numbers as $number) {
            $sum += $number->value ?? $number;
        }
        return $sum / (count($numbers) + 1);
    }

    #[PrototypeMethod()]
    protected function ratio(int|float|NumberType $total) {
        $total = $total->value ?? $total;
        if($total === 0) throw new TypeError("Cannot divide by zero");
        return $this->getValue() / $total;
    }

    #[PrototypeMethod()]
    protected function min(int|float|NumberType ...$numbers) {
        $values = [$this->getValue()];
        foreach($numbers as $number) {
            $values[] = $number->value ?? $number;
        }
        return min($values);
    }

    #[PrototypeMethod()]
    protected function max(int|float|NumberType ...$numbers) {
        $values = [$this->getValue()];
        foreach($numbers as $number) {
            $values[] = $number->value ?? $number;
        }
        return max($values);
    }

    function field(string|null $input = null, string|null $type = null, array $misc = ['include_value'=>true]): Field {
        return parent::field($input ?? "input", $type ?? "number", $misc);
    }
}