<?php

namespace Cobalt\Integrations\Final\GhostAdmin\Models;

interface GhostModelInterface {
    static public function fromArray(array $data):self;
    public function toArray():array;
}