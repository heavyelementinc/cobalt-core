<?php

namespace Cobalt\Commands\Classes;

use Throwable;

class ToolCommand {
    public function __construct(public string $path){}

    function run() {
        try {
            require $this->path;
        } catch (Throwable $e) {
            say($e->getMessage(),"e");
            return 1;
        }
        return 0;
    }
}