<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Plan;

use Yiggle\Hive\Ticket\Application\Offer\DayOptions;
use Yiggle\Hive\Ticket\Application\Offer\KindOptions;
use Yiggle\Hive\Ticket\Application\Offer\TimeOptions;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Model\TimeSlot;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\ProductTicketsRepositoryInterface;

/**
 * Reads the kinds and times somebody chose from the lists of an occasion, and the products that are tickets.
 *
 * @internal
 */
final readonly class ChosenTickets
{
    /**
     * The lists of products a form can offer; the value of a choice is the item.
     */
    private const string PRODUCTS = 'shop_products:';

    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private ProductTicketsRepositoryInterface $products,
    ) {
    }

    /**
     * @param array<string, array<string, string>> $choices labels by value, by source
     *
     * @return list<Kind>
     */
    public function kinds(array $choices): array
    {
        $kinds = array_filter(array_map($this->occasions->kind(...), self::values($choices, KindOptions::KEY . ':')), static fn (?Kind $kind): bool => $kind !== null);

        return [...array_values($kinds), ...array_values($this->products->kindsOf(self::values($choices, self::PRODUCTS)))];
    }

    /**
     * @param array<string, array<string, string>> $choices
     */
    public function time(Occasion $occasion, array $choices): ?TimeSlot
    {
        $slot = array_first(self::values($choices, TimeOptions::KEY . ':' . $occasion->getId()));

        return $slot === null ? null : $this->occasions->slot($slot);
    }

    /**
     * What limits places, once per choice.
     *
     * @param array<string, array<string, string>> $choices
     *
     * @return list<string> ids of kinds and times
     */
    public static function limited(array $choices): array
    {
        return [...self::values($choices, KindOptions::KEY . ':'), ...self::values($choices, TimeOptions::KEY . ':')];
    }

    /**
     * What else was chosen, which only says something about the ticket.
     *
     * @param array<string, array<string, string>> $choices
     *
     * @return list<string>
     */
    public static function otherLabels(array $choices): array
    {
        $labels = [];
        foreach ($choices as $source => $chosen) {
            if (! array_any([KindOptions::KEY, TimeOptions::KEY, DayOptions::KEY], static fn (string $own): bool => str_starts_with($source, $own . ':'))) {
                $labels = [...$labels, ...array_values($chosen)];
            }
        }

        return $labels;
    }

    /**
     * @param array<string, array<string, string>> $choices
     *
     * @return list<string>
     */
    private static function values(array $choices, string $prefix): array
    {
        $values = [];
        foreach ($choices as $source => $chosen) {
            if (str_starts_with($source, $prefix)) {
                $values = [...$values, ...array_map(strval(...), array_keys($chosen))];
            }
        }

        return $values;
    }
}
