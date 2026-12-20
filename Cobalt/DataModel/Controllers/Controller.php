<?php

namespace Cobalt\DataModel\Controllers;

use Cobalt\Database\Interfaces\DeleteResult;
use Cobalt\Database\Interfaces\InsertOneResult;
use Cobalt\Database\Interfaces\UpdateResult;
use Cobalt\DataModel\Controllers\Traits\ControllerIndex;
use Cobalt\DataModel\Filters\FilterResult;
use Cobalt\DataModel\Types\DocumentType;
use Error;
use MongoDB\BSON\ObjectId;
use ReflectionClass;
use Routes\Route;

/**
 * @mixin DocumentType
 */
trait Controller {
    use ControllerIndex;
    
    readonly string $path;
    /**
     * Convert the consuming class's namespace into a filesystem path.
     *
     * @param string $basePath Optional base directory prefix (e.g., '/var/www/app/src').
     * @param string $separator Directory separator (defaults to DIRECTORY_SEPARATOR).
     */
    protected function getPathFromNamespace(
            string $basePath = '',
            string $separator = DIRECTORY_SEPARATOR
        ): string {
        if(isset($this->path)) return $this->path;
        $fqcn = static::class;
        $lastSlashPos = strrpos($fqcn, '\\');

        // Class is in the global namespace
        if ($lastSlashPos === false) {
            $namespacePath = '';
        } else {
            $namespace = substr($fqcn, 0, $lastSlashPos);
            $namespacePath = str_replace('\\', $separator, $namespace);
        }

        $trimmedBase = rtrim($basePath, '/\\');

        if ($trimmedBase === '') {
            return $namespacePath;
        }
        $this->path = $namespacePath === ''
            ? $trimmedBase
            : $trimmedBase . $separator . $namespacePath;
        
        return $this->path;
    }

    static function friendlyName() {
        return (new ReflectionClass(static::className()))->getShortName();
    }

    static function className() {
        return static::class;
    }


    /**
     * Returns the path to the form template for this document
     * @return string 
     */
    abstract function pathToFormView():string;

    function new() {

    }

    function edit(ObjectId $id) {

    }

    function create(DocumentType $document):InsertOneResult {
        throw new Error(message: "Not Implemented");
    }

    function read(ObjectId $id):?DocumentType {
        throw new Error("Not Implemented");
    }

    function update(ObjectId $id, DocumentType $document):UpdateResult {
        throw new Error("Not Implemented");
    }

    function destroy(ObjectId $id):DeleteResult {
        throw new Error("Not Implemented");
    }

    // /**
    //  * 
    //  * @return array{}
    //  */
    // static function web():array {
    //     return [];
    // }

    /**
     * 
     * @return array{index:Object,edit:Object}
     */
    public static function admin():array {
        $baseRoute = strtolower(static::friendlyName());
        Route::s_get("/$baseRoute", static::className()."@indexGetIndex");
        Route::s_get("/$baseRoute/new", static::className()."@editorGetNewForm");
        Route::s_get("/$baseRoute/{id}/edit", static::className()."@editorGetForm");
        return [];
    }

    /**
     * 
     * @return array{create:Object,read:Object,update:Object,destroy:Object}
     */
    static function apiv1():array {
        $baseRoute = strtolower(static::friendlyName());
        Route::s_post("/$baseRoute/create", static::className()."@createFromFormData");
        Route::s_delete("/$baseRoute/batch", static::className()."@batchDelete");
        // Route::s_put("/$baseRoute/batch", static::className()."@batchModify");
        Route::s_post("/$baseRoute/{id}/update", static::className()."@updateFromFormData");
        Route::s_delete("/$baseRoute/{id}/delete", static::className()."@deleteFromFormData");
        return [];
    }
}