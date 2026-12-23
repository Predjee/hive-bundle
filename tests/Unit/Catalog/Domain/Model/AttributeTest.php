<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Catalog\Domain\Model;

use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\Model\AttributeOption;
use Yiggle\Hive\Catalog\Domain\Model\CatalogRuleViolation;
use Yiggle\Hive\Catalog\Domain\Model\Code;
use Yiggle\Hive\Catalog\Domain\Model\Labels;
use Yiggle\Hive\Tests\Support\Catalog\CatalogSetup;

final class AttributeTest extends TestCase
{
    public function testTheNameKeepsItsKindAndStaysTranslatable(): void
    {
        $name = CatalogSetup::name();

        foreach ([
            static fn () => $name->changeType('long_text', AttributeSettings::none()),
            static fn () => $name->makeTranslatable(false),
        ] as $change) {
            try {
                $change();
                self::fail('The name changed.');
            } catch (CatalogRuleViolation $violation) {
                self::assertSame('yiggle_hive.catalog.error.name_is_fixed', $violation->getMessage());
            }
        }
        $name->changeType('text', AttributeSettings::of([
            'maxLength' => 120,
        ]));
        self::assertSame(120, $name->getSettings()->int('maxLength'));
    }

    public function testAChoiceWithAKnownCodeIsRelabelledInsteadOfAdded(): void
    {
        $colour = CatalogSetup::attribute('colour');
        $colour->offerChoice(Code::of('red'), Labels::of([
            'en' => 'Red',
        ]));

        $colour->offerChoice(Code::of('red'), Labels::of([
            'en' => 'Red',
            'nl' => 'Rood',
        ]));

        self::assertCount(1, $colour->getChoices());
        self::assertSame('Rood', $colour->getChoices()[0]->getLabels()->in('nl'));
    }

    public function testChoicesFollowTheGivenOrder(): void
    {
        $size = CatalogSetup::attribute('size');
        foreach (['s', 'm', 'l'] as $code) {
            $size->offerChoice(Code::of($code), Labels::of([
                'en' => strtoupper($code),
            ]));
        }

        $size->orderChoices(['l', 's']);

        self::assertSame(['l', 's', 'm'], array_map(static fn (AttributeOption $choice): string => $choice->getCode(), $size->getChoices()));
    }

    public function testAnotherKindDropsTheChoices(): void
    {
        $colour = CatalogSetup::attribute('colour');
        $colour->offerChoice(Code::of('red'), Labels::of([
            'en' => 'Red',
        ]));

        $colour->changeType('text', AttributeSettings::none());

        self::assertSame([], $colour->getChoices());
    }

    public function testALabelInAtLeastOneLanguageIsRequired(): void
    {
        $this->expectException(CatalogRuleViolation::class);

        CatalogSetup::attribute('colour')->relabel(Labels::of([]), Labels::of([]));
    }
}
