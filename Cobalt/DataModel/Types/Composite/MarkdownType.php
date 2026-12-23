<?php

namespace Cobalt\DataModel\Types\Composite;

use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\DataModel\Types\StringType;
use Override;
use ParsedownExtra;
use Throwable;

#[JSPrototype("string")]
class MarkdownType extends StringType {
    function strip(bool $safeMode = true) {
        return strip_tags($this->md($safeMode));
    }

    function md(bool $safeMode = true) {
        $pd = new ParsedownExtra();
        $pd->setSafeMode($safeMode);
        return $pd->text($this->getValue() ?? "");
    }

    #[Override]
    function toClientJson(?int $mode = null) {
        if($mode & self::SERIALIZE_MODE_VALUE_DISPLAY) {
            // if(!isset($this->value) || $this->value == "") return "";
            try {
                return $this->md(false);
            } catch(Throwable $e) {
                return "";
            }
        }
        // return parent::toClientJson($mode);
        return $this->getValue();
    }
}