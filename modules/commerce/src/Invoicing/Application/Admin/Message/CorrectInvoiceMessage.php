<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Message;

/**
 * @internal
 */
final readonly class CorrectInvoiceMessage
{
    /**
     * @param array<mixed> $addressee what was entered, by field
     */
    public function __construct(
        public string $submissionUuid,
        public array $addressee,
    ) {
    }
}
