<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Application\Layout;

use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ServiceLocator;
use Yiggle\Hive\Invoicing\Application\Layout\Block\DocumentTitleBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\LogoBlock;
use Yiggle\Hive\Invoicing\Application\Layout\Block\SellerBlock;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceBlockRegistry;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceZoneHeights;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;

final class InvoiceZoneHeightsTest extends TestCase
{
    public function testTheStandardLayoutFitsItsZones(): void
    {
        self::assertSame([], self::heights()->overflowing(StandardInvoiceLayout::definition()));
    }

    public function testASellerUnderALargeLogoOverflowsTheHeaderAndIsNamed(): void
    {
        $definition = StandardInvoiceLayout::definition()->toArray();
        $definition['zones']['header_left'] = [
            [
                'block' => LogoBlock::KEY,
                'settings' => [
                    'size' => 'large',
                ],
            ],
            [
                'block' => SellerBlock::KEY,
                'settings' => [],
            ],
        ];
        $definition['zones']['footer'] = [];

        self::assertSame([[
            'zone' => 'header_left',
            'estimated' => 57,
            'available' => 25,
        ]], self::heights()->overflowing(InvoiceLayoutDefinition::fromArray($definition)));
    }

    public function testTheFooterTextCountsAlongTheSeller(): void
    {
        $definition = StandardInvoiceLayout::definition()->toArray();
        $definition['style']['footerText'] = [
            'en' => "Terms\nof\npayment",
        ];

        self::assertSame([[
            'zone' => 'footer',
            'estimated' => 34,
            'available' => 30,
        ]], self::heights()->overflowing(InvoiceLayoutDefinition::fromArray($definition)));
    }

    private static function heights(): InvoiceZoneHeights
    {
        return new InvoiceZoneHeights(new InvoiceBlockRegistry(new ServiceLocator([
            LogoBlock::KEY => static fn (): LogoBlock => new LogoBlock(),
            SellerBlock::KEY => static fn (): SellerBlock => new SellerBlock(),
            DocumentTitleBlock::KEY => static fn (): DocumentTitleBlock => new DocumentTitleBlock(),
        ])));
    }
}
