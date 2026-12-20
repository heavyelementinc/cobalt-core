<?php

namespace Cobalt\Commands\Native;

use Cobalt\Commands\Classes\CommandInterface;
use Cobalt\Commands\Classes\CommandList;
use Override;
use Cobalt\Commands\Classes\CommandItem;
use Cobalt\Commands\Classes\ToolCommand;

class Tool extends CommandInterface {
    const TOOL_DIRS = [__ENV_ROOT__ . "/tools/", __APP_ROOT__ . "/tools/"];

    #[Override]
    public function validCommands(): CommandList {
        $commandList = new CommandList();
        // $commandList->add(new CommandItem($this, 'default', 'default_error'), true);
        $this->enumerate_tool_scripts(self::TOOL_DIRS[0], $commandList);
        $this->enumerate_tool_scripts(self::TOOL_DIRS[1], $commandList);
        return $commandList;
    }

    function default_error() {
        say("Must specify a tool to run", 'e');
        return 0;
    }

    private function enumerate_tool_scripts(string $directory, CommandList $commandList) {
        if(!is_dir($directory)) return;
        $paths = scandir($directory);
        foreach($paths as $path) {
            if($path === "." || $path === "..") continue;
            $canonical = $directory . "$path";
            if(!is_dir($canonical)) continue;
            $p = $canonical . "/package.php";
            if(!is_file($p)) continue;
            $packageDetails = array_merge([
                'name' => strtolower($path),
                'file' => '/tool.php',
                'description' => "Generate this app's settings doc",
            ],(include $p) ?? []);
            $packageDetails['file'] = $canonical . "/{$packageDetails["file"]}";
            if(!is_file($packageDetails['file'])) continue;
            $cmd = new CommandItem(new ToolCommand($packageDetails['file']), $path, 'run');
            $cmd->setDescription($packageDetails['description']);
            $commandList->add($cmd, false);
        }
    }

    #[Override]
    public function handleFlags(array $flags, CommandItem $item, string $method, array $arguments): int {
        // throw new \Exception('Not implemented');
        return 0;
    }

}