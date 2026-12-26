<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Sulu\Bundle\ReferenceBundle\Domain\Model\Reference;
use Sulu\Bundle\ReferenceBundle\Domain\Repository\ReferenceRepositoryInterface;
use Sulu\Component\Localization\Localization;
use Sulu\Component\Webspace\Manager\WebspaceManagerInterface;
use Sulu\Component\Webspace\PortalInformation;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Catalog\Application\Admin\ContentLocalesInterface;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\Message\ProductsChanged;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Product\ProductTitle;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Application\View\ProductViewsInterface;
use Yiggle\Hive\Catalog\Application\Website\CatalogUrlsInterface;
use Yiggle\Hive\Catalog\Application\Website\ShownProducts;
use Yiggle\Hive\Catalog\Application\Website\ShownProductsQueryInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\CategoryRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductRepositoryInterface;
use Yiggle\Hive\Catalog\Domain\Repository\ProductSeoRepositoryInterface;
use Yiggle\Hive\Catalog\Infrastructure\Doctrine\DoctrineProductReferenceRows;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Content\ProductLinkProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Content\ProductTeaserProvider;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Reference\ProductReferences;
use Yiggle\Hive\Catalog\Infrastructure\Sulu\Website\CatalogSitemapProvider;

/**
 * Sulu's side is stubbed: the test kernel runs without Sulu's website and reference bundles.
 */
final class SuluProvidersFunctionalTest extends CatalogFunctionalTestCase
{
    private string $shown;

    private string $hidden;

    protected function setUp(): void
    {
        parent::setUp();
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $this->related()->getId(),
            ]],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->hidden = $this->product($type, [
            'sku' => 'OFF',
            'enabled' => false,
            'values' => [
                'name' => 'Hidden',
            ],
        ]);
        $this->shown = $this->product($type, [
            'sku' => 'SUN',
            'values' => [
                'name' => 'Sunset',
                'related' => [$this->hidden],
            ],
        ]);
    }

    public function testLinksAndTeasersOnlyOfferProductsTheWebsiteShows(): void
    {
        $links = new ProductLinkProvider($this->service(ProductViewProviderInterface::class), $this->urls(), $this->service(TranslatorInterface::class));
        $teasers = new ProductTeaserProvider(new ShownProducts($this->service(ProductViewsInterface::class), $this->urls()), $this->urls(), $this->service(TranslatorInterface::class));

        $items = [...$links->preload([$this->shown, $this->hidden], 'en')];
        self::assertCount(1, $items);
        self::assertSame(['Sunset', '/products/' . $this->shown], [$items[0]->getTitle(), $items[0]->getUrl()]);
        $found = $teasers->find([$this->shown, $this->hidden], 'en');
        self::assertCount(1, $found);
        self::assertSame('Sunset', $found[0]->getTitle());
    }

    public function testTheSitemapListsShownProductsPerLanguageOfTheHost(): void
    {
        $portal = $this->createStub(PortalInformation::class);
        $portal->method('getLocalization')->willReturn(new Localization('en'));
        $webspaces = $this->createStub(WebspaceManagerInterface::class);
        $webspaces->method('findPortalInformationsByHostIncludingSubdomains')->willReturn([$portal]);
        $sitemap = new CatalogSitemapProvider($webspaces, $this->service(ShownProductsQueryInterface::class), $this->service(CategoryRepositoryInterface::class), $this->urls(), $this->service(ProductSeoRepositoryInterface::class), 'test');
        $locs = static fn (array $urls): array => array_map(static fn (\Sulu\Bundle\WebsiteBundle\Sitemap\SitemapUrl $url): string => $url->getLoc(), $urls);

        self::assertSame(['https://example.com/products/' . $this->shown], $locs($sitemap->build(1, 'https', 'example.com')));

        $this->dispatch(new ModifyProductMessage($this->shown, ProductChange::of([
            'seoHideInSitemap' => true,
        ], 'en')));
        self::assertSame([], $locs($sitemap->build(1, 'https', 'example.com')), 'Left out of the sitemap, as the editor chose.');
    }

    public function testSuluLearnsWhatAProductPointsTo(): void
    {
        $created = [];
        $references = $this->createStub(ReferenceRepositoryInterface::class);
        $references->method('create')->willReturnCallback(static function (string $key, string $id, string $from, string $fromId, string $locale, string $title, string $context, string $property) use (&$created): Reference {
            $created[] = [$key, $id, $fromId, $title, $property];

            return new Reference();
        });
        $handler = new ProductReferences($references, $this->service(DoctrineProductReferenceRows::class), $this->service(ProductRepositoryInterface::class), $this->service(ProductTitle::class), $this->service(ContentLocalesInterface::class));

        $handler(new ProductsChanged([$this->shown]));

        self::assertSame([['hive_catalog_products', $this->hidden, $this->shown, 'Sunset', 'related']], $created);
    }

    private function related(): Attribute
    {
        $attribute = $this->dispatch($this->createAttribute([
            'label' => 'Related',
            'type' => 'product',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $attribute);

        return $attribute;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function product(ProductType $type, array $data): string
    {
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of($data, 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product->getId();
    }

    private function urls(): CatalogUrlsInterface
    {
        return new class() implements CatalogUrlsInterface {
            public function url(string $resourceKey, string $id, string $locale): ?string
            {
                return $resourceKey === 'hive_catalog_products' ? '/products/' . $id : null;
            }

            public function prepare(string $resourceKey, array $ids, string $locale): void
            {
            }
        };
    }

    /**
     * @template T of object
     *
     * @param class-string<T> $id
     *
     * @return T
     */
    private function service(string $id): object
    {
        $service = self::getContainer()->get($id);
        self::assertInstanceOf($id, $service);

        return $service;
    }
}
