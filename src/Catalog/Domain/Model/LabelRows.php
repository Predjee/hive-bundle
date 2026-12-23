<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Domain\Model;

use Doctrine\Common\Collections\Collection;

/**
 * Brings an entity's label rows in line with new labels: a locale left out goes, the others are rewritten or added.
 *
 * @internal
 */
final class LabelRows
{
    private function __construct()
    {
    }

    /**
     * @template T of LabelRow
     *
     * @param Collection<int, T>                         $rows
     * @param \Closure(string $labels, string $label): T $create
     */
    public static function sync(Collection $rows, Labels $labels, \Closure $create): void
    {
        foreach ($rows->toArray() as $row) {
            $label = $labels->in($row->getLocale());
            if ($label === null) {
                $rows->removeElement($row);
                continue;
            }
            $row->rewrite($label);
        }

        $present = array_map(static fn (LabelRow $row): string => $row->getLocale(), $rows->toArray());
        foreach ($labels->all() as $locale => $label) {
            if (! \in_array($locale, $present, true)) {
                $rows->add($create($locale, $label));
            }
        }
    }

    /**
     * @param iterable<LabelRow> $rows
     */
    public static function labels(iterable $rows): Labels
    {
        $texts = [];
        foreach ($rows as $row) {
            $texts[$row->getLocale()] = $row->getLabel();
        }

        return Labels::of($texts);
    }
}
