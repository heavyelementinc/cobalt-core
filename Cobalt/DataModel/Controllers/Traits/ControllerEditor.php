<?php

namespace Cobalt\DataModel\Controllers\Traits;

use Cobalt\DataModel\Controllers\Controller;
use Exceptions\HTTP\NotFound;
use MongoDB\BSON\ObjectId;
/**
 * All methods and properties must be static!
 * 
 * @mixin Controller
 */
trait ControllerEditor {
    function indexGetEditTemplate() {
        $default_index = "Cobalt/DataModel/Controllers/templates/admin/edit.php";
        $override_index = $this->getPathFromNamespace() . "/../templates/edit.php";
        return file_exists($override_index) ? $override_index : $default_index;
    }

    function editorGetNewForm() {
        return view($this->indexGetEditTemplate(), [
            'model' => $this,
            'title' => 'New '.$this::friendlyName(),
            'method' => "POST",
            'action' => route($this::className()."@createFromFormData"),
            'autosave' => "",
            'save_button' => sprintf(FLOATING_SAVE_BUTTON, 'save', 'Create'),
        ]);
    }

    function editorGetForm($id) {
        $_id = new ObjectId($id);
        $model = $this->findOne(['_id' => $_id]);
        if(!$model) throw new NotFound("Document not found");
        return view($this->indexGetEditTemplate(), [
            'model' => $model,
            'title' => "Edit: \"".$model->getDefaultField()->getValue()."\"",
            'method' => "POST",
            'action' => route($this::className()."@updateFromFormData", [$_id]),
            'autosave' => "autosave=\"autosave\"",
            'save_button' => sprintf(FLOATING_SAVE_BUTTON, 'save', 'Save'),
        ]);
    }

}