<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Market;

/**
 * How the shop is set up to sell, for the rules of a market.
 *
 * @api
 */
final readonly class SellingFacts
{
    /**
     * @param list<string> $countries        it sells to, ISO 3166-1 alpha-2
     * @param bool         $toConsumers      false for a shop that sells to businesses only
     * @param list<string> $withdrawFrom     those of the countries whose customers can withdraw online
     * @param bool         $mailsDocuments   whether the confirmation of every checkout carries a file, such as the terms
     * @param int          $lowestPriceDays  days a reduction looks back for the lowest price; 0 for none
     */
    public function __construct(
        public array $countries,
        public bool $toConsumers,
        public array $withdrawFrom,
        public bool $mailsDocuments,
        public int $lowestPriceDays,
    ) {
    }
}
