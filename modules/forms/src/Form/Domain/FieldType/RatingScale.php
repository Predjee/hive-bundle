<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\FieldType;

use Yiggle\Hive\Form\Domain\Model\FieldConfig;

/**
 * @internal
 */
enum RatingScale: string
{
    public const string SETTING = 'scale';

    case Stars = 'stars';
    case Five = 'five';
    case Ten = 'ten';
    /**
     * How likely somebody is to recommend you.
     */
    case Recommend = 'recommend';

    /**
     * @param array<mixed> $config
     */
    public static function of(array $config): self
    {
        return self::tryFrom(FieldConfig::of($config)->nullableString(self::SETTING) ?? '') ?? self::Stars;
    }

    /**
     * @return non-empty-list<int> from low to high
     */
    public function values(): array
    {
        return match ($this) {
            self::Stars, self::Five => range(1, 5),
            self::Ten => range(1, 10),
            self::Recommend => range(0, 10),
        };
    }
}
