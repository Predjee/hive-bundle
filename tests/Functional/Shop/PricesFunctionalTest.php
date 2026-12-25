<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use CmsIg\Seal\EngineInterface;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Tests\Functional\Catalog\CatalogFunctionalTestCase;
use Yiggle\Hive\Tests\Kernel\CatalogSearchTestKernel;
use Yiggle\Hive\Tests\Kernel\ShopTestKernel;

/**
 * Prices where the editor works, and where visitors look for them.
 */
final class PricesFunctionalTest extends CatalogFunctionalTestCase
{
    private ProductType $type;

    protected function setUp(): void
    {
        new Filesystem()->remove(sys_get_temp_dir() . CatalogSearchTestKernel::INDEX_DIR);
        parent::setUp();
        $engine = self::getContainer()->get(EngineInterface::class);
        self::assertInstanceOf(EngineInterface::class, $engine);
        $engine->createIndex(CatalogIndexFields::INDEX);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type;
    }

    public function testAPriceIsKeptWithTheProductAndEveryChangeStays(): void
    {
        $poster = $this->poster('Rose', '12,50');
        self::assertSame('12.50', $poster['shopPrice']);

        $this->save($poster);
        $this->save([
            'shopPrice' => '10',
        ] + $poster);
        $ended = $this->save([
            'shopPrice' => null,
        ] + $poster);

        self::assertNull($ended['shopPrice']);
        self::assertSame(['1250', '1000', null], array_map(static fn (mixed $amount): ?string => $amount === null ? null : (string) $amount, $this->em->getConnection()->fetchFirstColumn('SELECT amount_cents FROM hive_shop_prices ORDER BY id')), 'Saving the same price adds nothing.');
    }

    public function testWhatIsNoPriceIsRefusedAndNothingIsSaved(): void
    {
        $poster = $this->poster('Rose', '12.50');
        foreach (['-1', '12.505', 'free', '1.250,00'] as $price) {
            $this->save([
                'shopPrice' => $price,
                'value_name' => 'Renamed',
            ] + $poster, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $this->em->clear();
        $this->client->request('GET', '/admin/api/hive/catalog/products/' . $poster['id'] . '?locale=en');

        self::assertSame(['12.50', 'Rose'], [$this->json()['shopPrice'], $this->json()['value_name']]);
    }

    public function testVisitorsFilterByPriceAndSortOnIt(): void
    {
        $this->poster('Rose', '12.50');
        $this->poster('Harbour', '8');
        $this->poster('Sunset', '30');
        $this->poster('Fog', null);

        $this->client->request('GET', '/_hive/catalog/search?q=&sort=-shop_price&range[shop_price][min]=8.5');

        self::assertSame(['Sunset', 'Rose'], $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text())));
        self::assertSelectorTextContains('form.hive-catalog-filters', 'Price (€)');
        self::assertSelectorExists('input[name="range[shop_price][min]"][placeholder="8"][step="0.01"]');
    }

    #[\Override]
    protected static function getKernelClass(): string
    {
        return ShopTestKernel::class;
    }

    /**
     * @return array<string, mixed>
     */
    private function poster(string $name, ?string $price): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/products?locale=en', [
            'productType' => $this->type->getId(),
            'sku' => strtoupper($name),
            'value_name' => $name,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED, (string) $this->client->getResponse()->getContent());

        return $this->save([
            'shopPrice' => $price,
        ] + $this->json());
    }

    /**
     * @param array<string, mixed> $form
     *
     * @return array<string, mixed>
     */
    private function save(array $form, int $status = Response::HTTP_OK): array
    {
        $this->client->jsonRequest('PUT', '/admin/api/hive/catalog/products/' . $form['id'] . '?locale=en', $form);
        self::assertResponseStatusCodeSame($status, (string) $this->client->getResponse()->getContent());

        return $this->json();
    }

    /**
     * @return array<string, mixed>
     */
    private function json(): array
    {
        /** @var array<string, mixed> */
        return json_decode((string) $this->client->getResponse()->getContent(), true, flags: \JSON_THROW_ON_ERROR);
    }
}
