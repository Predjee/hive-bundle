<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsksNumberInterface;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeSettings;
use Yiggle\Hive\Catalog\Domain\AttributeType\AttributeValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\FilterKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\InvalidAttributeInput;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentationContext;
use Yiggle\Hive\Catalog\Domain\AttributeType\PresentedValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\StorageKind;
use Yiggle\Hive\Catalog\Domain\AttributeType\StoredValue;
use Yiggle\Hive\Catalog\Domain\AttributeType\ValuePart;

/**
 * From – to, such as an age of 4 – 8 or a temperature; either end may stay open.
 *
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class RangeType extends AbstractAttributeType implements AsksNumberInterface
{
    public const string KEY = 'range';

    public const string FROM = 'from';

    public const string TO = 'to';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::named(self::FROM, StorageKind::Integer), ValuePart::named(self::TO, StorageKind::Integer)];
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        $scale = (int) SettingsInput::of($input)->int('scale', 0, 6, 0);

        return AttributeSettings::of(NumberBounds::settings($input, $scale) + [
            'scale' => $scale,
            'suffix' => SettingsInput::of($input)->string('suffix', 20),
            NumberText::PLAIN => SettingsInput::of($input)->bool(NumberText::PLAIN),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $input = \is_array($input) ? $input : [];
        $from = $this->end($input[self::FROM] ?? null, $settings);
        $to = $this->end($input[self::TO] ?? null, $settings);
        if ($from !== null && $to !== null && $from > $to) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.from_above_to');
        }

        return AttributeValue::parts([
            self::FROM => $from === null ? null : StoredValue::integer($from),
            self::TO => $to === null ? null : StoredValue::integer($to),
        ]);
    }

    /**
     * @return array{from: ?string, to: ?string}|null
     */
    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?array
    {
        if ($value->isEmpty()) {
            return null;
        }
        $scale = self::scale($settings);
        $from = $value->first(self::FROM)?->asInteger();
        $to = $value->first(self::TO)?->asInteger();

        return [
            self::FROM => $from === null ? null : Decimal::text($from, $scale),
            self::TO => $to === null ? null : Decimal::text($to, $scale),
        ];
    }

    #[\Override]
    public function fixedSettings(): array
    {
        return ['scale'];
    }

    #[\Override]
    public function filterKind(AttributeSettings $settings): FilterKind
    {
        return FilterKind::Range;
    }

    #[\Override]
    public function asksNumber(AttributeSettings $settings): bool
    {
        return self::scale($settings) === 0;
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [SettingsProperties::number('scale', 'yiggle_hive.catalog.setting.scale'), ...NumberBounds::properties(), NumberText::plainProperty()];
    }

    /**
     * Two number fields, `from` and `to`, side by side.
     */
    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'parts' => [
                self::FROM => [
                    'type' => 'number',
                    'title' => 'yiggle_hive.catalog.range.from',
                ],
                self::TO => [
                    'type' => 'number',
                    'title' => 'yiggle_hive.catalog.range.to',
                ],
            ],
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.range';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $raw = $this->normalise($value, $context->settings);
        if ($raw === null) {
            return PresentedValue::none();
        }
        $scale = self::scale($context->settings);
        $from = $value->first(self::FROM)?->asInteger();
        $to = $value->first(self::TO)?->asInteger();
        $text = match (true) {
            $from !== null && $to !== null => NumberText::in($context, $from, $scale, false) . ' – ' . NumberText::in($context, $to, $scale),
            $from !== null => '≥ ' . NumberText::in($context, $from, $scale),
            default => '≤ ' . NumberText::in($context, (int) $to, $scale),
        };

        return new PresentedValue($text, $raw);
    }

    private function end(mixed $input, AttributeSettings $settings): ?int
    {
        if ($input === null || $input === '') {
            return null;
        }

        return NumberBounds::check(Decimal::scaled($input, self::scale($settings)), $settings, self::scale($settings));
    }

    private static function scale(AttributeSettings $settings): int
    {
        return $settings->int('scale') ?? 0;
    }
}
