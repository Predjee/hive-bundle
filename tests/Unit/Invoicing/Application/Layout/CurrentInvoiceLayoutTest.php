<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Layout;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Tests\Support\Invoicing\InMemoryInvoiceLayouts;
use Yiggle\Hive\Tests\Support\Invoicing\InvoiceFixtures;

final class CurrentInvoiceLayoutTest extends TestCase
{
    private InMemoryInvoiceLayouts $layouts;

    protected function setUp(): void
    {
        $this->layouts = new InMemoryInvoiceLayouts();
    }

    public function testTheSameHouseStyleKeepsTheVersion(): void
    {
        $first = $this->current()->version();

        self::assertSame($first, $this->current()->version());
        self::assertSame(1, $first->getNumber());
    }

    public function testAnotherHouseStyleAddsAVersionWithTheSameLayout(): void
    {
        $first = $this->current()->version();

        $second = $this->current([
            'primary' => '#0f766e',
        ])->version();

        self::assertSame(2, $second->getNumber());
        self::assertSame('#0f766e', $second->brand()->accent);
        self::assertEquals($first->definition(), $second->definition());
        self::assertNull($second->getCreatedBy());
        self::assertTrue($second->tookOnlyAHouseStyle($first));
    }

    public function testAHouseStyleThatCannotGoOnAnInvoiceKeepsTheVersion(): void
    {
        $first = $this->current([
            'primary' => '#0f766e',
        ])->version();

        self::assertSame($first, $this->current([
            'primary_text' => '#fde68a',
        ])->version());
    }

    public function testWithoutAnyVersionAnUnusableHouseStyleStartsFromTheStandardLook(): void
    {
        $version = $this->current([
            'primary_text' => '#fde68a',
        ])->version();

        self::assertSame(1, $version->getNumber());
        self::assertTrue($version->brand()->equals(StandardInvoiceLayout::brand()));
    }

    /**
     * @param array<string, string> $colors
     */
    private function current(array $colors = []): CurrentInvoiceLayout
    {
        return new CurrentInvoiceLayout($this->layouts, InvoiceFixtures::anyBlock(), InvoiceFixtures::houseStyle($colors), new MockClock('2027-03-01 10:00'));
    }
}
