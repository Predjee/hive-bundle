<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\Search\CatalogPaging;
use Yiggle\Hive\Catalog\Application\Website\CatalogFilters;
use Yiggle\Hive\Catalog\Application\Website\CategoryPages;
use Yiggle\Hive\Catalog\Application\Website\VisitorFilters;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\ValueRow;

/**
 * The catalogue's own checks against what an editor or a visitor could send.
 */
final class CatalogSecurityFunctionalTest extends CatalogFunctionalTestCase
{
    private ProductType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $story = $this->dispatch($this->createAttribute([
            'label' => 'Story',
            'type' => 'rich_text',
            'translatable' => true,
        ], 'en'));
        $colour = $this->dispatch($this->createAttribute([
            'label' => 'Colour',
            'type' => 'choice',
            'filterable' => true,
            'choices' => [[
                'label' => 'Red',
            ]],
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $story);
        self::assertInstanceOf(Attribute::class, $colour);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
            'attributes' => [[
                'attribute' => $story->getId(),
            ], [
                'attribute' => $colour->getId(),
            ]],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type;
    }

    public function testScriptInARichTextIsRemovedOnSaveAndNeverPrinted(): void
    {
        $id = $this->product([
            'story' => '<p onclick="steal()">Hello<script>alert(1)</script> <a href="javascript:alert(1)">x</a></p>',
        ]);

        $this->client->request('GET', '/test-catalog/products/' . $id);
        self::assertResponseIsSuccessful();
        $html = (string) $this->client->getResponse()->getContent();

        self::assertStringNotContainsString('<script>alert', $html);
        self::assertStringNotContainsString('javascript:', $html);
        self::assertStringNotContainsString('onclick', $html);
    }

    public function testAValueForAPropertyOutsideTheTypeIsNeverStored(): void
    {
        $secret = $this->dispatch($this->createAttribute([
            'label' => 'Secret',
            'type' => 'text',
        ], 'en'));
        self::assertInstanceOf(Attribute::class, $secret);

        $this->product([
            'secret' => 'not part of a poster',
        ]);

        self::assertSame(0, $this->em->getRepository(ValueRow::class)->count([
            'attribute' => $secret->getId(),
        ]));
    }

    public function testAnOversizedValueIsRefused(): void
    {
        $this->expectException(InvalidAttributeInput::class);
        $this->product([
            'story' => '<p>' . str_repeat('a', 200000) . '</p>',
        ]);
    }

    public function testVisitorFiltersOnlyKeepChoicesThatExist(): void
    {
        $filters = self::getContainer()->get(CatalogFilters::class);
        self::assertInstanceOf(CatalogFilters::class, $filters);

        $query = $filters->query('en', null, null, VisitorFilters::fromQuery([
            'filter' => [
                'colour' => ['red', "' OR 1=1 --", ['nested']],
            ],
            'range' => [
                'colour' => [
                    'min' => 'drop',
                ],
            ],
            'available' => 'yes please',
        ]), new CatalogPaging(24, 0));

        self::assertSame([
            'colour' => ['red'],
        ], $query->filters->choices);
        self::assertFalse($query->filters->availableOnly, 'Only a yes the browser sends turns it on.');
        self::assertSame(500, CategoryPages::reachable(PHP_INT_MAX));
        self::assertSame(1, CategoryPages::reachable(-5));
    }

    /**
     * @param array<string, mixed> $values
     */
    private function product(array $values): string
    {
        $product = $this->dispatch(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'sku' => 'P' . random_int(1, 99999),
            'values' => [
                'name' => 'Poster',
            ] + $values,
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);

        return $product->getId();
    }
}
