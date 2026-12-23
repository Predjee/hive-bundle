<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Category;
use Yiggle\Hive\Catalog\Domain\Model\Labels;

final class CategoryTest extends TestCase
{
    public function testAPathListsTheAncestors(): void
    {
        $clothing = $this->category(null, 'Clothing');
        $shirts = $this->category($clothing, 'T-shirts & tops');

        self::assertSame('/' . $clothing->getId() . '/' . $shirts->getId() . '/', $shirts->getPath());
        self::assertSame(1, $shirts->getDepth());
        self::assertSame([
            'en' => 't-shirts-tops',
        ], $shirts->getSlugs());
    }

    public function testACategoryNeverMovesUnderItself(): void
    {
        $clothing = $this->category(null, 'Clothing');
        $shirts = $this->category($clothing, 'Shirts');

        $this->expectExceptionObject(CatalogRuleViolation::because('yiggle_hive.catalog.error.category_under_itself'));
        $clothing->moveUnder($shirts);
    }

    public function testAMoveGivesThePathAndDepthOfTheNewParent(): void
    {
        $clothing = $this->category(null, 'Clothing');
        $sale = $this->category(null, 'Sale');
        $shirts = $this->category($clothing, 'Shirts');

        $old = $shirts->moveUnder($sale);

        self::assertSame('/' . $clothing->getId() . '/' . $shirts->getId() . '/', $old);
        self::assertSame('/' . $sale->getId() . '/' . $shirts->getId() . '/', $shirts->getPath());
    }

    public function testTheTreeHasALimitedDepth(): void
    {
        $category = $this->category(null, 'Level 0');
        for ($level = 1; $level < Category::MAX_DEPTH; ++$level) {
            $category = $this->category($category, 'Level ' . $level);
        }

        self::assertSame(Category::MAX_DEPTH - 1, $category->getDepth());
        $this->expectExceptionObject(CatalogRuleViolation::because('yiggle_hive.catalog.error.category_too_deep', [
            '{max}' => Category::MAX_DEPTH,
        ]));
        $this->category($category, 'Too deep');
    }

    public function testAnOwnUrlPartStaysWhenTheNameChanges(): void
    {
        $category = Category::create(null, Labels::of([
            'en' => 'Shirts',
        ]), [
            'en' => 'tees',
        ]);

        $category->rename(Labels::of([
            'en' => 'Shirts and tops',
        ]), [
            'en' => 'tees',
        ]);

        self::assertSame([
            'en' => 'tees',
        ], $category->getSlugs());
    }

    private function category(?Category $parent, string $name): Category
    {
        return Category::create($parent, Labels::of([
            'en' => $name,
        ]));
    }
}
