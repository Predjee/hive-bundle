<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Unit\Shared\Application\Admin\Brand;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Yiggle\Hive\Shared\Application\Admin\Brand\HouseStyleFields;
use Yiggle\Hive\Shared\Application\Admin\Brand\InvalidHouseStyle;
use Yiggle\Hive\Shared\Application\Brand\ConfiguredBrand;
use Yiggle\Hive\Shared\Domain\Brand\BrandColorRole;
use Yiggle\Hive\Shared\Domain\Brand\BrandFont;
use Yiggle\Hive\Shared\Domain\Brand\BrandRadius;
use Yiggle\Hive\Shared\Domain\Brand\HouseStyle;

final class HouseStyleFieldsTest extends TestCase
{
    public function testFieldsAreNamedAfterTheRoleAndTheRadius(): void
    {
        self::assertSame('onPrimaryColor', HouseStyleFields::colorField(BrandColorRole::OnPrimary));
        self::assertSame('smallRadius', HouseStyleFields::radiusField(BrandRadius::Small));
    }

    public function testEmptyFieldsSetNothingAndWhatWasSetReadsBack(): void
    {
        $fields = $this->fields();
        $houseStyle = new HouseStyle();
        $houseStyle->restyle($fields->overrides([
            'primaryColor' => '#0F766E',
            'textColor' => '',
            'bodyFont' => BrandFont::CLASSIC,
            'headingFont' => null,
            'mediumRadius' => 0,
            'logo' => [
                'id' => 7,
            ],
        ]));

        $values = $fields->read($houseStyle);

        self::assertSame('#0f766e', $values['primaryColor']);
        self::assertNull($values['textColor']);
        self::assertSame(BrandFont::CLASSIC, $values['bodyFont']);
        self::assertNull($values['headingFont']);
        self::assertSame(0, $values['mediumRadius']);
        self::assertNull($values['largeRadius']);
        self::assertSame([
            'id' => 7,
        ], $values['logo']);
    }

    /**
     * @return iterable<string, array{array<string, mixed>, string}>
     */
    public static function wrongValues(): iterable
    {
        yield 'not a colour' => [[
            'dangerColor' => 'red',
        ], 'dangerColor'];
        yield 'a colour that is no text' => [[
            'dangerColor' => 12,
        ], 'dangerColor'];
        yield 'a radius too round' => [[
            'largeRadius' => 41,
        ], 'largeRadius'];
        yield 'a radius below zero' => [[
            'smallRadius' => -1,
        ], 'smallRadius'];
        yield 'a radius that is no number' => [[
            'smallRadius' => '4',
        ], 'smallRadius'];
        yield 'a font not on offer' => [[
            'bodyFont' => 'comic',
        ], 'bodyFont'];
        yield 'link text too light to read' => [[
            'primaryTextColor' => '#fde68a',
        ], 'primaryTextColor'];
    }

    /**
     * @param array<string, mixed> $payload
     */
    #[DataProvider('wrongValues')]
    public function testAWrongValueNamesItsField(array $payload, string $field): void
    {
        try {
            $this->fields()->overrides($payload);
            self::fail('A wrong value must be refused.');
        } catch (InvalidHouseStyle $exception) {
            self::assertSame($field, $exception->property);
        }
    }

    private function fields(): HouseStyleFields
    {
        return new HouseStyleFields(new ConfiguredBrand([
            'colors' => [],
            'fonts' => [],
            'typography' => [
                'body' => null,
                'heading' => null,
            ],
            'radii' => [],
            'logo' => [
                'path' => null,
                'alt' => '',
            ],
        ]));
    }
}
