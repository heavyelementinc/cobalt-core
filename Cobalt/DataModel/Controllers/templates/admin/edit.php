<?php

use Cobalt\DataModel\Types\DocumentType;
/**
 * @var DocumentType $model
 */
?>

<hgroup>
    <h1><?= $title ?></h1>
</hgroup>

<form-request method="{{method}}" action="{{action}}" {{autosave}}>
    <tab-nav>
    <?php
    $formData = [];
    $fieldsets = [];
    $model->toForm($formData, $fieldsets);
    $navItems = "";
    $containers = "";
    
    foreach($fieldsets as $group => $fieldData) {
        $grp = preg_replace("/[^a-zA-Z]/", "", $fieldData->getValue());
        $navItems .= <<<HTML
        <a href="#{$grp}">{$fieldData->label}</a>
        HTML;
        $containers .= <<<HTML
        <div id="{$grp}">
            <hgroup><h2>{$fieldData->label}</h2></hgroup>
            <ul class="list-panel">
                {$formData[$group]}
            </ul>
        </div>
        HTML;
    }
    
    echo <<<HTML
        <nav>{$navItems}</nav>
        {$containers}
    </div>
    HTML;
    ?>
    </tab-nav>
    {{!save_button}}
</form-request>