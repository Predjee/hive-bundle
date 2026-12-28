<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Shop;

use CmsIg\Seal\EngineInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Search\CatalogIndexFields;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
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

    public function testTheListOfProductsSaysWhatEachCosts(): void
    {
        $this->poster('Rose', '12.50');
        $this->poster('Tulip', null);
        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=en&page=1&limit=10');

        self::assertResponseIsSuccessful();
        $prices = array_column(array_first($this->json()['_embedded']), 'price', 'name');
        self::assertSame(['€12.50', null], [$prices['Rose'], $prices['Tulip']]);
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

    public function testASaleRunsFromOneMomentToAnotherAndTheOldPriceComesBack(): void
    {
        $settings = new ShopSettings();
        $settings->changeTimeZone(new \DateTimeZone('Europe/Amsterdam'));
        $this->em->persist($settings);
        $this->em->flush();
        $poster = $this->poster('Rose', '12.50');
        self::assertSame([null, null, null], [$poster['shopSalePrice'], $poster['shopSaleFrom'], $poster['shopSaleUntil']]);

        $this->em->getConnection()->executeStatement('UPDATE hive_shop_prices SET starts_at = :past', [
            'past' => new \DateTimeImmutable('-90 days')->format('Y-m-d H:i:s'),
        ]);
        $this->em->clear();
        $end = new \DateTimeImmutable('+3 days')->format('Y-m-d\TH:i:s');
        $saved = $this->save([
            'shopSalePrice' => '20%',
            'shopSaleUntil' => $end,
        ] + $poster);
        self::assertSame(['12.50', '20%', $end], [$saved['shopPrice'], $saved['shopSalePrice'], $saved['shopSaleUntil']]);
        $this->save($saved);
        self::assertSame(1, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM hive_shop_sales'), 'Saving what is there adds nothing.');
        $this->client->request('GET', '/_hive/en/catalog/search?q=Rose');
        self::assertSelectorTextContains('.hive-catalog-price', '€10.00');
        self::assertSelectorTextContains('.hive-catalog-price', '€12.50');
        self::assertSelectorTextContains('.hive-catalog-price', 'Up to and including');
        $stored = $this->em->getConnection()->fetchOne('SELECT ends_at FROM hive_shop_sales');
        self::assertIsString($stored);
        self::assertSame(new \DateTimeImmutable($end, new \DateTimeZone('Europe/Amsterdam'))->getTimestamp(), new \DateTimeImmutable($stored)->getTimestamp(), 'The time an editor enters is that of the business.');

        $ended = $this->save([
            'shopSalePrice' => '',
        ] + $saved);
        self::assertSame(['12.50', null], [$ended['shopPrice'], $ended['shopSalePrice']]);
        self::assertSame(1, (int) $this->em->getConnection()->fetchOne('SELECT COUNT(*) FROM hive_shop_sales'), 'What something cost stays known.');
    }

    public function testASaleThatCannotBeSaysWhyAtItsField(): void
    {
        $poster = $this->poster('Rose', '12.50');
        foreach ([
            [[
                'shopSalePrice' => 'half',
            ], 'is no price or percentage'],
            [[
                'shopSalePrice' => '12.50',
            ], 'not below the price'],
            [[
                'shopSalePrice' => '10',
                'shopSaleUntil' => '2020-01-01T00:00:00',
            ], 'ends before it starts'],
            [[
                'shopSalePrice' => '10',
                'shopSaleFrom' => '2020-01-01T00:00:00',
                'shopSaleUntil' => '2020-01-02T00:00:00',
            ], 'has passed'],
            [[
                'shopSalePrice' => '10',
                'shopPrice' => '',
            ], 'a price first'],
        ] as [$entered, $reason]) {
            $this->save($entered + $poster, Response::HTTP_UNPROCESSABLE_ENTITY);
            self::assertStringContainsString($reason, (string) $this->client->getResponse()->getContent());
        }
    }

    public function testASaleThatIsStillToComeIsShownOnceItBegins(): void
    {
        $poster = $this->poster('Rose', '12.50');
        $this->save([
            'shopSalePrice' => '9,95',
            'shopSaleFrom' => new \DateTimeImmutable('+1 day')->format('Y-m-d\TH:i:s'),
        ] + $poster);
        $command = new CommandTester(new Application(self::$kernel ?? self::bootKernel())->find('yiggle:hive:turn-sales'));
        $command->execute([]);
        self::assertStringContainsString('0 sale(s)', $command->getDisplay());

        $this->em->getConnection()->executeStatement('UPDATE hive_shop_sales SET starts_at = :past', [
            'past' => new \DateTimeImmutable('-1 minute')->format('Y-m-d H:i:s'),
        ]);
        $this->em->clear();
        $command->execute([]);
        self::assertStringContainsString('1 sale(s)', $command->getDisplay());
        $command->execute([]);
        self::assertStringContainsString('0 sale(s)', $command->getDisplay(), 'It is told once.');
    }

    public function testManyProductsGoInTheSaleAndOutOfIt(): void
    {
        $rose = $this->poster('Rose', '12.50');
        $fog = $this->poster('Fog', null);
        $sale = $this->change([$rose['id'], $fog['id']], [
            'operation' => 'sale',
            'sale_value' => '10%',
        ]);
        self::assertSame([1, 1], [$sale['changed'], $sale['refused']]);
        self::assertStringContainsString('a price first', $sale['refusals'][0]['reason'] ?? '');
        self::assertSame('10%', $this->em->getConnection()->fetchOne('SELECT percent FROM hive_shop_sales') . '%');

        $this->change([$rose['id']], [
            'operation' => 'sale',
        ]);
        self::assertNotNull($this->em->getConnection()->fetchOne('SELECT ends_at FROM hive_shop_sales'));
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
