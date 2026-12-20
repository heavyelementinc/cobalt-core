<?php

use Cobalt\Database\Classes\CobaltCursor;
use Cobalt\DataModel\Controllers\Controller;
use Cobalt\DataModel\Types\DocumentType;
use Cobalt\DataModel\Types\Generic;
/**
 * @var DocumentType $modelInstance
 * @var CobaltCursor $cursor
 * @var array<string,array{label:string,skip:int}} $columns
 **/
?>
<h1><?= $title ?></h1>
<hgroup>
    <async-button type="batch-action" method="DELETE" action="/api/v1/uppercase/batch/" native=""><i name="delete"></i></async-button>
    <form>
        <input type="search" name="<?= CTRL_INDEX_GET_SEARCH_KEY ?>" method="GET">
        <details>
            <summary>Search Help</summary>
            <p>A raw text search will perform an equivalence comparison. Please reference the supported search operators for advanced searching.</p>
            <ul class="">
                <li><code><?= CTRL_NOT_EQUALS ?></code> &ndash; Field value does not equal <var>x</var></li>
                <li><code><?= CTRL_REGEX ?></code> &ndash; Specify a regular expression pattern</li>
                <li><code><?= CTRL_MODULO ?></code> &ndash; Field's modulo value is equal to <var>x</var></li>
                <li><code><?= CTRL_IN_ARRAY ?></code> &ndash; Field's value appears in list*</li>
                <li><code><?= CTRL_NOT_IN_ARRAY ?></code> &ndash; Field's value does not appear in list*</li>
                <li><code><?= CTRL_FIELD_EXISTS ?></code> &ndash; Field exists</li>
                <li><code><?= CTRL_FIELD_NOT_EXISTS ?></code> &ndash; Field does not exist</li>
                <li><code><?= CTRL_GREATER_THAN ?></code> &ndash; Field value is greater than <var>x</var></li>
                <li><code><?= CTRL_GREATER_THAN_EQ ?></code> &ndash; Field value is greater than or equal to <var>x</var></li>
                <li><code><?= CTRL_LESS_THAN ?></code> &ndash; Field value is less than <var>x</var></li>
                <li><code><?= CTRL_LESS_THAN_EQ ?></code> &ndash; Field value is less than or equal to <var>x</var></li>
            </ul>
            <small>*List items should be separated by a single comma and <strong>no space</strong>! Lists are case-sensitive.<br>
                <code><?= CTRL_IN_ARRAY ?>item 1,item 2,item 3</code>
            </small>
        </details>
    </form>
</hgroup>
<table-container>
    <table>
        <?php
        echo <<<HTML
        <tr>
            <th><input type="checkbox" class="all select-all"></th>
        HTML;
        foreach($columns as $name => $column) {
            $start = "";
            $end = "";
            if(key_exists('sort', $column)) {
                $start = "<a href=\"";
                $end = "</a>";
                $sortOrder = 1;
                if($column['sort'] == 1) {
                    $sortOrder = -1;
                }
                
                $_GET[CTRL_INDEX_GET_SORT_KEY] = array_merge($_GET[CTRL_INDEX_GET_SORT_KEY], [$name => $sortOrder]);
                $start .= http_build_query($_GET) . "\">";
            }
            echo <<<HTML
            <th>$start{$column['label']}$end</th>
            HTML;
        }
        echo "</tr>";
        /**
         * @var int $index
         * @var DocumentType $m
         * */
        foreach($cursor as $index => $m) {
            echo <<<HTML
            <tr>
                <td><input type="checkbox" name="_id" class="multiselect" value="{$m->_id}"></td>
            HTML;
            $indexCount = 0;
            foreach($columns as $name => $column) {
                /**  @var Generic $field */
                $field = $m->{$name};
                $content = $field->directives->index->getValue();
                if(!$content) $content = "<span style=\"opacity: .6;font-style:italic\">No {$name} defined</span>";
                $route = route($modelInstance::className()."@editorGetForm", [$m->_id]);
                if($indexCount === 0) $content = "<a href=\"$route\">$content</a>";
                echo <<<HTML
                <td data-name="{$name}">$content</td>
                HTML;
                $indexCount++;
            }
            echo "</td>";
        }
        ?>
    </table>
</table-container>

<a href="<?= route($modelInstance::class."@editorGetNewForm") ?>" class="floater floater--save-item">+</a>