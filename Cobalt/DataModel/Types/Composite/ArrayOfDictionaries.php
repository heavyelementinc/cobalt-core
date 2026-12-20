<?php

namespace Cobalt\DataModel\Types\Composite;

use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\DataModel\Directives\AllowOverloading;
use Cobalt\DataModel\Types\ArrayType;
use Cobalt\DataModel\Types\DictionaryType;
use Cobalt\HTML\Field;
use Exception;
use Override;

#[JSPrototype("array")]
class ArrayOfDictionaries extends ArrayType {
    #[Override]
    public function setValue($mixed): void {
        if(is_null($mixed) && $this->directives->nullable?->getValue()) {
            $this->value = [];
            return;
        }
        if(!is_iterable($mixed)) throw new Exception("$this->name must be an array or iterable");
        $this->value = [];
        /** @var array $doc */
        foreach($mixed as $doc) {
            /** @var DictionaryType $each */
            $each = $this->directives?->each?->getValue() ?? new DictionaryType($this, $this->rootModel);
            $each->directives->addDirective(new AllowOverloading(true));
            $each->setValue($doc);
            $this->value[] = $each;
        }
        $this->keys = array_keys($this->value);
        $this->index = 0;
    }

    #[Override]
    public function filter(mixed $toValidate, mixed $raw):mixed {
        if(!is_iterable($toValidate)) {
            $this->filterResult->addIssue($this, "Must be an iterable");
        }
        $count = count($toValidate);
        $min = $this->directives?->min?->getValue();
        $max = $this->directives?->max?->getValue();
        if($min && $count < $min) {
            $this->filterResult->addIssue($this, sprintf("Must contain at least %d items", $min));
        }
        if($max && $count > $max) {
            $this->filterResult->addIssue($this, sprintf("Must contain no more than %d items", $max));
        }

        $this->value = [];
        $result = [];
        foreach($toValidate as $i => $doc) {
            $each = $this->directives?->each?->getValue() ?? new DictionaryType($this, $this->rootModel);
            $each->setValue($doc);
            $this->value[] = $each;
            $result[$i] = $each->filter($toValidate[$i], $raw[$i]);
        }
        return $result;
    }

    public function field(string|null $tag = null, string|null $type = null, array $misc = []): Field {
        $field = parent::field($tag ?? "input-array-object", $type ?? "array", $misc);
        /** @var DictionaryType $doc */
        foreach($this->getValue() as $doc) {
            $formData = [];
            $navLinks = [];
            $doc->toForm($formData, $navLinks);
            $field->element->innerHTML .= join("",$formData);
        }
        /** @var  DictionaryType $generic */
        $generic = $this->directives?->each?->getValue();
        if($generic) {
            $formData = [];
            $navLinks = [];
            $generic->toForm($formData, $navLinks);
        }
        $field->element->innerHTML .= "<template>".join("",$formData)."</template>";
        return $field;
    }

    public function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS) {
        $arr = [];
        foreach($this as $field) {
            $arr []= $field->serialize($mode);
        }
        return $arr;
    }
}