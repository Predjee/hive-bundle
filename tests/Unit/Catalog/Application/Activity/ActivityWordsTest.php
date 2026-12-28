<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Application\Activity;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Yiggle\Hive\Catalog\Application\Activity\CatalogActivity;
use Yiggle\Hive\Catalog\Application\Admin\CatalogAdminKeys;

/**
 * Sulu builds these keys itself, on the Activity tab and in the trash: without a text an editor reads the key.
 */
final class ActivityWordsTest extends TestCase
{
    #[DataProvider('languages')]
    public function testEverythingAnEditorDoesReadsAsASentence(string $locale): void
    {
        /** @var array{sulu_activity: array{resource: array<string, string>, description: array<string, array<string, string>>}} $texts */
        $texts = Yaml::parseFile(\dirname(__DIR__, 5) . '/modules/catalog/translations/admin.' . $locale . '.yaml');
        $done = [CatalogActivity::CREATED, CatalogActivity::MODIFIED, CatalogActivity::REMOVED];
        foreach ([
            CatalogAdminKeys::RESOURCE_KEY_PRODUCTS => [...$done, CatalogActivity::RESTORED],
            CatalogAdminKeys::RESOURCE_KEY_CATEGORIES => [...$done, CatalogActivity::RESTORED],
            CatalogAdminKeys::RESOURCE_KEY_PRODUCT_TYPES => $done,
            CatalogAdminKeys::RESOURCE_KEY_PROPERTIES => $done,
            CatalogAdminKeys::RESOURCE_KEY_TABS => $done,
        ] as $resource => $events) {
            self::assertArrayHasKey($resource, $texts['sulu_activity']['resource']);
            self::assertSame($events, array_keys($texts['sulu_activity']['description'][$resource] ?? []), $resource);
        }
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function languages(): iterable
    {
        yield 'English' => ['en'];
        yield 'Dutch' => ['nl'];
    }
}
