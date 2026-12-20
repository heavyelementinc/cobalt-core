<?php

namespace Cobalt\DataModel\Types;

use ArrayAccess;
use Closure;
use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\DataModel\Classes\Undefined;
use Cobalt\DataModel\Directives\Filters\Arrays\Each;
use Cobalt\DataModel\Filters\FilterFailed;
use Cobalt\DataModel\Filters\FilterIssue;
use Cobalt\DataModel\Traits\ArrayPrototypes;
use Cobalt\DataModel\Traits\Overloading;
use Cobalt\HTML\Field;
use Countable;
use Iterator;
use IteratorAggregate;
use JsonSerializable;
use MongoDB\Model\BSONArray;
use Override;
use TypeError;

/** 
 * @package Cobalt\DataModel\Types
 * @template T
 * @implements ArrayAccess<int|string, T>
 * @implements IteratorAggregate<int|string, T>
 */
class ArrayType extends Generic implements Iterator, ArrayAccess, Countable {
    use Overloading, ArrayPrototypes; //use ,
    
    protected array $keys = [];
    protected int $index = 0;

    #[Override]
    protected function composeFieldname(string|int $name): string {
        return "$this->fieldname.$name";
    }

    #[Override]
    public function filter(mixed $toValidate, mixed $raw): mixed {
        if($toValidate === null) {
            $this->isNullable($toValidate);
            return null;
        }
        if(!is_array($toValidate)) {
            return $this->filterResult->addIssue($this, "Must be an array");
        }
        if(is_associative_array($toValidate)) {
            return $this->filterResult->addIssue($this, "Must not be an associative array");
        }
        // Implement min/max
        $count = count($toValidate);
        $minimum = $this->directives->min?->getValue();
        if($minimum !== null && $count < $minimum) {
            $this->filterResult->addIssue(
                $this, 
                sprintf("This field needs at least %d values", $minimum)
            );
        }
        $maximum = $this->directives->max?->getValue();
        if($maximum !== null && $count > $maximum) {
            $this->filterResult->addIssue(
                $this, 
                sprintf("This field must be no longer than %d values", $maximum)
            );
        }

        // We only care if it throws a FilterIssue!
        try{ 
            $this->each($toValidate, true);
        } catch (TypeError $e) {
            $this->filterResult->addIssue($this, $e->getMessage(), $e->privateMessage ?? null);
            // throw new FilterFailed($this, $e->getMessage());
        }
        // Implement valid
        return $toValidate;
    }

    #[Override]
    public function setValue($mixed):void {
        // Make sure we return an array
        if(is_null($mixed) && ($this->directives->nullable?->getValue() || $this->directives->clearable?->getValue())) {
            $this->value = null;
            $this->keys = [];
            $this->index = 0;
            return;
        }
        if($mixed instanceof BSONArray) $mixed = $mixed->getArrayCopy();
        // Keep things sane
        if(!is_array($mixed)) throw new TypeError("Must be an array");
        if(is_associative_array($mixed)) throw new TypeError("Must not be an associative array");

        $this->value = $mixed;
        $this->keys = array_keys($mixed);
        $this->index = 0;
    }

    /**
     * Returns an array
     * @param array{'$currentDate':array,'$inc':array,'$min':array,'$max':array,'$mul':array,'$rename':array,'$set':array,'$setOnInsert':array,'$unset':array} $updateArray
     */
    #[Override]
    function toUpdateQueryArray(array &$updateArray) {
        $updateArray['$set'][$this->getFieldDotNotation()] = $this->serialize();
    }
    
    #[Override]
    public function getValue(): mixed {
        $value = $this->getArrayValue();
        if($value === null) return null;
        if($value instanceof BSONArray) $value = $value->getArrayCopy();
        if(!is_array($value)) throw new TypeError("Must be an array");
        return $this->each($value);
    }

    #[Override]
    public function toClientJson(?int $mode = null) {
        $elements = $this->getValue();
        if($elements === null) return null;
        $arr = [];
        foreach($elements as $index => $field) {
            $arr[$index] = $field->toClientJson($mode);
        }
        return $arr;
    }


    public function each(array $element, bool $filter = false):array {
        $c = $this->directives->each?->value;
        /** @var ?Generic $each */
        $each = ($c) ? new $c($this->model, $this->rootModel) : null;

        $elements = [];
        foreach($element as $key => $item) {
            if($item instanceof Generic) {
                if($each !== null && ($item instanceof $each) === false) {
                    throw new TypeError("Element `$key` must be of instance of ".$each::class);
                }
                $elements[$key] = $item;
            } else {
                $elements[$key] = $this->__hydrate($key, $item, $each);
            }

            if($filter && $each !== null) {
                $filterValue = $item instanceof Generic ? $item->getValue() : $item;
                $elements[$key]->__filter($filterValue);
            }
        }

        return $elements;
    }

    protected function getArrayValue(): mixed {
        if($this->hasRawValue()) return $this->value;
        $default = $this->directives?->default;
        if($default !== null) return $default->getValue();
        return [];
    }

    function __get($name) {
        switch($name) {
            case "value":
                return $this->getValue();
        }
        if($this->hasRawValue() && is_array($this->value) && key_exists($name, $this->value)) {
            return $this->get($name);
        }
        if(is_numeric($name)) {
            $value = $this->getValue();
            if(is_array($value) && key_exists($name, $value)) return $this->get($name);
        }
        return parent::__get($name);
    }

    function get($index) {
        $val = $this->getValue() ?? [];
        if(!key_exists($index, $val)) {
            return new Undefined();
        }
        if($val[$index] instanceof Generic) return $val[$index];
        return $this->__hydrate($index, $val[$index], $this->directives->each?->value);
    }

    public function includes(mixed $value):bool {
        $elements = $this->getArrayValue();
        return is_array($elements) && in_array($value, $elements);
    }

    #[Override]
    public function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS) {
        $elements = $this->getValue();
        if($elements === null) return null;
        $serialized = [];
        foreach($elements as $index => $field) {
            $serialized[$index] = $field->serialize($mode);
        }
        return $serialized;
    }

    #[Override]
    function getValidComparisonValues(): ?array {
        return array_keys($this->getValue() ?? []);
    }
    
    #[Override]
    public function offsetExists(mixed $offset): bool {
        $elements = $this->getArrayValue();
        return is_array($elements) && key_exists($offset, $elements);
    }

    /**
     * Debate rages on as to whether we should allow access to this
     * @param mixed $offset 
     * @return mixed 
     */
    #[Override]
    public function offsetGet(mixed $offset): mixed {
        return $this->value[$offset] ?? null;
    }

    #[Override]
    public function offsetSet(mixed $offset, mixed $value): void {
        $this->value[$offset] = $value;
    }

    #[Override]
    public function offsetUnset(mixed $offset): void {
        unset($this->value[$offset]);
    }

    
    #[Override]
    public function current(): mixed {
        $elements = $this->getValue() ?? [];
        return $elements[$this->index] ?? null;
    }

    #[Override]
    public function next(): void {
        $this->index += 1;
    }

    #[Override]
    public function key(): mixed {
        return $this->index;
    }

    #[Override]
    public function valid(): bool {
        $elements = $this->getValue() ?? [];
        return key_exists($this->key(), $elements);
    }

    #[Override]
    public function rewind(): void {
        $this->index = 0;
    }


    // -------------------------------------------------------------- //
    // ---------------------- ARRAY METHODS ------------------------- //
    // -------------------------------------------------------------- //
    
    #[Override]
    public function count(): int {
        return count($this->getValue() ?? []);
    }

    /**
     * @template TValue
     * @template TInitial
     * @param Closure(TInitial, TValue) $callback
     * @return null 
     */

    public function reduce(Closure $callback) {
        return array_reduce($this->value ?? [], $callback);
    }

    public function column(string|int $key, $index = null):array {
        return array_column($this->getValue(), $key, $index);
    }
    
    function field(?string $tag = null, ?string $type = null, array $misc = []):Field {
        if($tag) return parent::field($tag, $type, $misc);
        $field = parent::field('input-array', 'array', $misc);
        // $datalist = $field->document->createElement("datalist");
        // $field->document->appendChild($datalist);
        // $options = $this->options(null, $this->getValue());
        // if($options) $datalist->innerHTML = $options;
        if($this->directives?->valid->weak) {
            $field->element->setAttribute("allow-custom", "allow-custom");
        }
        return $field;
    }

    
    #[Override]
    public function getJSPropertyDetails(): array {
        $elementType = $this->getJSElementType();
        if($elementType === null) {
            return [
                'jsdoc' => 'Array<*>',
                'error' => json_encode('Expected an array', JSON_THROW_ON_ERROR),
                'validation' => 'Array.isArray(__VALUE__)',
                'hydration' => '__VALUE__',
            ];
        }

        $elementDetails = $elementType->getJSPropertyDetails();
        $elementValidation = str_replace('__VALUE__', 'item', $elementDetails['validation']);
        $elementHydration = str_replace('__VALUE__', 'item', $elementDetails['hydration']);
        $details = [
            'jsdoc' => "Array<{$elementDetails['jsdoc']}>",
            'error' => json_encode('Expected an array with valid elements', JSON_THROW_ON_ERROR),
            'validation' => 'Array.isArray(__VALUE__) && __VALUE__.every(item => '."({$elementValidation})".')',
            'hydration' => 'Array.isArray(__VALUE__) ? __VALUE__.map(item => '."({$elementHydration})".') : __VALUE__',
        ];
        if(isset($elementDetails['helpers'])) $details['helpers'] = $elementDetails['helpers'];
        return $details;
    }

    #[Override]
    public function getJSModelDependencies(): array {
        return $this->getJSElementType()?->getJSModelDependencies() ?? [];
    }

    #[Override]
    public function getTSModelDependencies(): array {
        return $this->getJSElementType()?->getTSModelDependencies() ?? [];
    }

    private function getJSElementType(): ?Generic {
        $elementType = $this->directives?->each?->getValue();
        if($elementType instanceof Generic) return $elementType;
        if(!is_string($elementType) || !is_a($elementType, Generic::class, true)) return null;

        return new $elementType($this->model, $this->rootModel);
    }
}

    // /**
    //  * Push elements onto the end of array
    //  * @param mixed ...$values The pushed variables.
    //  * @return int the number of elements in the array.
    //  */

    // public function push():int{
    //     $int = array_push($this->value, ...func_get_args());
    //     $this->keys = array_keys($this->value);
    //     return $int;
    // }

    // public function pop():mixed {
    //     $popped = array_pop($this->value);
    //     $this->keys = array_keys($this->value);
    //     return $popped;
    // }

    // public function shift():mixed {
    //     $shifted = array_shift($this->value);
    //     $this->keys = array_keys($this->value);
    //     return $shifted;
    // }

    // /**
    //  * Prepend elements to the front of the array
    //  * @param mixed ...$values The pushed variables.
    //  * @return int the number of elements in the array.
    //  */

    // public function unshift():int{
    //     $int = array_unshift($this->value, ...func_get_args());
    //     $this->keys = array_keys($this->value);
    //     return $int;
    // }