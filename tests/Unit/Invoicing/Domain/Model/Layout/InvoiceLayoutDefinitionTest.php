<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model\Layout;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBodyMode;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceFont;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceZone;

final class InvoiceLayoutDefinitionTest extends TestCase
{
    public function testItReadsWhatItWrites(): void
    {
        $definition = InvoiceLayoutFixtures::definition();

        self::assertSame(InvoiceBodyMode::EveryLine, $definition->bodyMode);
        self::assertSame(InvoiceFont::Sans, $definition->style->font);
        self::assertSame('Bedankt!', $definition->style->footerText->in('nl', 'en'));
        self::assertSame(['hive.logo', 'hive.seller', 'hive.lines'], $definition->blockKeys());
        self::assertEquals($definition, InvoiceLayoutDefinition::fromArray($definition->toArray()));
    }

    public function testTheSameLayoutGivesTheSameArrayWhateverTheOrderItCameIn(): void
    {
        $shuffled = InvoiceLayoutFixtures::definitionArray();
        $shuffled['zones'] = array_reverse($shuffled['zones'], true);
        $shuffled['style']['footerText'] = array_reverse($shuffled['style']['footerText'], true);

        self::assertSame(InvoiceLayoutFixtures::definition()->toArray(), InvoiceLayoutDefinition::fromArray($shuffled)->toArray());
    }

    public function testAFooterTextFallsBackToTheDefaultLocale(): void
    {
        $definition = InvoiceLayoutFixtures::definition();

        self::assertSame('Thank you!', $definition->style->footerText->in('de', 'en'));
        self::assertSame([], InvoiceLayoutFixtures::definition()->placementsIn(InvoiceZone::Footer));
    }

    public function testEveryShapeErrorIsReportedAtOnce(): void
    {
        try {
            InvoiceLayoutDefinition::fromArray([
                'bodyMode' => 'simplified',
                'style' => [
                    'accentColor' => '#F5A524',
                    'font' => 'comic',
                    'footerText' => [
                        'en' => str_repeat('x', 2001),
                    ],
                ],
                'zones' => [
                    'sidebar' => [],
                    'body' => [[
                        'settings' => [],
                    ]],
                ],
            ]);
            self::fail('The definition was accepted.');
        } catch (InvalidInvoiceLayout $invalid) {
            self::assertSame([
                'bodyMode' => InvoiceLayoutViolation::BODY_MODE,
                'style.accentColor' => InvoiceLayoutViolation::ACCENT_COLOR,
                'style.font' => InvoiceLayoutViolation::FONT,
                'style.footerText' => InvoiceLayoutViolation::TEXT,
                'zones.sidebar' => InvoiceLayoutViolation::DEFINITION,
                'zones.body.0' => InvoiceLayoutViolation::DEFINITION,
            ], array_column(array_map(static fn (InvoiceLayoutViolation $v): array => [$v->path, $v->message], $invalid->violations), 1, 0));
        }
    }
}
