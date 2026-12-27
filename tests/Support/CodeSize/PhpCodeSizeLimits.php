<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\CodeSize;

use Symfony\Component\Finder\Finder;

/**
 * The size limits of the quality gate, and which class-likes in a directory go over them.
 *
 * @phpstan-type Offence array{lines?: int, methods?: array<string, int>, constructor?: int}
 */
final readonly class PhpCodeSizeLimits
{
    public const int CLASS_LINES = 250;

    public const int METHOD_LINES = 30;

    public const int CONSTRUCTOR_PARAMETERS = 6;

    /**
     * @param list<string>|string $directory
     *
     * @return array<string, Offence> keyed by `path/File.php::ClassName`, sorted
     */
    public static function offendersIn(array|string $directory): array
    {
        $offenders = [];
        foreach (new Finder()->files()->in($directory)->name('*.php')->sortByName() as $file) {
            foreach (PhpCodeSize::of($file->getContents()) as $name => $size) {
                $offence = self::offence($size);
                if ($offence !== []) {
                    $offenders[str_replace('\\', '/', $file->getRelativePathname()) . '::' . $name] = $offence;
                }
            }
        }
        ksort($offenders);

        return $offenders;
    }

    /**
     * @param array{lines: int, methods: array<string, int>, constructor: int} $size
     *
     * @return Offence
     */
    public static function offence(array $size): array
    {
        $methods = array_filter($size['methods'], static fn (int $lines): bool => $lines > self::METHOD_LINES);
        ksort($methods);

        return array_filter([
            'lines' => $size['lines'] > self::CLASS_LINES ? $size['lines'] : null,
            'methods' => $methods === [] ? null : $methods,
            'constructor' => $size['constructor'] > self::CONSTRUCTOR_PARAMETERS ? $size['constructor'] : null,
        ], static fn (int|array|null $value): bool => $value !== null);
    }
}
