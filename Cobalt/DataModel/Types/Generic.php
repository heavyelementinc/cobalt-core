<?php

namespace Cobalt\DataModel\Types;

use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\DataModel\Types\DictionaryType;
use Cobalt\DataModel\Classes\Undefined;
use Cobalt\DataModel\Directives\Base\DirectiveCommon;
use Cobalt\DataModel\Classes\DirectiveList;
use Cobalt\DataModel\Filters\FilterResult;
use Cobalt\DataModel\Traits\IndexMethods;
use Cobalt\DataModel\Traits\GenericFields;
use Cobalt\DataModel\Traits\GenericFilters;
use Cobalt\DataModel\Traits\GenericPrototypes;
use JsonSerializable;
use ReflectionAttribute;
use ReflectionClass;
use ReflectionProperty;
use Stringable;
use TypeError;

/**
 * The final boss of generic types in Cobalt Engine. *All* schemas and their 
 * fields are based on this abstract class.
 * 
 * @property mixed|null $value
 * @property mixed|Undefined $raw - Returns the raw value OR Undefined
 * @property string $name
 * @property ?DictionaryType $model
 * @property DirectiveList $directives
 * @package Cobalt\DataModel\Types
 */
abstract class Generic implements Stringable, JsonSerializable {
    use GenericPrototypes, GenericFilters, GenericFields, IndexMethods;
    protected mixed $value;
    protected string $name;
    protected string $fieldname;
    // An array may be a model
    protected null|DictionaryType|ArrayType $model = null;
    protected null|DictionaryType $rootModel = null;

    readonly DirectiveList $directives;

    function __construct(null|DictionaryType|ArrayType $model = null, ?DictionaryType $rootModel = null) {
        if(!is_null($model)) {
            $this->setModel($model);
            $this->setRootModel($rootModel ?? $model);
        } else if ($this instanceof DictionaryType || $this instanceof ArrayType) {
            $model = $this;
        }
        
        $this->directives = new DirectiveList($this);
        // Handle built-in attributes
        $class = new ReflectionClass($this);
        $classAttributes = $class->getAttributes();
        $this->handleAttributes($classAttributes, $this->directives);
    }

    /**
     * @param ReflectionAttribute[] $attributes 
     * @param DirectiveList $list 
     * @return void 
     */
    static function handleAttributes(array $attributes, DirectiveList $list) {
        foreach($attributes as $attribute) {
            $instance = $attribute->newInstance();
            if($instance instanceof DirectiveCommon == false) continue;
            $list->addDirective($instance);
        }
    }

    /**
     * Called when typecasing this Generic into a string
     * @return string 
     */
    // #[Override]
    public function __toString(): string {
        return $this->display() ?? "";
    }

    /**
     * Returns the current Generic in a way that's suitable for 
     * comparison with the Valid directive.
     * 
     * The option $key will be compared to this array using `in_array`
     * @return null|array<int|string>
     */
    public function getValidComparisonValues(): null|array {
        return [$this->getValue()];
    }

    public function toClientJson(?int $mode = null){ 
        if(!$mode) $mode = self::SERIALIZE_MODE_ONLY_PUBLIC + self::SERIALIZE_MODE_VALUE_DISPLAY + self::SERIALIZE_MODE_INCLUDE_FOREIGN_FIELDS;
        if($mode & self::SERIALIZE_MODE_VALUE_DISPLAY) return $this->display();
        return $this->getValue();
    }

    // #[Override]
    public function jsonSerialize(): mixed {
        return $this->serialize();
    }

    /**
     * Returns a "canonicalized" version of the value from the client during the
     * filter process.
     * 
     * @param mixed $value 
     * @return mixed 
     */
    public function jsonUnserialize(mixed $value):mixed {
        return $value;
    }

    const SERIALIZE_MODE_ALL_FIELDS = 1;
    const SERIALIZE_MODE_ONLY_MODIFIED = 2;
    const SERIALIZE_MODE_ONLY_PUBLIC = 4;
    const SERIALIZE_MODE_VALUE_DISPLAY = 8;
    const SERIALIZE_MODE_INCLUDE_FOREIGN_FIELDS = 16;
    const SERIALIZE_MODE_INCLUDE_ID = 32;
    /**
     * Returns the raw data that's suitable for database storage
     * @return mixed 
     */
    abstract function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS);
    /**
     * Sets the value of this Generic
     * @param mixed $mixed 
     * @return Generic 
     */
    abstract function setValue($mixed):void;

    /**
     * Returns the value of this Genric. This method should
     * always return the canonincal value (either it's explicit value
     * or the value as defined by computed directives).
     * 
     * It is called by the $generic->value getter!
     * 
     * Use `$generic->value ?? "Some value"` for nullish coalescence
     * @return mixed the canonincal value of this Generic
     */
    public function getValue(): mixed {
        if(!$this->hasRawValue()) {
            // if($this->directives->hasDirective('default')) {
            return $this->directives?->default?->getValue();
            // } else {
            //     return null;
            // }
        }
        return $this->value;
    }

    protected function hasRawValue(): bool {
        return isset($this->value) || (new ReflectionProperty(self::class, 'value'))->isInitialized($this);
    }

    protected function getRawValue(): mixed {
        return $this->hasRawValue() ? $this->value : new Undefined();
    }

    function __get($name) {
        switch($name) {
            case "value":
                return $this->getValue();
            case "raw":
                return $this->getRawValue();
            case "name":
                return $this->name;
            case "model":
                return $this->model;
            case "root":
            case "rootModel":
                return $this->rootModel;
            case "directives":
                return $this->directives;
        }

        if(isset($this->directive->{$name})) {
            return $this->directives->{$name};
        }
    }

    function __set($name, $value) {
        switch($name) {
            case "value":
                return $this->setValue($value);
            case "name":
                return $this->setName($value);
            case "model":
                return $this->setModel($value);
            case "root":
            case "rootModel":
                return $this->rootModel = $value;
            default:
                throw new TypeError("Field `$name` is not defined and this model does not support overloading");
        }
    }

    /**
     * Defines the parent model
     * @param DictionaryType|ArrayType $model 
     * @return void 
     */
    function setModel(DictionaryType|ArrayType $model) {
        $this->model = $model;
    }

    function setRootModel(DictionaryType $model) {
        $this->rootModel = $model;
    }

    /**
     * Set the fieldname of this Generic
     * @param string $name 
     * @return void 
     */
    function setName(string $name, ?string $fieldname = null) {
        $this->name = $name;
        $this->fieldname = $fieldname ?? $name;
    }

    /**
     * Returns the list of directives for this Generic
     * @return DirectiveList
     */
    function getDirectives():DirectiveList {
        return $this->directives;
    }

    function addDirective(DirectiveCommon $directive):self {
        $this->directives[$directive->getName()] = $directive;
        return $this;
    }

    function getFieldDotNotation(?string $prefix = null) {
        $fieldname = $this->name ?? "";//throw new TypeError("Failed to find fieldname");
        $current = $this->model;
        while(true) {
            if(is_null($current)) break;
            if($current === $this->rootModel) break;
            $name = $current->name;
            if($name) $fieldname = "$name.$fieldname";
            $current = $current->model;
        }
        return $fieldname;
    }

    public function getJSPropertyDetails(): array {
        return [
            'jsdoc' => '*',
            'error' => json_encode('Invalid value', JSON_THROW_ON_ERROR),
            'validation' => 'true',
            'hydration' => '__VALUE__',
        ];
    }

    /** @return array<DictionaryType> */
    public function getJSModelDependencies(): array {
        return [];
    }

    public function getTSTypeDetails(): array {
        $type = str_replace('*', 'unknown', $this->getJSPropertyDetails()['jsdoc']);
        return [
            'type' => str_replace('|', ' | ', $type),
            'nullable' => $this->directives?->nullable?->getValue() === true,
            'optional' => true,
        ];
    }

    /** @return array<DictionaryType> */
    public function getTSModelDependencies(): array {
        return [];
    }

    public function getJSModelConstructor(string $field, array &$classLines): void {
        $property = json_encode($field, JSON_THROW_ON_ERROR);
        $classLines[] = "        if (Object.prototype.hasOwnProperty.call(document, {$property})) {";
        $classLines[] = "            this[{$property}] = document[{$property}];";
        $classLines[] = "        }";
    }

    public function getJSModelFields(string $field, array &$classLines, int $index): void {
        $type = $this->getJSPropertyDetails();
        $nullable = $this->directives?->nullable?->getValue() === true;
        $type['nullable'] = $nullable;
        $type['jsdoc'] .= $nullable ? '|null' : '';
        $property = json_encode($field, JSON_THROW_ON_ERROR);
        $storage = 'field'.$index;

        $classLines[] = "    /** @type {{$type['jsdoc']}} */";
        $classLines[] = "    #{$storage};";
        $classLines[] = $this->getJSModelFieldGetterHydration($property, $type, $storage, $index);
        $classLines[] = $this->getJSModelFieldSetterHydration($property, $type, $storage, $index);
    }

    protected function getJSModelFieldGetterHydration(string $field, array $type, string $storage, int $index): string {
        return "    get [{$field}]() {\n        return this.#{$storage};\n    }";
    }

    protected function getJSModelFieldSetterHydration(string $field, array $type, string $storage, int $index): string {
        $validation = str_replace('__VALUE__', 'value', $type['validation']);
        $hydration = str_replace('__VALUE__', 'value', $type['hydration']);
        $lines = ["    set [{$field}](value) {"];

        if($type['nullable']) {
            $lines[] = '        if (value === null) {';
            $lines[] = "            this.#{$storage} = null;";
            $lines[] = '            return;';
            $lines[] = '        }';
        }

        if($validation !== 'true') {
            $lines[] = "        if (!({$validation})) {";
            $lines[] = "            throw new TypeError({$type['error']});";
            $lines[] = '        }';
        }

        $lines[] = "        this.#{$storage} = {$hydration};";
        $lines[] = '    }';
        return implode("\n", $lines);
    }
}