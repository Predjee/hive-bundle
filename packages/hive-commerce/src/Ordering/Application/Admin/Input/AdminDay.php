<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Input;

/**
 * A day as the money dialogs send it; the input's constraints already checked it is a real calendar day.
 *
 * @internal
 */
final class AdminDay
{
    public const string FORMAT = 'Y-m-d';

    public static function of(string $day): \DateTimeImmutable
    {
        return \DateTimeImmutable::createFromFormat('!' . self::FORMAT, $day) ?: throw new \InvalidArgumentException(\sprintf('"%s" is not a day.', $day));
    }
}
