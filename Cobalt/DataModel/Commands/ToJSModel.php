<?php

namespace Cobalt\DataModel\Commands;

use Cache\Manager;
use Cobalt\Commands\Attributes\AcceptsFlags;
use Cobalt\Commands\Attributes\Description;
use Cobalt\Commands\Classes\CommandInterface;
use Cobalt\Commands\Classes\CommandList;
use Override;
use Cobalt\Commands\Classes\CommandItem;
use Cobalt\DataModel\Types\DocumentType;
use Cobalt\DataModel\Types\DictionaryType;
use ReflectionClass;

class ToJSModel extends CommandInterface {
    #[Description("Convert all models to JS")]
    #[AcceptsFlags(
        "--dir - Output directory (otherwise, writes to STDOUT)",
        "-m - Recursively makes a directory if it doesn't exist",
    )]
    function all(string $type = "type"): int {
        $router = new \Routes\Router("web", "cli");
        $router->init_route_table();
        $router->get_routes();

        if(!isset($this->flags['dir'])) {
            $cache = new Manager("something");
            $this->flags['dir'] = $cache->cache_dir . "/js-precomp/Models/";
            $this->flags['m'] = true;
        }

        $models = [];
        foreach($router->routes as $methods) {
            foreach($methods as $routes) {
                foreach($routes as $route) {
                    $controller = $route['controller'] ?? null;
                    if(!is_string($controller) || !str_contains($controller, '@')) continue;

                    [$modelClass, $method] = explode('@', $controller, 2);
                    if($method !== 'createFromFormData' || !class_exists($modelClass) || !is_a($modelClass, DocumentType::class, true)) continue;

                    $models[$modelClass] = true;
                }
            }
        }

        $result = COBALT_COMMAND_SUCCESS;
        foreach(array_keys($models) as $modelClass) {
            switch($type) {
                case "make":
                    if($this->make($modelClass) !== COBALT_COMMAND_SUCCESS) {
                        $result = COBALT_COMMAND_UNKNOWN_ERR;
                    }
                    break;
                default:
                    if($this->type($modelClass) !== COBALT_COMMAND_SUCCESS) {
                        $result = COBALT_COMMAND_UNKNOWN_ERR;
                    }
                    break;
            }
        }

        return $result;
    }

    
    #[Description("Convert a model to TypeScript interfaces")]
    #[AcceptsFlags(
        "--dir - Output directory (otherwise, writes to STDOUT)",
        "-m - Recursively makes a directory if it doesn't exist",
    )]
    function type(string $fullyQualifiedModel): int {
        if(!class_exists($fullyQualifiedModel) || !is_a($fullyQualifiedModel, DictionaryType::class, true)) {
            return COBALT_COMMAND_UNKNOWN_ERR;
        }

        $reflection = new ReflectionClass($fullyQualifiedModel);
        if(!$reflection->isInstantiable()) return COBALT_COMMAND_UNKNOWN_ERR;

        $interfaces = [];
        $this->generateTypeScriptInterface(new $fullyQualifiedModel(), $interfaces);
        $source = implode("\n\n", $interfaces) . "\n";
        if(!isset($this->flags['dir'])) {
            print($source);
            return COBALT_COMMAND_SUCCESS;
        }

        $output = $this->flags['dir'] ?? '';
        if($output !== '' && $output[0] !== DIRECTORY_SEPARATOR) {
            $output = getcwd() . DIRECTORY_SEPARATOR . $output;
        }
        $directory = rtrim($output, DIRECTORY_SEPARATOR);
        if(!is_dir($directory)) {
            if(!isset($this->flags['m']) || !$this->flags['m']) {
                say("Directory is missing. Use -m flag to recursively create the target directory", "e");
                return COBALT_COMMAND_UNKNOWN_ERR;
            }
            if(!mkdir($directory, recursive: true)) {
                say(sprintf("Could not create directory %s", fmt($directory, "normal")), "e");
                return COBALT_COMMAND_UNKNOWN_ERR;
            }
        }

        $directory = realpath($directory);
        $outputFile = $directory . DIRECTORY_SEPARATOR . $reflection->getShortName() . ".d.ts";
        if(!is_writable($directory)) {
            print(fmt("$outputFile is not writeable.", "e"));
        }
        if(file_put_contents($outputFile, $source) === false) {
            printf(fmt("Failed to write %s\n", "e"), $outputFile);
            return COBALT_COMMAND_UNKNOWN_ERR;
        }

        printf("Wrote %d bytes to %s\n", filesize($outputFile), fmt($outputFile, "s"));
        return COBALT_COMMAND_SUCCESS;
    }

    /** @param array<class-string<DictionaryType>, string> $interfaces */
    private function generateTypeScriptInterface(DictionaryType $model, array &$interfaces): void {
        $modelClass = $model::class;
        if(isset($interfaces[$modelClass])) return;
        $interfaces[$modelClass] = '';

        $className = (new ReflectionClass($modelClass))->getShortName();
        $fields = [];
        foreach($model as $propertyName => $field) {
            if($field->directives?->private?->getValue() === true) continue;

            foreach($field->getTSModelDependencies() as $dependency) {
                $this->generateTypeScriptInterface($dependency, $interfaces);
            }

            $details = $field->getTSTypeDetails();
            $type = $details['type'];
            if($details['nullable']) $type .= ' | null';
            $property = json_encode((string)$propertyName, JSON_THROW_ON_ERROR);
            $optional = $details['optional'] ? '?' : '';
            $fields[] = "    {$property}{$optional}: {$type};";
        }

        $interfaceLines = ["export interface {$className} {"];
        if($model instanceof DocumentType) $interfaceLines[] = '    _id?: string;';
        array_push($interfaceLines, ...$fields);
        $interfaceLines[] = '}';
        $interfaces[$modelClass] = implode("\n", $interfaceLines);
    }

    #[Description("Convert a FQ Class Name to a JS class")]
    #[AcceptsFlags(
        "--dir - Output directory (otherwise, writes to STDOUT)",
        "-m - Recursively makes a directory if it doesn't exist",
    )]
    function make(string $fullyQualifiedModel): int {
        if(!class_exists($fullyQualifiedModel) || !is_a($fullyQualifiedModel, DocumentType::class, true)) {
            return COBALT_COMMAND_UNKNOWN_ERR;
        }

        $reflection = new \ReflectionClass($fullyQualifiedModel);
        if(!$reflection->isInstantiable()) return COBALT_COMMAND_UNKNOWN_ERR;

        $models = [];
        $helpers = [];
        $this->generateModelClass(new $fullyQualifiedModel(), $models, $helpers);
        $exportedModels = [];
        foreach($models as $modelClass => $modelSource) {
            $export = ($modelClass === $fullyQualifiedModel) ? 'export default ' : 'export ';
            $exportedModels[] = $export.$modelSource;
        }
        $source = implode("\n\n", $helpers);
        if($source !== '') $source .= "\n\n";
        $source .= implode("\n\n", $exportedModels)."\n";
        if(!isset($this->flags['dir'])) {
            print($source);
            return COBALT_COMMAND_SUCCESS;
        }
        $output = $this->flags['dir'] ?? '';
        if($output !== '' && $output[0] !== DIRECTORY_SEPARATOR) {
            $output = getcwd() . DIRECTORY_SEPARATOR . $output;
        }
        $directory = rtrim($output, DIRECTORY_SEPARATOR);
        if(!is_dir($directory)) {
            if(!isset($this->flags['m']) || !$this->flags['m']) {
                say("Directory is missing. Use -m flag to recursively create the target directory", "e");
                return COBALT_COMMAND_UNKNOWN_ERR;
            }
            $dir = mkdir($directory, recursive: true);
            if($dir == false) {
                say(sprintf("Could not create directory %s",fmt($directory,"normal")), "e");
                return COBALT_COMMAND_UNKNOWN_ERR;
            }
        }
        $directory = realpath($directory);

        $output = $directory . DIRECTORY_SEPARATOR . $reflection->getShortName() . ".js";
        if(!is_writable($directory)) {
            print(fmt("$output is not writeable.",'e'));
        }
        $result = file_put_contents($output, $source);
        if($result === false) {
            printf(fmt("Failed to write %s\n", 'e'), $output);
            return COBALT_COMMAND_UNKNOWN_ERR;
        }
        printf("Wrote %d bytes to %s\n", filesize($output), fmt($output,'s'));
        return COBALT_COMMAND_SUCCESS;
    }

    private function generateModelClass(DictionaryType $model, array &$models, array &$helpers): void {
        $modelClass = $model::class;
        if(isset($models[$modelClass])) return;
        $models[$modelClass] = '';

        $className = (new ReflectionClass($modelClass))->getShortName();
        $fields = [];
        $fieldIndex = 0;
        foreach($model as $propertyName => $field) {
            if($field->directives?->private?->getValue() === true) continue;

            foreach($field->getJSModelDependencies() as $dependency) {
                $this->generateModelClass($dependency, $models, $helpers);
            }

            $details = $field->getJSPropertyDetails();
            foreach($details['helpers'] ?? [] as $helperName => $helperSource) {
                $helpers[$helperName] = $helperSource;
            }

            $fields[] = [
                'name' => $propertyName,
                'type' => $field,
                'index' => $fieldIndex++,
            ];
        }

        $classLines = [
            "class {$className} {",
            "    constructor(document) {",
            "        if (document === null || typeof document !== \"object\" || Array.isArray(document)) {",
            "            throw new TypeError(\"{$className} expects a document object\");",
            "        }",
            "        if (Object.prototype.hasOwnProperty.call(document, \"_id\")) {",
            "            /** @type {string} */",
            "            this._id = document._id;",
            "        }",
        ];
        foreach($fields as $field) {
            $field['type']->getJSModelConstructor($field['name'], $classLines);
        }
        $classLines[] = "    }";
        $classLines[] = "";
        $classLines[] = "    /**";
        $classLines[] = "     * @param {?object} document";
        $classLines[] = "     * @returns {?$className}";
        $classLines[] = "     */";
        $classLines[] = "    static from(document) {";
        $classLines[] = "        if(document === null) return null;";
        $classLines[] = "        return new this(document);";
        $classLines[] = "    }";

        foreach($fields as $field) {
            $field['type']->getJSModelFields($field['name'], $classLines, $field['index']);
        }

        $classLines[] = "    toJSON() {";
        $classLines[] = "        const document = {};";
        $classLines[] = "        if (typeof this._id !== \"undefined\") document._id = this._id;";
        foreach($fields as $field) {
            $property = json_encode($field['name'], JSON_THROW_ON_ERROR);
            $classLines[] = "        if (typeof this[{$property}] !== \"undefined\") document[{$property}] = this[{$property}];";
        }
        $classLines[] = "        return document;";
        $classLines[] = "    }";

        $classLines[] = "}";
        $models[$modelClass] = implode("\n", $classLines);
    }

    #[Override]
    public function validCommands(): CommandList {
        $cl = new CommandList();
        $cl->add(new CommandItem($this, "all", "all"));
        $cl->add(new CommandItem($this, "make", "make", true));
        $cl->add(new CommandItem(instance: $this, name: "type", method: "type"));
        return $cl;
    }

    #[Override]
    public function handleFlags(array $flags, CommandItem $item, string $method, array $arguments): int {
        $this->flags = $flags;
        return COBALT_COMMAND_SUCCESS;
    }
}