<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * A channel could not look the buyer up or send the e-invoice. A temporary failure is tried again; a permanent one, such
 * as a document the network refuses, is not. The message is technical and only shown to technical roles.
 *
 * @api
 */
final class EInvoiceDeliveryFailed extends \RuntimeException
{
    private function __construct(
        string $message,
        private readonly bool $temporary,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function temporarily(string $message, ?\Throwable $previous = null): self
    {
        return new self($message, true, $previous);
    }

    public static function permanently(string $message, ?\Throwable $previous = null): self
    {
        return new self($message, false, $previous);
    }

    public function isTemporary(): bool
    {
        return $this->temporary;
    }
}
