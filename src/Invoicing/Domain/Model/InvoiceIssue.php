<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model;

use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;

/**
 * One issue of a document: its number, what it is issued for, when, in which layout, and
 * for a credit note the number of the invoice it corrects.
 *
 * @internal
 */
final readonly class InvoiceIssue
{
    public function __construct(
        public string $number,
        public string $key,
        public \DateTimeImmutable $at,
        public InvoiceLayoutVersion $layoutVersion,
        public ?string $creditedNumber = null,
    ) {
    }
}
