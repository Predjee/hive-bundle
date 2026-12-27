<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\EInvoice;

/**
 * An id within an ISO 6523 or Peppol EAS scheme: `0106:12345678`, `9944:NL123456789B01`.
 *
 * @api
 */
final readonly class EInvoiceIdentifier
{
    private function __construct(
        public string $scheme,
        public string $id,
    ) {
    }

    public static function of(string $scheme, string $id): self
    {
        if (preg_match('/^\d{4}$/D', $scheme) !== 1 || preg_match('/^[A-Za-z0-9][A-Za-z0-9.\-_]*$/D', $id) !== 1) {
            throw new \InvalidArgumentException('An identifier is a four-digit scheme and an id of letters, digits, ".", "-" or "_".');
        }

        return new self($scheme, $id);
    }

    /**
     * Null for anything that is not `scheme:id`.
     */
    public static function tryFrom(?string $value): ?self
    {
        $parts = explode(':', $value ?? '', 2);
        if (\count($parts) !== 2) {
            return null;
        }

        try {
            return self::of($parts[0], $parts[1]);
        } catch (\InvalidArgumentException) {
            return null;
        }
    }

    public function toString(): string
    {
        return $this->scheme . ':' . $this->id;
    }
}
