<?php

declare(strict_types=1);

namespace Yiggle\Hive\Mate;

use Symfony\Component\Finder\Finder;

/**
 * Whether something a page names is in the code: a file, a class, a method, an option.
 *
 * @internal
 */
final class NamesInCode
{
    private const array NO_CODE = ['vendor', 'var', 'node_modules', 'docs', 'public', 'shots', 'design'];

    private const array KINDS = ['*.php', '*.js', '*.mjs', '*.json', '*.twig', '*.yaml', '*.yml', '*.xml', '*.neon', '*.css', '*.scss', '*.sh', '*.dist'];

    /**
     * Shorter ones, such as "id" or "ci", are in any code.
     */
    private const int SHORT = 3;

    /**
     * @var array<string, true>|null
     */
    private ?array $words = null;

    /**
     * @var list<string>
     */
    private array $files = [];

    public function __construct(
        private readonly string $projectDir,
    ) {
    }

    public function has(string $name): bool
    {
        // With a gap to fill in, or a sentence of code: nothing to look up.
        if (preg_match('/[<*…]|\.\.\./u', $name) === 1 || preg_match('/^[^#]\S*\s/', $name) === 1) {
            return true;
        }
        $words = $this->words();
        if (preg_match('~^(?:[\w.-]+/)+[\w./-]*$~', $name) === 1 && $this->isPath(rtrim($name, '/'))) {
            return true;
        }

        return array_all(
            array_filter(preg_split('/\W+/', $name) ?: [], static fn (string $word): bool => \strlen($word) > self::SHORT),
            static fn (string $word): bool => isset($words[$word]),
        );
    }

    public function isPath(string $path): bool
    {
        $this->words();

        return array_any($this->files, static fn (string $file): bool => str_contains('/' . $file, '/' . $path));
    }

    /**
     * @return array<string, true>
     */
    private function words(): array
    {
        if ($this->words !== null) {
            return $this->words;
        }
        $words = [];
        foreach (Finder::create()->files()->in($this->projectDir)->exclude(self::NO_CODE)->ignoreDotFiles(false)->name(self::KINDS)->notName('package-lock.json') as $file) {
            $this->files[] = str_replace('\\', '/', $file->getRelativePathname());
            preg_match_all('/\w+/', $file->getContents(), $found);
            $words += array_fill_keys($found[0], true) + [
                $file->getBasename('.' . $file->getExtension()) => true,
            ];
        }

        return $this->words = $words;
    }
}
