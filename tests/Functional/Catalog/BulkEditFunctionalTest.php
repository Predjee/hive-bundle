<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\SetStockMessage;
use Yiggle\Hive\Catalog\Application\Bulk\BulkOperations;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Repository\StockRepositoryInterface;

/**
 * 29 posters and one mug, whose type has no colour.
 */
final class BulkEditFunctionalTest extends CatalogFunctionalTestCase
{
    private Attribute $colour;

    private ProductType $poster;

    /**
     * @var list<string>
     */
    private array $products = [];

    protected function setUp(): void
    {
        parent::setUp();
        $colour = $this->dispatch($this->createAttribute([
            'label' => 'Colour',
            'type' => 'choice',
            'choices' => [[
                'label' => 'Red',
            ], [
                'label' => 'Blue',
            ]],
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $colour);
        $this->colour = $colour;
        $poster = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $colour->getId(),
            ]],
        ]), 'en'));
        $mug = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Mug',
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $poster);
        self::assertInstanceOf(ProductType::class, $mug);
        $this->poster = $poster;
        for ($i = 1; $i <= 29; ++$i) {
            $this->products[] = $this->product($poster, 'POSTER-' . $i);
        }
        $this->products[] = $this->product($mug, 'MUG');
    }

    public function testTheChangesAreOfferedValuesFirstThenStockThenCategoriesAndActive(): void
    {
        $operations = self::getContainer()->get(BulkOperations::class);
        self::assertInstanceOf(BulkOperations::class, $operations);

        self::assertSame(['set_value', 'clear_value', 'set_stock', 'add_stock', 'take_stock', 'categories', 'activate'], array_keys($operations->all()));
    }

    public function testAChoiceIsSetOnThirtyProductsAndTheOneWithoutItIsRefused(): void
    {
        $blue = $this->choice('blue');

        $job = $this->start([
            'ids' => $this->products,
            'form' => [
                'operation' => 'set_value',
                'set_value_property' => 'colour',
                'value_colour' => $blue->getId(),
            ],
        ]);
        $job = $this->job($job['id']);

        self::assertSame(['done', 30, 30, 29, 1], [$job['status'], $job['total'], $job['done'], $job['changed'], $job['refused']]);
        self::assertSame('MUG', $job['refusals'][0]['name']);
        self::assertSame('Its product type does not have this property.', $job['refusals'][0]['reason']);
        $views = self::getContainer()->get(ProductViewProviderInterface::class);
        self::assertInstanceOf(ProductViewProviderInterface::class, $views);
        $this->em->clear();
        self::assertSame('Blue', $views->product($this->products[0], 'en')?->value('colour')->text);
    }

    public function testWithoutTickedProductsEveryProductTheFiltersFindChanges(): void
    {
        self::assertSame(29, $this->reached([
            'filter' => [
                'productType' => $this->poster->getId(),
            ],
        ]));

        $job = $this->start([
            'filter' => [
                'productType' => [$this->poster->getId()],
            ],
            'form' => [
                'operation' => 'activate',
                'activate_active' => false,
            ],
        ]);

        self::assertSame(29, $this->job($job['id'])['changed']);
        $this->client->request('GET', '/admin/api/hive/catalog/products?locale=en&filter[enabled]=no');
        self::assertSame(29, $this->json()['total']);
    }

    public function testAnUnknownChangeIsRefusedBeforeAnythingIsQueued(): void
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/bulk-edits?locale=en', [
            'ids' => $this->products,
            'form' => [
                'operation' => 'drop_tables',
            ],
        ]);

        self::assertResponseStatusCodeSame(Response::HTTP_UNPROCESSABLE_ENTITY);
        self::assertSame('This action is not available.', $this->json()['message']);
        self::assertSame([], $this->em->getRepository(CatalogJob::class)->findAll());
    }

    public function testStockIsSetForADeliveryAddedToAndTakenFromButNeverBelowZero(): void
    {
        $posters = \array_slice($this->products, 0, 3);
        $stock = function (): array {
            $this->em->clear();
            $repository = self::getContainer()->get(StockRepositoryInterface::class);
            self::assertInstanceOf(StockRepositoryInterface::class, $repository);

            return array_map(static fn (string $id): ?int => $repository->onHand($id), \array_slice($this->products, 0, 3));
        };

        self::assertSame(3, $this->job($this->start([
            'ids' => $posters,
            'form' => [
                'operation' => 'set_stock',
                'set_stock_units' => 2,
            ],
        ])['id'])['changed']);
        $this->job($this->start([
            'ids' => $posters,
            'form' => [
                'operation' => 'add_stock',
                'add_stock_units' => 5,
            ],
        ])['id']);
        self::assertSame([7, 7, 7], $stock());

        $this->dispatch(new SetStockMessage($posters[1], 1));
        $job = $this->job($this->start([
            'ids' => $posters,
            'form' => [
                'operation' => 'take_stock',
                'take_stock_units' => 3,
            ],
        ])['id']);

        self::assertSame([2, 1], [$job['changed'], $job['refused']]);
        self::assertSame('Stock cannot go below zero.', $job['refusals'][0]['reason']);
        self::assertSame([4, 1, 4], $stock());
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function start(array $data): array
    {
        $this->client->jsonRequest('POST', '/admin/api/hive/catalog/bulk-edits?locale=en', $data);
        self::assertResponseStatusCodeSame(Response::HTTP_CREATED, (string) $this->client->getResponse()->getContent());

        return $this->json();
    }

    /**
     * @return array<string, mixed>
     */
    private function job(string $id): array
    {
        $this->client->request('GET', '/admin/api/hive/catalog/bulk-edits/' . $id);
        self::assertResponseIsSuccessful();

        return $this->json();
    }

    /**
     * @param array<string, mixed> $query
     */
    private function reached(array $query): int
    {
        $this->client->request('GET', '/admin/api/hive/catalog/bulk-edits/count?locale=en&' . http_build_query($query));
        self::assertResponseIsSuccessful();

        return (int) $this->json()['count'];
    }

    private function product(ProductType $type, string $sku): string
    {
        $product = $this->dispatch(new CreateProductMessage($type->getId(), ProductChange::of([
            'sku' => $sku,
            'values' => [
                'name' => $sku,
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product->getId();
    }

    private function choice(string $code): AttributeOption
    {
        foreach ($this->colour->getChoices() as $choice) {
            if ($choice->getCode() === $code) {
                return $choice;
            }
        }
        self::fail('No choice ' . $code);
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
