<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Set;

/**
 * What is in a set, for people.
 *
 * @api
 *
 * @use-only
 */
interface SetContentsInterface
{
    /**
     * What a customer reads: "2 × Mug · Blue".
     *
     * @param list<string> $itemIds
     *
     * @return array<string, list<SetContent>> by set
     */
    public function contents(array $itemIds, string $locale): array;
}
