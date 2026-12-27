<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Infrastructure\AttributeType;

use Yiggle\Hive\Catalog\Domain\AttributeType\AbstractAttributeType;
use Yiggle\Hive\Catalog\Domain\AttributeType\AsAttributeType;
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
 * @internal
 */
#[AsAttributeType(self::KEY)]
final class DateType extends AbstractAttributeType
{
    public const string KEY = 'date';

    private const string FORMAT = 'Y-m-d';

    #[\Override]
    public function valueParts(AttributeSettings $settings): array
    {
        return [ValuePart::single(StorageKind::Date)];
    }

    #[\Override]
    public function normaliseSettings(array $input): AttributeSettings
    {
        $earliest = $this->date($input['earliest'] ?? null);
        $latest = $this->date($input['latest'] ?? null);
        if ($earliest !== null && $latest !== null && $earliest > $latest) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.min_above_max');
        }

        return AttributeSettings::of([
            'earliest' => $earliest?->format(self::FORMAT),
            'latest' => $latest?->format(self::FORMAT),
        ]);
    }

    #[\Override]
    public function denormalise(mixed $input, AttributeSettings $settings): AttributeValue
    {
        $date = $this->date($input);
        if ($date === null) {
            return AttributeValue::empty();
        }
        $this->checkBounds($date->format(self::FORMAT), $settings);

        return AttributeValue::of(StoredValue::date($date));
    }

    #[\Override]
    public function normalise(AttributeValue $value, AttributeSettings $settings): ?string
    {
        return $value->first()?->asDate()->format(self::FORMAT);
    }

    #[\Override]
    public function filterKind(AttributeSettings $settings): FilterKind
    {
        return FilterKind::Range;
    }

    #[\Override]
    public function sortable(): bool
    {
        return true;
    }

    #[\Override]
    public function settingsProperties(): array
    {
        return [
            SettingsProperties::date('earliest', 'yiggle_hive.catalog.setting.earliest'),
            SettingsProperties::date('latest', 'yiggle_hive.catalog.setting.latest'),
        ];
    }

    #[\Override]
    public function valueProperty(AttributeSettings $settings): array
    {
        return [
            'type' => 'date',
        ];
    }

    #[\Override]
    public function labelKey(): string
    {
        return 'yiggle_hive.catalog.type.date';
    }

    #[\Override]
    public function icon(): string
    {
        return 'su-calendar';
    }

    #[\Override]
    public function present(AttributeValue $value, PresentationContext $context): PresentedValue
    {
        $date = $value->first()?->asDate();
        if ($date === null) {
            return PresentedValue::none();
        }
        $formatter = new \IntlDateFormatter($context->locale, \IntlDateFormatter::LONG, \IntlDateFormatter::NONE, 'UTC');

        return new PresentedValue((string) $formatter->format($date), $date->format(self::FORMAT));
    }

    private function checkBounds(string $date, AttributeSettings $settings): void
    {
        $earliest = $settings->string('earliest');
        $latest = $settings->string('latest');
        if (($earliest !== '' && $date < $earliest) || ($latest !== '' && $date > $latest)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.out_of_bounds', [
                '{min}' => $earliest ?: '…',
                '{max}' => $latest ?: '…',
            ]);
        }
    }

    private function date(mixed $input): ?\DateTimeImmutable
    {
        if ($input === null || $input === '') {
            return null;
        }
        $date = \is_string($input) ? \DateTimeImmutable::createFromFormat('!' . self::FORMAT, substr($input, 0, 10), new \DateTimeZone('UTC')) : false;
        if ($date === false || $date->format(self::FORMAT) !== substr((string) $input, 0, 10)) {
            throw InvalidAttributeInput::because('yiggle_hive.catalog.error.not_a_date');
        }

        return $date;
    }
}
