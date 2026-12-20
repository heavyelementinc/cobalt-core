<?php

namespace Cobalt\DataModel\Types;

use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\HTML\Field;
use Override;
use Validation\Exceptions\ValidationIssue;

class EnumType extends Generic {

    #[Override]
    public function getJSPropertyDetails(): array {
        $options = $this->directives?->valid?->getValue();
        if(!is_array($options)) return parent::getJSPropertyDetails();

        $values = array_keys($options);
        $types = array_values(array_unique(array_map(
            static fn (int|string $value): string => is_int($value) ? 'number' : 'string',
            $values
        )));
        $allowedValues = json_encode($values, JSON_THROW_ON_ERROR);
        $validation = $this->directives?->valid?->weak
            ? '(typeof __VALUE__ === "string" || typeof __VALUE__ === "number")'
            : "{$allowedValues}.includes(__VALUE__)";

        return [
            'jsdoc' => $types ? implode('|', $types) : '*',
            'error' => json_encode('Value is not an allowed option', JSON_THROW_ON_ERROR),
            'validation' => $validation,
            'hydration' => '__VALUE__',
        ];
    }
    
    #[Override]
    public function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS) {
        return $this->value;
    }

    #[Override]
    public function setValue($mixed): void {
        $this->value = $mixed;
    }

    #[Override]
    public function filter(mixed $toValidate, mixed $raw): mixed {
        $valid = $this->directives?->valid;
        if(!$valid) {
            $this->filterResult->addIssue($this, "This Enum field is missing a validation directive. Cannot safely continue.");
            return $toValidate;
        }
        if(!key_exists($toValidate, $valid->getValue())) {
            if(!$valid->weak) {
                $this->filterResult->addIssue($this, "This is not a valid response");
                return $toValidate;
            }
        }
        return $toValidate;
    }
    
    function field(string|null $tag = null, string|null $type = null, array $misc = []): Field {
        $defaultInputTag = "select";
        $weakInputTag = "input";
        if(!$tag) {
            $tag = $this->directives?->field->tag ?? ($this->directives?->valid->weak) ? $weakInputTag : $defaultInputTag;
            if($tag === $weakInputTag) $type = "text";
        }
        $field = parent::field($tag, $type, $misc);
        if($tag === $defaultInputTag && $field->datalist) {
            $field->element->innerHTML = $field->datalist->innerHTML;
            $field->datalist->remove();
            $field->element->removeAttribute("list");
        }
        return $field;
    }
}