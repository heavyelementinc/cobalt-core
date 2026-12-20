<?php

namespace Cobalt\DataModel\Types;

use Cobalt\DataModel\Attributes\JSPrototype;
use Override;

class BlockType extends Generic {
    #[Override]
    public function getJSPropertyDetails(): array {
        return [
            'jsdoc' => '*',
            'error' => json_encode('Invalid block value', JSON_THROW_ON_ERROR),
            'validation' => 'true',
            'hydration' => '__VALUE__',
        ];
    }

    #[Override]
    public function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS)    {
        return $this->value;
    }

    #[Override]
    public function setValue($mixed): void {
        $this->value = $mixed;
    }

    #[Override]
    public function filter(mixed $unserialized, mixed $raw): mixed {
        return $unserialized;
    }
}