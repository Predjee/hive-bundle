<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application\Admin;

use Yiggle\Hive\Discount\Domain\Model\DiscountStanding;

/**
 * The view chips over the discount list, each a count of what it holds; the request names one as `?chip=`.
 *
 * @internal
 */
enum DiscountListView: string
{
    case All = 'all';
    case Usable = 'usable';
    case Scheduled = 'scheduled';
    case Ended = 'ended';
    case Off = 'off';

    public static function fromQuery(string $chip): self
    {
        return self::tryFrom($chip) ?? self::All;
    }

    public function label(): string
    {
        return 'yiggle_hive.commerce.discount_codes.chip.' . $this->value;
    }

    public function standing(): ?DiscountStanding
    {
        return $this === self::All ? null : DiscountStanding::from($this->value);
    }
}
