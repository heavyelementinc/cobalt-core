<?php

declare(strict_types=1);

require_once __DIR__ . '/tools/Fixer/MultilineParametersFixer.php';

use App\CodeStyle\Fixer\MultilineParametersFixer;
use PhpCsFixer\Config;
use PhpCsFixer\Finder;

$finder = Finder::create()
    ->in(__DIR__ . '/src')
    ->name('*.php');

return (new Config())
    ->setFinder($finder)
    ->registerCustomFixers([
        // new MultilineParametersFixer(),
    ])
    ->setRules([
        '@PSR12' => true,
        // 'App/multiline_parameters' => true,
        'method_argument_space' => [
            'on_multiline' => 'ensure_fully_multiline',
        ],
    ]);