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
use Yiggle\Hive\Shared\Application\Check\CheckStatus;
use Yiggle\Hive\Shop\Infrastructure\Check\PricesCheck;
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

    public function testAProductCanBeMadeWithItsPrice(): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/products?locale=en', [
            'productType' => $this->type->getId(),
            'sku' => 'ROSE',
            'value_name' => 'Rose',
            'shopPrice' => '12,50',
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_CREATED);
        self::assertSame('12.50', $this->json()['shopPrice']);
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

    public function testTheVatRateAndWhatIsSoldAreKeptAndAnUnknownOneIsRefused(): void
    {
        $poster = $this->poster('Rose', '12.50');
        self::assertSame([null, null], [$poster['shopTaxCategory'], $poster['shopSupply']]);

        $saved = $this->save([
            'shopTaxCategory' => 'reduced',
            'shopSupply' => 'digital',
        ] + $poster);
        self::assertSame(['reduced', 'digital'], [$saved['shopTaxCategory'], $saved['shopSupply']]);

        $this->save([
            'shopSupply' => 'goods_collected',
        ] + $saved, Response::HTTP_UNPROCESSABLE_ENTITY);
        $this->em->clear();
        $emptied = $this->save([
            'shopTaxCategory' => '',
            'shopSupply' => null,
        ] + $saved);
        self::assertSame([null, null], [$emptied['shopTaxCategory'], $emptied['shopSupply']]);
    }

    public function testManyPricesChangeAtOnce(): void
    {
        $rose = $this->poster('Rose', '12.50');
        $fog = $this->poster('Fog', null);

        $lowered = $this->change([$rose['id'], $fog['id']], [
            'operation' => 'change_price',
            'change_price_direction' => 'down',
            'change_price_percent' => '15',
        ]);
        self::assertSame([1, 1, 'It has no price to change.'], [$lowered['changed'], $lowered['refused'], $lowered['refusals'][0]['reason'] ?? null]);
        self::assertSame('10.63', $this->price($rose), 'Rounded to whole cents.');

        self::assertSame(2, $this->change([$rose['id'], $fog['id']], [
            'operation' => 'set_price',
            'set_price_amount' => '9,95',
        ])['changed']);
        self::assertSame(['9.95', '9.95'], [$this->price($rose), $this->price($fog)]);
        self::assertSame(2, $this->change([$rose['id'], $fog['id']], [
            'operation' => 'set_price',
            'set_price_amount' => 'free',
        ])['refused']);
    }

    public function testTheSetupCheckCountsActiveProductsWithoutAPrice(): void
    {
        $check = self::getContainer()->get('test.shop_prices_check');
        self::assertInstanceOf(PricesCheck::class, $check);
        $rose = $this->poster('Rose', '12.50');
        self::assertSame(CheckStatus::Ok, $check->check()[0]->status);

        $this->save([
            'shopPrice' => null,
        ] + $rose);
        self::assertStringStartsWith('1 active products', $check->check()[0]->message, 'Its price ended.');
        $this->save([
            'shopPrice' => null,
            'enabled' => false,
        ] + $rose);
        self::assertSame(CheckStatus::Ok, $check->check()[0]->status);
    }

    public function testVisitorsFilterByPriceAndSortOnIt(): void
    {
        $this->poster('Rose', '12.50');
        $this->poster('Harbour', '8');
        $this->poster('Sunset', '30');
        $this->poster('Fog', null);

        $this->client->request('GET', '/_hive/catalog/search?q=&sort=-shop_price&range[shop_price][min]=8.5');

        self::assertSame(['Sunset €30.00', 'Rose €12.50'], $this->client->getCrawler()->filter('.hive-catalog-products li')->each(static fn ($item): string => trim($item->text())));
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
     * @param list<mixed>          $ids
     * @param array<string, mixed> $form
     *
     * @return array<string, mixed>
     */
    private function change(array $ids, array $form): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/bulk-edits?locale=en', [
            'ids' => $ids,
            'form' => $form,
        ]);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED, (string) $this->client->getResponse()->getContent());
        $this->client->request('GET', '/admin/api/hive/catalog/bulk-edits/' . $this->json()['id']);

        return $this->json();
    }

    /**
     * @param array<string, mixed> $product
     */
    private function price(array $product): mixed
    {
        $this->client->request('GET', '/admin/api/hive/catalog/products/' . $product['id'] . '?locale=en');

        return $this->json()['shopPrice'];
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
