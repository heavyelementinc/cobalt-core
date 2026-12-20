<?php

declare(strict_types=1);

namespace App\CodeStyle\Fixer;

use PhpCsFixer\Fixer\DefinedFixerInterface;
use PhpCsFixer\Fixer\FixerInterface;
use PhpCsFixer\FixerDefinition\CodeSample;
use PhpCsFixer\FixerDefinition\FixerDefinition;
use PhpCsFixer\FixerDefinition\FixerDefinitionInterface;
use PhpCsFixer\Tokenizer\Token;
use PhpCsFixer\Tokenizer\Tokens;
use SplFileInfo;

final class MultilineParametersFixer implements FixerInterface {
    public function getName(): string
    {
        return 'App/multiline_parameters';
    }

    public function getDefinition(): FixerDefinitionInterface
    {
        return new FixerDefinition(
            'Places function, method, and constructor parameters on separate lines.',
            [
                new CodeSample(
                    "<?php\nfunction example(\$a, \$b, \$c, \$d) {}\n"
                ),
            ]
        );
    }

    public function isCandidate(Tokens $tokens): bool
    {
        return $tokens->isTokenKindFound(T_FUNCTION);
    }

    public function isRisky(): bool
    {
        return false;
    }

    public function fix(SplFileInfo $file, Tokens $tokens): void
    {
        for ($index = 0, $count = $tokens->count(); $index < $count; ++$index) {
            if (!$tokens[$index]->isGivenKind(T_FUNCTION)) {
                continue;
            }

            $openParen = $tokens->getNextTokenOfKind($index, ['(']);
            if (null === $openParen) {
                continue;
            }

            $closeParen = $tokens->findBlockEnd(Tokens::BLOCK_TYPE_PARENTHESIS ?? 0, $openParen);
            if ($closeParen <= $openParen + 1) {
                continue;
            }

            // Walk backwards from closing paren so earlier token insertions don't shift later indices
            $depth = 0;
            for ($i = $closeParen - 1; $i > $openParen; --$i) {
                $content = $tokens[$i]->getContent();
                if (')' === $content || ']' === $content) {
                    ++$depth;
                } elseif ('(' === $content || '[' === $content) {
                    --$depth;
                } elseif (0 === $depth && ',' === $content) {
                    $tokens->ensureWhitespaceAtIndex($i + 1, 0, "\n    ");
                }
            }

            $tokens->ensureWhitespaceAtIndex($closeParen, 0, "\n");
            $tokens->ensureWhitespaceAtIndex($openParen + 1, 0, "\n    ");
            $count = $tokens->count();
        }
    }

    public function getPriority(): int
    {
        // Run before standard spacing/indentation fixers so they normalize indentation
        return 10;
    }

    public function supports(\SplFileInfo $file): bool
    {
        return true;
    }
}