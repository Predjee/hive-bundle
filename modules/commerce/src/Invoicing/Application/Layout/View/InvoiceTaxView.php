<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout\View;

/**
 * How the invoice names its tax and which notes about it apply. A price is exempt only from a seller that charges tax.
 *
 * @api
 */
final readonly class InvoiceTaxView
{
    /**
     * @param string $name           "VAT", for a column heading
     * @param string $nameInSentence "VAT" as it reads inside a sentence
     * @param string $numberLabel    "VAT number"
     */
    public function __construct(
        public bool $charged,
        public bool $reverseCharged,
        public bool $exempt,
        public string $name,
        public string $nameInSentence,
        public string $numberLabel,
    ) {
    }
}
