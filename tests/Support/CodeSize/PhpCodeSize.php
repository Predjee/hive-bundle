<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\CodeSize;

/**
 * Measures the class-likes and methods in one PHP source with the tokenizer: lines from the keyword to the closing
 * brace, and the parameters of the constructor.
 *
 * @phpstan-type Size array{lines: int, methods: array<string, int>, constructor: int}
 */
final readonly class PhpCodeSize
{
    private const array CLASS_LIKES = [\T_CLASS, \T_INTERFACE, \T_TRAIT, \T_ENUM];

    private const array OPENERS = ['{', \T_CURLY_OPEN, \T_DOLLAR_OPEN_CURLY_BRACES];

    /**
     * @var list<\PhpToken>
     */
    private array $tokens;

    private function __construct(string $source)
    {
        $this->tokens = array_values(array_filter(
            \PhpToken::tokenize($source),
            static fn (\PhpToken $token): bool => ! $token->isIgnorable(),
        ));
    }

    /**
     * @return array<string, Size> keyed by class-like name
     */
    public static function of(string $source): array
    {
        $size = new self($source);
        $found = [];
        foreach ($size->tokens as $index => $token) {
            $name = $size->classLikeName($index);
            if ($name !== null) {
                $found[$name] = $size->measureClassLike($index);
            }
        }

        return $found;
    }

    private function classLikeName(int $index): ?string
    {
        if (! $this->tokens[$index]->is(self::CLASS_LIKES)) {
            return null;
        }
        $previous = $this->tokens[$index - 1] ?? null;
        $next = $this->tokens[$index + 1] ?? null;
        if ($previous?->is([\T_DOUBLE_COLON, \T_NEW]) === true || $next?->is(\T_STRING) !== true) {
            return null;
        }

        return $next->text;
    }

    /**
     * @return Size
     */
    private function measureClassLike(int $index): array
    {
        $open = $this->next($index, '{');
        $close = $this->matching($open);
        $methods = [];
        $constructor = 0;
        for ($at = $open + 1; $at < $close; ++$at) {
            if (! $this->tokens[$at]->is(\T_FUNCTION) || $this->tokens[$at + 1]->is('(')) {
                continue;
            }
            $name = $this->tokens[$at + 1]->text;
            $parameters = $this->next($at, '(');
            $end = $this->matching($parameters);
            if ($name === '__construct') {
                $constructor = $this->countParameters($parameters, $end);
            }
            $body = $this->bodyAfter($end);
            if ($body !== null) {
                $methods[$name] = $this->lines($at, $this->matching($body));
                $at = $this->matching($body);
            }
        }

        return [
            'lines' => $this->lines($index, $close),
            'methods' => $methods,
            'constructor' => $constructor,
        ];
    }

    private function bodyAfter(int $closingParenthesis): ?int
    {
        for ($at = $closingParenthesis + 1; isset($this->tokens[$at]); ++$at) {
            if ($this->tokens[$at]->is(';')) {
                return null;
            }
            if ($this->tokens[$at]->is('{')) {
                return $at;
            }
        }

        return null;
    }

    private function countParameters(int $open, int $close): int
    {
        $depth = 0;
        $count = 0;
        for ($at = $open + 1; $at < $close; ++$at) {
            $token = $this->tokens[$at];
            $depth += match (true) {
                $token->is(['(', '[', '{', \T_ATTRIBUTE]) => 1,
                $token->is([')', ']', '}']) => -1,
                default => 0,
            };
            if ($depth === 0 && $token->is(\T_VARIABLE)) {
                ++$count;
            }
        }

        return $count;
    }

    private function next(int $from, string $text): int
    {
        for ($at = $from; isset($this->tokens[$at]); ++$at) {
            if ($this->tokens[$at]->is($text)) {
                return $at;
            }
        }

        throw new \UnexpectedValueException(\sprintf('No "%s" after token %d.', $text, $from));
    }

    private function matching(int $open): int
    {
        $closer = $this->tokens[$open]->is('(') ? ')' : '}';
        $openers = $closer === ')' ? ['('] : self::OPENERS;
        $depth = 0;
        for ($at = $open; isset($this->tokens[$at]); ++$at) {
            if ($this->tokens[$at]->is($openers)) {
                ++$depth;
            } elseif ($this->tokens[$at]->is($closer) && --$depth === 0) {
                return $at;
            }
        }

        throw new \UnexpectedValueException(\sprintf('Unbalanced "%s" at token %d.', $this->tokens[$open]->text, $open));
    }

    private function lines(int $from, int $to): int
    {
        return $this->tokens[$to]->line - $this->tokens[$from]->line + 1;
    }
}
