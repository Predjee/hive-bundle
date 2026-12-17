<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Tests\Support\CodeSize\PhpCodeSize;
use Yiggle\Hive\Tests\Support\CodeSize\PhpCodeSizeLimits;

/**
 * The baseline holds the classes that were over a limit when the limits became hard. An entry only goes down: a
 * class that grows fails, and one that shrinks must lower or drop its entry.
 */
final class CodeSizeTest extends TestCase
{
    private const string BASELINE = __DIR__ . '/../../Fixtures/code-size-baseline.php';

    public function testNoClassGoesOverALimitBeyondTheBaseline(): void
    {
        $baseline = require self::BASELINE;

        self::assertSame(
            $baseline,
            PhpCodeSizeLimits::offendersIn(\dirname(__DIR__, 3) . '/src'),
            \sprintf(
                'A class grew past a limit (class %d lines, method %d, constructor %d parameters): split it by responsibility. '
                . 'Or it shrank: lower or drop its entry in tests/Fixtures/code-size-baseline.php.',
                PhpCodeSizeLimits::CLASS_LINES,
                PhpCodeSizeLimits::METHOD_LINES,
                PhpCodeSizeLimits::CONSTRUCTOR_PARAMETERS,
            ),
        );
    }

    /**
     * @param array{lines?: int, methods?: array<string, int>, constructor?: int} $expected
     */
    #[DataProvider('sources')]
    public function testMeasuresClassesMethodsAndConstructors(string $source, array $expected): void
    {
        self::assertSame($expected, PhpCodeSizeLimits::offence(PhpCodeSize::of($source)['Measured']));
    }

    /**
     * @return iterable<string, array{string, array{lines?: int, methods?: array<string, int>, constructor?: int}}>
     */
    public static function sources(): iterable
    {
        yield 'within every limit' => [self::class_(self::method('small', 3)), []];
        yield 'a long method' => [self::class_(self::method('long', 31)), self::methods('long', 34)];
        yield 'a closure inside counts for its method' => [self::class_(self::methodWithClosure(30)), self::methods('outer', 35)];
        yield 'a long class' => [
            self::class_(str_repeat(self::method('m', 3), 50)), [
                'lines' => 303,
            ]];
        yield 'a constructor with seven parameters' => [
            self::class_(self::constructor(7)), [
                'constructor' => 7,
            ]];
        yield 'an abstract method has no body' => [self::class_("    abstract public function none(): void;\n"), []];
        yield 'braces in strings do not count' => [self::class_(self::method('text', 1, 'return "{$this->a} {";')), []];
    }

    private static function class_(string $body): string
    {
        return "<?php\n\nfinal class Measured\n{\n" . $body . "}\n";
    }

    private static function method(string $name, int $statements, string $statement = '$x = 1;'): string
    {
        return "    public function {$name}(): void\n    {\n" . str_repeat("        {$statement}\n", $statements) . "    }\n";
    }

    private static function methodWithClosure(int $statements): string
    {
        return "    public function outer(): void\n    {\n        \$inner = function (): void {\n"
            . str_repeat("        \$x = 1;\n", $statements) . "        };\n    }\n";
    }

    private static function constructor(int $parameters): string
    {
        $list = implode(', ', array_map(static fn (int $n): string => "A{$n} \$p{$n}", range(1, $parameters)));

        return "    public function __construct({$list}) {}\n";
    }

    /**
     * @return array{methods: array<string, int>}
     */
    private static function methods(string $name, int $lines): array
    {
        return [
            'methods' => [
                $name => $lines,
            ],
        ];
    }
}
