<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\Domain\Brand;

/**
 * A corner radius of the brand. The value is the configuration key.
 *
 * @api
 */
enum BrandRadius: string
{
    case Small = 'small';
    case Medium = 'medium';
    case Large = 'large';

    public const int MAX_PIXELS = 40;

    public function cssProperty(): string
    {
        return '--hive-radius-' . $this->suffix();
    }

    public function mailToken(): string
    {
        return 'radius_' . $this->suffix();
    }

    private function suffix(): string
    {
        return match ($this) {
            self::Small => 'sm',
            self::Medium => 'md',
            self::Large => 'lg',
        };
    }
}
