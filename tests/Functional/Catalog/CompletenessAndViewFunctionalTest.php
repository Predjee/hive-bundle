<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Functional\Catalog;

use Yiggle\Hive\Catalog\Application\Admin\Input\ProductTypeInput;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\CreateProductTypeMessage;
use Yiggle\Hive\Catalog\Application\Admin\Message\ModifyProductMessage;
use Yiggle\Hive\Catalog\Application\Product\ProductChange;
use Yiggle\Hive\Catalog\Application\View\ProductView;
use Yiggle\Hive\Catalog\Application\View\ProductViewProviderInterface;
use Yiggle\Hive\Catalog\Domain\Model\Attribute;
use Yiggle\Hive\Catalog\Domain\Model\Completeness;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;

/**
 * A poster needs a name and a description in every language and has a paper weight.
 */
final class CompletenessAndViewFunctionalTest extends CatalogFunctionalTestCase
{
    private ProductType $type;

    protected function setUp(): void
    {
        parent::setUp();
        $description = $this->property([
            'label' => 'Description',
            'type' => 'long_text',
            'translatable' => true,
        ]);
        $paper = $this->property([
            'label' => 'Paper',
            'type' => 'whole_number',
            'settings' => [
                'suffix' => 'g/m²',
            ],
        ]);
        $type = $this->dispatch(new CreateProductTypeMessage($this->input(ProductTypeInput::class, [
            'label' => 'Poster',
            'attributes' => [
                [
                    'attribute' => $description->getId(),
                    'required' => true,
                ],
                [
                    'attribute' => $paper->getId(),
                ],
            ],
        ]), 'en'));
        self::assertInstanceOf(ProductType::class, $type);
        $this->type = $type;
    }

    public function testAProductBecomesCompleteInALanguageWhenItsLastRequiredValueIsFilled(): void
    {
        $product = $this->dispatch(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'sku' => 'P-1',
            'values' => [
                'name' => 'Sunset',
                'description' => 'A sunset over the sea',
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        self::assertSame([
            'en' => [2, 2, true],
            'nl' => [0, 2, false],
        ], $this->recorded($product));

        $this->dispatch(new ModifyProductMessage($product->getId(), ProductChange::of([
            'values' => [
                'name' => 'Zonsondergang',
            ],
        ], 'nl')));
        self::assertSame([1, 2, false], $this->recorded($product)['nl']);

        $this->dispatch(new ModifyProductMessage($product->getId(), ProductChange::of([
            'values' => [
                'description' => 'Een zonsondergang boven zee',
            ],
        ], 'nl')));
        self::assertSame([2, 2, true], $this->recorded($product)['nl']);
    }

    public function testTheViewFallsBackToTheDefaultLanguageAndPresentsValues(): void
    {
        $product = $this->dispatch(new CreateProductMessage($this->type->getId(), ProductChange::of([
            'sku' => 'P-2',
            'values' => [
                'name' => 'Sunset',
                'description' => 'A sunset over the sea',
                'paper' => 200,
            ],
        ], 'en')));
        self::assertInstanceOf(Product::class, $product);
        $this->em->clear();

        $view = $this->views()->product($product->getId(), 'nl');

        self::assertInstanceOf(ProductView::class, $view);
        self::assertSame('Sunset', $view->name(), 'Missing in Dutch, so the English name.');
        self::assertSame('200 g/m²', $view->value('paper')->text);
        self::assertSame(200, $view->value('paper')->raw);
        self::assertFalse($view->completeness->complete, 'Completeness never falls back.');
        self::assertSame('', $view->value('unknown')->text);
        self::assertNull($this->views()->product('01990000-0000-7000-8000-0000000000ff', 'en'));
    }

    /**
     * @return array<string, array{int, int, bool}> per locale: filled, required, complete
     *
     * @phpstan-impure
     */
    private function recorded(Product $product): array
    {
        $this->em->clear();
        $recorded = [];
        foreach ($this->em->getRepository(Completeness::class)->findBy([
            'ownerId' => $product->getId(),
        ]) as $row) {
            $score = $row->score();
            $recorded[$row->getLocale()] = [$score->filled, $score->required, $score->complete];
        }
        ksort($recorded);

        return $recorded;
    }

    private function views(): ProductViewProviderInterface
    {
        $views = self::getContainer()->get(ProductViewProviderInterface::class);
        self::assertInstanceOf(ProductViewProviderInterface::class, $views);

        return $views;
    }

    /**
     * @param array<string, mixed> $data
     */
    private function property(array $data): Attribute
    {
        $attribute = $this->dispatch($this->createAttribute($data, 'en'));
        self::assertInstanceOf(Attribute::class, $attribute);

        return $attribute;
    }
}
