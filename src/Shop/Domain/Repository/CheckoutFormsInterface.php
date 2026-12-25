<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

/**
 * The checkout forms that are online.
 *
 * @internal
 */
interface CheckoutFormsInterface
{
    /**
     * The form for a visitor in this language: one in it, else any; null while none is online.
     */
    public function idFor(string $locale): ?string;

    /**
     * @return array<string, array{title: string, locale: ?string, currency: ?string}> by form id, oldest first
     */
    public function online(): array;
}
