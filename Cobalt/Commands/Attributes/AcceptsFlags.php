<?php

namespace Cobalt\Commands\Attributes;
use \Attribute;

#[Attribute]
class AcceptsFlags {
    /** @var array<int,string> */
    public array $accepts = [];
    
    public function __construct(string ...$accepts){
        $this->accepts = $accepts;
    }
}