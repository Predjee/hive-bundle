<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Infrastructure\Sulu\Content;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Content\ProductResourceLoader;

final class ProductResourceLoaderTest extends TestCase
{
    public function testWithoutALocaleTheProductIsReadInTheSitesDefaultLanguage(): void
    {
        $views = new RecordingProductViews();

        new ProductResourceLoader($views, 'nl')->load(['p1'], null);

        self::assertSame(['nl'], $views->locales);
    }

    public function testTheLocaleSuluPassesIsKept(): void
    {
        $views = new RecordingProductViews();

        new ProductResourceLoader($views, 'nl')->load(['p1'], 'de');

        self::assertSame(['de'], $views->locales);
    }
}

final class RecordingProductViews implements ProductViewProviderInterface
{
    /**
     * @var list<string>
     */
    public array $locales = [];

    #[\Override]
    public function product(string $productId, string $locale): ?ProductView
    {
        $this->locales[] = $locale;

        return null;
    }

    #[\Override]
    public function variant(string $productId, string $variantId, string $locale): ?ProductView
    {
        return null;
    }

    #[\Override]
    public function products(array $productIds, string $locale): array
    {
        return [];
    }
}
