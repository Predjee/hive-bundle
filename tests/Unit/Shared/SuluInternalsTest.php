<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;
use Yiggle\Hive\Tests\Support\Packages\Packages;

/**
 * Sulu gives no BC promise for its @internal types, so every class that uses one is listed here and under "Sulu
 * internals we rely on" in docs/developer/architecture.md: a Sulu change shows at once which classes it breaks.
 */
final class SuluInternalsTest extends TestCase
{
    private const string ROOT = __DIR__ . '/../../..';

    /**
     * One class per context at most: a context cannot reach another one's infrastructure to share it.
     */
    private const array EXPECTED = [
        \Sulu\Bundle\AdminBundle\Metadata\FormMetadata\SchemaMetadataProvider::class => [
            'packages/hive-catalog/src/Catalog/Infrastructure/Sulu/Product/ProductFormMetadataLoader.php',
            'packages/hive-core/src/Shared/Infrastructure/Sulu/Metadata/FormSchema.php',
        ],
        \Sulu\Content\Application\ContentResolver\Value\ContentView::class => [
            'packages/hive-catalog/src/Catalog/Infrastructure/Sulu/Content/ProductSelectionPropertyResolver.php',
            'packages/hive-forms/src/Form/Infrastructure/Sulu/Content/FormSelectionPropertyResolver.php',
        ],
    ];

    public function testEveryClassUsingAnInternalSuluTypeIsListed(): void
    {
        self::assertSame(self::EXPECTED, self::internalSuluTypesInUse());
    }

    public function testTheArchitectureDocsListEveryInternalSuluType(): void
    {
        $docs = (string) file_get_contents(self::ROOT . '/docs/developer/architecture.md');
        $section = strstr($docs, '## Sulu internals we rely on');
        self::assertIsString($section, 'docs/developer/architecture.md has no "Sulu internals we rely on" section.');

        foreach (self::EXPECTED as $type => $files) {
            self::assertStringContainsString('`' . self::shortName($type) . '`', $section);
            foreach ($files as $file) {
                self::assertStringContainsString('`' . self::shortName(basename($file, '.php')) . '`', $section);
            }
        }
    }

    /**
     * @return array<string, list<string>> internal Sulu type => the files that use it
     */
    private static function internalSuluTypesInUse(): array
    {
        $users = [];
        foreach (new Finder()->files()->in(Packages::in('src'))->name('*.php')->sortByName() as $file) {
            preg_match_all('/^use (Sulu\\\\[\w\\\\]+);$/m', $file->getContents(), $matches);
            foreach ($matches[1] as $type) {
                if (self::isInternal($type)) {
                    $users[$type][] = 'packages/' . basename(\dirname($file->getPath(), substr_count($file->getRelativePathname(), '/') + 1)) . '/src/' . $file->getRelativePathname();
                }
            }
        }

        ksort($users);

        return $users;
    }

    private static function isInternal(string $type): bool
    {
        if (! class_exists($type) && ! interface_exists($type) && ! trait_exists($type) && ! enum_exists($type)) {
            return false;
        }

        return (bool) preg_match('/@internal\b/', (string) new \ReflectionClass($type)->getDocComment());
    }

    private static function shortName(string $name): string
    {
        $position = strrpos($name, '\\');

        return $position === false ? $name : substr($name, $position + 1);
    }
}
