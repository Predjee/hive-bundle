<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\UserInterface\Twig;

use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\UserInterface\Twig\CatalogHeadExtension;

final class CatalogHeadExtensionTest extends TestCase
{
    public function testAPageNamesItsOwnAddressAndItsAddressInEveryLanguageItHasOneIn(): void
    {
        $head = $this->extension([
            'en' => '/en/products/sunset',
            'nl' => '/nl/producten/zonsondergang',
            'de' => null,
        ], 'nl')->head('product', 'p1');

        self::assertSame('https://shop.test/nl/producten/zonsondergang', $head['url']);
        self::assertSame([
            'en' => 'https://shop.test/en/products/sunset',
            'nl' => 'https://shop.test/nl/producten/zonsondergang',
        ], $head['alternates']);
    }

    public function testAPageInOneLanguageHasNoLanguageLinksAndAPageWithoutAddressNoCanonical(): void
    {
        self::assertSame([], $this->extension([
            'en' => '/en/products/sunset',
            'nl' => null,
        ], 'en')->head('product', 'p1')['alternates']);
        self::assertNull($this->extension([
            'en' => null,
            'nl' => null,
        ], 'en')->head('category', 'c1')['url']);
    }

    /**
     * @param array<string, string|null> $paths by locale
     */
    private function extension(array $paths, string $locale): CatalogHeadExtension
    {
        $urls = $this->createStub(CatalogUrlsInterface::class);
        $urls->method('url')->willReturnCallback(static fn (string $key, string $id, string $one): ?string => $paths[$one] ?? null);
        $locales = $this->createStub(ContentLocalesInterface::class);
        $locales->method('all')->willReturn(array_keys($paths));
        $request = Request::create('https://shop.test/');
        $request->setLocale($locale);
        $stack = new RequestStack();
        $stack->push($request);

        return new CatalogHeadExtension($urls, $locales, $this->createStub(CategoryRepositoryInterface::class), $stack);
    }
}
