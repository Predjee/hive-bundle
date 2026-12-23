<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateAttributeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogJob;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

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
        $colour = $this->dispatch(new CreateAttributeMessage([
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
        $poster = $this->dispatch(new CreateProductTypeMessage([
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $colour->getId(),
            ]],
        ], 'en'));
        $mug = $this->dispatch(new CreateProductTypeMessage([
            'label' => 'Mug',
        ], 'en'));
        self::assertInstanceOf(ProductType::class, $poster);
        self::assertInstanceOf(ProductType::class, $mug);
        $this->poster = $poster;
        for ($i = 1; $i <= 29; ++$i) {
            $this->products[] = $this->product($poster, 'POSTER-' . $i);
        }
        $this->products[] = $this->product($mug, 'MUG');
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
        $this->client->catchExceptions(false);
        try {
            $this->client->jsonRequest('POST', '/admin/api/hive/catalog/bulk-edits?locale=en', [
                'ids' => $this->products,
                'form' => [
                    'operation' => 'drop_tables',
                ],
            ]);
            self::fail('The change was accepted.');
        } catch (BadRequestHttpException $refusal) {
            self::assertSame('This action is not available.', $refusal->getMessage());
        } finally {
            $this->client->catchExceptions(true);
        }
        self::assertSame([], $this->em->getRepository(CatalogJob::class)->findAll());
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
        $product = $this->dispatch(new CreateProductMessage($type->getId(), [
            'sku' => $sku,
            'values' => [
                'name' => $sku,
            ],
        ], 'en'));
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
