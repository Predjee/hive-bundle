<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Admin\Promotion;

use Yiggle\Hive\Shop\Application\Admin\Agreement\CoveringInput;

/**
 * A promotion, its name in the locale being edited; what is left out stays as it is.
 *
 * @internal
 */
final class PromotionInput extends CoveringInput
{
    public ?string $name = null;

    public int|string|null $every = null;

    public int|string|float|null $percent = null;

    /**
     * An empty text for no beginning; null keeps what it is.
     */
    public ?string $startsAt = null;

    public ?string $endsAt = null;

    public ?bool $active = null;
}
