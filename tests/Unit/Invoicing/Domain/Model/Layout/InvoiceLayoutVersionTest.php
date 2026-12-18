<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Invoicing\Domain\Model\Layout;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Invoicing\Application\Layout\StandardInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;

final class InvoiceLayoutVersionTest extends TestCase
{
    public function testAValidLayoutIsSaved(): void
    {
        $version = self::layout()->saveVersion(InvoiceLayoutFixtures::definition(), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), 7, new \DateTimeImmutable('2027-03-02'));

        self::assertSame(1, $version->getNumber());
        self::assertSame(7, $version->getCreatedBy());
        self::assertSame(InvoiceLayoutFixtures::definition()->toArray(), $version->definition()->toArray());
    }

    /**
     * @param array<string, mixed>  $zones
     * @param array<string, string> $expected path => message
     */
    #[DataProvider('brokenRules')]
    public function testABrokenRuleIsRefused(array $zones, array $expected): void
    {
        try {
            self::layout()->saveVersion(InvoiceLayoutFixtures::definition([
                'zones' => $zones,
            ]), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());
            self::fail('The layout was saved.');
        } catch (InvalidInvoiceLayout $invalid) {
            self::assertSame($expected, self::byPath($invalid));
        }
    }

    /**
     * @return iterable<string, array{array<string, mixed>, array<string, string>}>
     */
    public static function brokenRules(): iterable
    {
        $seller = [
            'block' => 'hive.seller',
            'settings' => [],
        ];
        $lines = [
            'block' => 'hive.lines',
            'settings' => [],
        ];

        yield 'a required block missing' => [[
            'header_right' => [$seller],
        ], [
            'blocks.hive.lines' => InvoiceLayoutViolation::REQUIRED_MISSING,
        ]];
        yield 'a required block twice' => [[
            'header_right' => [$seller],
            'footer' => [$seller],
            'body' => [$lines],
        ], [
            'blocks.hive.seller' => InvoiceLayoutViolation::REQUIRED_TWICE,
        ]];
        yield 'a block in a zone it does not allow' => [[
            'address_window' => [$seller],
            'body' => [$lines],
        ], [
            'zones.address_window.0' => InvoiceLayoutViolation::ZONE_NOT_ALLOWED,
        ]];
        yield 'a block nobody registered' => [[
            'header_right' => [$seller],
            'body' => [$lines],
            'notes' => [[
                'block' => 'app.unknown',
                'settings' => [],
            ]],
        ], [
            'zones.notes.0' => InvoiceLayoutViolation::UNKNOWN_BLOCK,
        ]];
        yield 'a setting the block does not have, and values it does not allow' => [[
            'header_left' => [[
                'block' => 'hive.logo',
                'settings' => [
                    'size' => 'huge',
                    'grey' => 'yes',
                    'caption' => [
                        'english' => 'Logo',
                    ],
                    'position' => 'left',
                ],
            ]],
            'header_right' => [$seller],
            'body' => [$lines],
        ], [
            'zones.header_left.0.settings.size' => InvoiceLayoutViolation::SETTING,
            'zones.header_left.0.settings.grey' => InvoiceLayoutViolation::SETTING,
            'zones.header_left.0.settings.caption' => InvoiceLayoutViolation::SETTING,
            'zones.header_left.0.settings.position' => InvoiceLayoutViolation::SETTING,
        ]];
    }

    public function testSettingsInEveryKindTheBlockAllowsAreAccepted(): void
    {
        $definition = InvoiceLayoutFixtures::definitionArray();
        $definition['zones']['header_left'][0]['settings'] = [
            'size' => 'large',
            'grey' => true,
            'caption' => [
                'en' => 'Our logo',
                'nl' => 'Ons logo',
            ],
        ];

        $version = self::layout()->saveVersion(InvoiceLayoutFixtures::definition($definition), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());

        self::assertSame(1, $version->getNumber());
    }

    public function testABlockNoLongerRegisteredStaysButCanNeverBeAdded(): void
    {
        $layout = self::layout();
        $layout->saveVersion(InvoiceLayoutFixtures::definition(), null, StandardInvoiceLayout::brand(), InvoiceLayoutFixtures::catalog(), null, new \DateTimeImmutable());
        $withoutLogo = InvoiceLayoutFixtures::catalog(without: ['hive.logo']);

        $kept = InvoiceLayoutFixtures::definitionArray();
        $kept['bodyMode'] = 'grouped';
        $version = $layout->saveVersion(InvoiceLayoutFixtures::definition($kept), null, StandardInvoiceLayout::brand(), $withoutLogo, null, new \DateTimeImmutable());
        self::assertContains('hive.logo', $version->definition()->blockKeys());

        $this->expectException(InvalidInvoiceLayout::class);
        self::layout()->saveVersion(InvoiceLayoutFixtures::definition(), null, StandardInvoiceLayout::brand(), $withoutLogo, null, new \DateTimeImmutable());
    }

    private static function layout(): InvoiceLayout
    {
        return new InvoiceLayout('Standard', new \DateTimeImmutable('2027-01-01'));
    }

    /**
     * @return array<string, string>
     */
    private static function byPath(InvalidInvoiceLayout $invalid): array
    {
        $byPath = [];
        foreach ($invalid->violations as $violation) {
            $byPath[$violation->path] = $violation->message;
        }

        return $byPath;
    }
}
