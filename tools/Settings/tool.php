<?php

$writeToFile = __APP_ROOT__ . "/Cobalt/App/AppSettingsType.php";

if(file_exists($writeToFile)) {
    $answer = readline("You've already got an AppSettingsType file. Continuing will overwrite this file. (Y/n)");
    if(!cli_to_bool($answer, true)) {
        return;
    }
    say("Overwriting Cobalt/App/AppSettingsType.php",'i');
    unlink($writeToFile);
}

function document_element(mixed $element, string &$documentation): void
{
    if (is_array($element)) {
        $documented_elements = [];
        $value_documentations = [];
        $all_numeric_keys = true;
        foreach ($element as $key => $value) {
            if (!is_int($key)) {
                $all_numeric_keys = false;
            }

            $child_documentation = '';
            document_element($value, $child_documentation);
            $value_documentations[] = $child_documentation;
            $key_documentation = is_int($key) || preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/D', $key) === 1
                ? (string) $key
                : var_export($key, true);
            $documented_elements[] = $key_documentation . ':' . $child_documentation;
        }

        if ($all_numeric_keys) {
            $value_types = array_values(array_unique($value_documentations));
            $value_type = $value_types === [] ? 'mixed' : implode('|', $value_types);
            $documentation = 'array<int,' . $value_type . '>';
            return;
        }

        $documentation = 'array{' . implode(', ', $documented_elements) . '}';
        return;
    }

    $type = is_object($element) ? '\\' . get_class($element) : gettype($element);
    switch($type){
        case "integer":
            $type = "int";
            break;
        case "boolean":
            $type = "bool";
            break;
        case "NULL":
            $type = "?string";
            break;
        case "double":
            $type = "float";
            break;
    }
    $documentation = $type;
}

$documentation = [];
foreach(__APP_SETTINGS__ as $label => $value) {
    $documentation[$label] = "";
    document_element($value, $documentation[$label]);
    if($label === "_id") {
        $documentation[$label] === "'bootstrap_cache'";
    }
}

$d = <<<PHP
<?php

namespace App\Config;

/**
 * @phpstan-type AppSettingsArrayShape array{
PHP;
foreach($documentation as $label => $type) {
    $d .= "\n *  $label:$type,";
}
$d = substr($d,0, -1) . <<<PHP

 * }
 */
interface AppSettingsType {}
PHP;
file_put_contents($writeToFile, $d);
say(sprintf("Wrote %d bytes to %s",fmt(filesize($writeToFile), "i"), fmt($writeToFile, "w")));