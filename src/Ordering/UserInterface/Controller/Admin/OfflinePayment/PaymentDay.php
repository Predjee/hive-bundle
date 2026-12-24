<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\OfflinePayment;

/**
 * A day as the dialog sends and shows it.
 *
 * @internal
 */
final class PaymentDay
{
    public const string FORMAT = 'Y-m-d';

    /**
     * Null for anything but a real calendar day, so "2027-02-30" is refused.
     *
     * @param array<mixed> $payload
     */
    public static function from(array $payload, string $key): ?\DateTimeImmutable
    {
        $raw = $payload[$key] ?? null;
        $day = \is_string($raw) ? \DateTimeImmutable::createFromFormat('!' . self::FORMAT, $raw) : false;

        return $day === false || $day->format(self::FORMAT) !== $raw ? null : $day;
    }
}
