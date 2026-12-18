<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model\Layout;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;

final class InvoiceLayoutTest extends TestCase
{
    public function testEveryChangeMakesTheNextVersionAndLeavesTheOldOneAsItWas(): void
    {
        $layout = new InvoiceLayout('Standard', new \DateTimeImmutable('2027-01-01'));
        $first = $layout->saveVersion(InvoiceLayoutFixtures::definition(), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable('2027-01-02'));

        $grouped = InvoiceLayoutFixtures::definitionArray();
        $grouped['bodyMode'] = 'grouped';
        $second = $layout->saveVersion(InvoiceLayoutFixtures::definition($grouped), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable('2027-03-02'));

        self::assertSame([1, 2], [$first->getNumber(), $second->getNumber()]);
        self::assertSame($second, $layout->getCurrentVersion());
        self::assertSame('every_line', $first->definition()->bodyMode->value);
        self::assertEquals(new \DateTimeImmutable('2027-03-02'), $layout->getUpdatedAt());
    }

    public function testSavingAnUnchangedLayoutMakesNoNewVersion(): void
    {
        $layout = new InvoiceLayout('Standard', new \DateTimeImmutable());
        $logo = InvoiceLogo::fromBytes("\x89PNG\r\n\x1a\n" . 'logo');
        $first = $layout->saveVersion(InvoiceLayoutFixtures::definition(), $logo, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());

        self::assertSame($first, $layout->saveVersion(InvoiceLayoutFixtures::definition(), InvoiceLogo::fromBytes($logo->bytes), StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable()));
        self::assertSame(InvoiceLogo::PNG, $first->logo()?->type);
    }

    public function testAnotherLogoAloneMakesANewVersion(): void
    {
        $layout = new InvoiceLayout('Standard', new \DateTimeImmutable());
        $layout->saveVersion(InvoiceLayoutFixtures::definition(), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());

        $version = $layout->saveVersion(InvoiceLayoutFixtures::definition(), InvoiceLogo::fromBytes("\xFF\xD8\xFF" . 'logo'), StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());

        self::assertSame(2, $version->getNumber());
    }

    public function testARefusedLayoutKeepsTheCurrentVersion(): void
    {
        $layout = new InvoiceLayout('Standard', new \DateTimeImmutable());
        $first = $layout->saveVersion(InvoiceLayoutFixtures::definition(), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());

        try {
            $layout->saveVersion(InvoiceLayoutFixtures::definition([
                'zones' => [],
            ]), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());
            self::fail('The layout was saved.');
        } catch (InvalidInvoiceLayout) {
            self::assertSame($first, $layout->getCurrentVersion());
        }
    }
}
