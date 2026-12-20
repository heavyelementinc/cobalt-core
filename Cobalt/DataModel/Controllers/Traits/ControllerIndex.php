<?php

namespace Cobalt\DataModel\Controllers\Traits;

use Cobalt\DataModel\Controllers\Controller;
use Cobalt\DataModel\Directives\Index;
use Cobalt\DataModel\Types\Generic;
use MongoDB\BSON\Regex;
/**
 * All methods and properties must be static!
 * 
 * @mixin Controller
 */
trait ControllerIndex {
    function indexGetIndexTemplate() {
        $default_index = "Cobalt/DataModel/Controllers/templates/admin/index.php";
        $override_index = $this->getPathFromNamespace() . "/../templates/index.php";
        return file_exists($override_index) ? $override_index : $default_index;
    }

    function indexGetIndex() {
        $result = $this->indexBuildFields();
        return view($this->indexGetIndexTemplate(),[
            'title' => prettify_fieldname(self::friendlyName()),
            'modelInstance' => $this,
            'cursor' => $this->indexRunQuery($result),
            'columns' => $result['columns'],
            'filter' => $result['filter'],
            'options' => $result['options']
        ]);
    }

    /**
     * Summary of indexBuildFields
     * @return array{columns: array, filter: array, options: array|array{columns: array|array{label: string}, filter: array, options: array}}
     */
    private function indexBuildFields() {
        $default = $this->getDefaultField();
        if(!$default->directives->hasDirective("index")) {
            $default->directives->addDirective(new Index(sortable: true));
        }
        // $default->directives->add(new Index());
        $fields = [$default->name => $default];
        foreach($this as $field) {
            if(!$field->directives?->index) continue;
            $fields[$field->name] = $field;
        }
        $columns = [];
        $pageNumber = min(isset($_GET[CTRL_INDEX_GET_PAGE_KEY]) ? (int)$_GET[CTRL_INDEX_GET_PAGE_KEY] - 1 : CTRL_INDEX_DEFAULT_PAGE, CTRL_INDEX_MIN_PAGE);
        $filter = [];
        $options = [
            'skip'  => clamp(isset($_GET[CTRL_INDEX_GET_LIMIT_KEY]) ? (int)$_GET[CTRL_INDEX_GET_LIMIT_KEY] : CTRL_INDEX_DEFAULT_LIMIT, CTRL_INDEX_MIN_LIMIT, CTRL_INDEX_MAX_LIMIT) * $pageNumber,
        ];
        /** @var Generic $field */
        foreach($fields as $field) {
            $columns[$field->name] = [
                'label' => $field->directives?->index?->getLabel() ?? prettify_fieldname($field->name),
            ];
            $this->addToIndex($filter, $options, $columns, $field);
        }
        return ['columns' => $columns, 'filter' => $filter, 'options' => $options, 'fields' => $fields];
    }

    private function addToIndex(array &$filter, array &$options, array &$columns, Generic $field) {
        $idx = $field->directives->index;
        if($idx->filterable) {
            $this->coalesceFilterValue($filter, $options, $columns, $field, $idx);
        }
        if(!$idx->sortable) {
            $this->coalesceSortValue($filter, $options, $columns, $field, $idx);
        }
    }

    private function coalesceSortValue(array &$filter, array &$options, array &$columns, Generic $field, ?Index $idx) {
        if(!$idx) $idx = new Index();
        if(isset($_GET[CTRL_INDEX_GET_SORT_KEY][$field->name])) {
            $options['sort'] += [$field->name => $_GET[CTRL_INDEX_GET_SORT_KEY][$field->name]];
            $columns[$field->name]['sort'] = $_GET[CTRL_INDEX_GET_SORT_KEY][$field->name];
            return;
        }
        if($idx->order !== 0) {
            $options['sort'] += [$field->name => clamp($idx->order, -1, 1)];
            $columns[$field->name]['sort'] = clamp($idx->order, -1, 1);
        }
    }

    private function coalesceFilterValue(array &$filter, array &$options, array &$columns, Generic $field, Index $idx) {
        if(isset($_GET[CTRL_INDEX_GET_SEARCH_KEY][$field->name])) {
            $filter += $this->parseQueryParams($_GET[CTRL_INDEX_GET_SEARCH_KEY][$field->name]);
            return;
        }
        if($idx->default_filter) {
            $filter += [$field->name => $idx->default_filter];
        }
    }

    function parseQueryParams(string $param, string $name) {
        $cmd = substr($param, 0, 2);
        $val = trim(substr($param, 2));
        switch($cmd) {
            // VALUE MATCHING
            case CTRL_REGEX:
                return [$name => ['$regex' => new Regex($val, 'g')]];
            case CTRL_NOT_EQUALS:
                return [$name => ['$ne' => $val]];
            
            // FIELD OPERATIONS
            case CTRL_FIELD_EXISTS:
                return [$name => ['$exists' => true]];
            case CTRL_FIELD_NOT_EXISTS:
                return [$name => ['$exists' => false]];
            
            // NUMBER OPERATIONS
            case CTRL_GREATER_THAN:
                return [$name => ['$gt' => $val]];
            case CTRL_GREATER_THAN_EQ:
                return [$name => ['$gte' => $val]];
            case CTRL_LESS_THAN:
                return [$name => ['$lt' => $val]];
            case CTRL_LESS_THAN_EQ:
                return [$name => ['$lte' => $val]];
            case CTRL_MODULO:
                return [$name => ['$mod' => $val]];

            // ARRAY OPERATIONS
            case CTRL_IN_ARRAY:
                return [$name => ['$in' => explode(',', $val)]];
            case CTRL_NOT_IN_ARRAY:
                return [$name => ['$nin' => explode(',', $val)]];
        }
        return trim($param);
    }

    /**
     * Summary of indexRunQuery
     * @param array{columns:array,filter:array,options:array} $result
     */
    private function indexRunQuery(array &$result) {
        return $this->find($result['filter'], $result['options']);
    }
}