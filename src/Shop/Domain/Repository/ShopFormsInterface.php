<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain\Repository;

/**
 * The forms of the shop that are online, by their kind.
 *
 * @internal
 */
interface ShopFormsInterface
{
    /**
     * The form for a visitor in this language: one in it, else any; null while none is online.
     */
    public function idFor(string $kind, string $locale): ?string;

    /**
     * @return array<string, array{title: string, locale: ?string, currency: ?string}> by form id, oldest first
     */
    public function online(string $kind): array;
}
