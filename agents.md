# AGENTS TAKE NOTICE

## Coding Style
### General Rules
 - Where possible, always use strict typing
 - Code should be written using guard glauses rather than nested logic
 - Avoid using `else` statements unless absolutely necessary
 - If nested logic is required, a new function should be created
 - The names of functions and variables should be clear and explicit
 - There should never be *any* variable or function names fewer than two characters long

### PHP
 - The web entry point for any application is `__APP_ROOT__ . "/public/index.php"`
 - The CLI entry point for any application is `php ./cobalt"`
 - PHP MUST be written in accordance with PSR-12 Extended Coding Style
 - Opening braces MUST be be placed at the end of the declaration and NOT on a new line
 - When calling a function with more than two parameters, you must use named parameters
 - When calling a function with named parameters, each parameter MUST be on a new line and they should be indented
 - Array key names should always use single quotes
 - Always use strict typing including return and parameter types

