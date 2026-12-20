<?php

namespace Cobalt\DataModel\Controllers\Traits;

use Cobalt\DataModel\Controllers\Controller;
use Cobalt\DataModel\Filters\FilterResult;
use Cobalt\DataModel\Types\DocumentType;
use Cobalt\DataModel\Types\Generic;
use Exception;
use Exceptions\HTTP\NotFound;
use MongoDB\BSON\ObjectId;
use Validation\Exceptions\ValidationFailed;
use const Dom\NOT_FOUND_ERR;
/**
 * All methods and properties must be static!
 * 
 * @mixin Controller
 * @mixin DocumentType
 */
trait ControllerCreate {
    public function preprocessPostData(array $postData) {
        return $postData;
    }
    function createFromFormData() {
        unset($_POST['']);
        $model = new static();
        $result = $model->filterDocument($this->preprocessPostData($_POST));
        if($result->hasIssues()) {
            $result->sendValidationMessages();
            return;
        }
        $result = $this->insertOne($model);
        $insertedId = $result->getInsertedId();
        redirect(route(static::class."@editorGetForm", [$insertedId]));
        return $insertedId;
    }

    function updateFromFormData(string $id) {
        unset($_POST['']); // Remove erroneous empty field
        $_id = new ObjectId($id);
        $filter = ['_id' => $_id];
        $doc = $this->findOne($filter);
        if(!$doc) throw new NotFound(NOT_FOUND_ERR);
        
        /** @var DocumentType $doc */
        $result = $doc->filterDocument($this->preprocessPostData($_POST));
        if($result->hasIssues()) {
            $result->sendValidationMessages();
            return;
        }

        $updateDocument = $result->getUpdateDocument();
        $updateResult = $this->updateOne($filter, $updateDocument);
        if($updateResult->getModifiedCount() !== 1) {
            // throw new Exception("Unknown error");
            // header("X-Message: @error Did you make a change?");
            return;
        }
        /** @var Generic $value */
        foreach($doc as $value) {
            if($value->isModified()) update($value->name, ['value' => $value->getValue()]);
        }
        return $result;
    }

}