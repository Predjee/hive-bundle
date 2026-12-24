<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\AttributeMode;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Catalog\Domain\Model\Product;
use Yiggle\Hive\Catalog\Domain\Model\ProductType;
use Yiggle\Hive\Catalog\Domain\Model\Stock;
use Yiggle\Hive\Tests\Support\Catalog\CatalogSetup;

final class StockTest extends TestCase
{
    public function testAProductWithoutVariantsIsCountedItself(): void
    {
        $poster = Product::create(self::type('poster'), new \DateTimeImmutable());

        $stock = Stock::count($poster, null, 3);
        $stock->recount(0);

        self::assertSame([$poster->getId(), 0], [$stock->getItemId(), $stock->getOnHand()]);
    }

    public function testAProductWithVariantsIsCountedPerVariantOfItsOwn(): void
    {
        $type = self::type('shirt', true);
        $shirt = Product::create($type, new \DateTimeImmutable());
        $other = Product::create($type, new \DateTimeImmutable());
        $small = $shirt->addVariant([self::firstChoice($type)], new \DateTimeImmutable());

        self::assertSame($small->getId(), Stock::count($shirt, $small, 1)->getItemId());
        $this->assertRefused(static fn (): \Yiggle\Hive\Catalog\Domain\Model\Stock => Stock::count($shirt, null, 1));
        $this->assertRefused(static fn (): \Yiggle\Hive\Catalog\Domain\Model\Stock => Stock::count($other, $small, 1));
    }

    public function testACountIsNeverBelowZero(): void
    {
        $poster = Product::create(self::type('poster'), new \DateTimeImmutable());

        $this->assertRefused(static fn (): \Yiggle\Hive\Catalog\Domain\Model\Stock => Stock::count($poster, null, -1));
        $this->assertRefused(static fn () => Stock::count($poster, null, 2)->recount(-1));
    }

    private function assertRefused(\Closure $change): void
    {
        try {
            $change();
            self::fail('The count was taken.');
        } catch (CatalogRuleViolation) {
            $this->addToAssertionCount(1);
        }
    }

    private static function type(string $code, bool $variants = false): ProductType
    {
        $type = ProductType::define(Code::of($code), Labels::of([
            'en' => ucfirst($code),
        ]), CatalogSetup::name());
        if ($variants) {
            $size = CatalogSetup::attribute('size');
            $size->offerChoice(Code::of('s'), Labels::of([
                'en' => 'S',
            ]));
            $type->include($size, AttributeMode::PerVariant, true);
            $type->varyIn([$size]);
        }

        return $type;
    }

    private static function firstChoice(ProductType $type): string
    {
        foreach ($type->getAttributes() as $included) {
            foreach ($included->getAttribute()->getChoices() as $choice) {
                return $choice->getId();
            }
        }

        throw new \LogicException('No choice.');
    }
}
