<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * Carries every violation at once, so the editor can show each reason next to its field.
 *
 * @internal
 */
final class InvalidInvoiceLayout extends \DomainException
{
    /**
     * @param non-empty-list<InvoiceLayoutViolation> $violations
     */
    public function __construct(
        public readonly array $violations,
    ) {
        parent::__construct(implode(', ', array_map(
            static fn (InvoiceLayoutViolation $violation): string => $violation->path . ': ' . $violation->message,
            $violations,
        )));
    }

    public static function at(string $path, string $message): self
    {
        return new self([new InvoiceLayoutViolation($path, $message)]);
    }
}
