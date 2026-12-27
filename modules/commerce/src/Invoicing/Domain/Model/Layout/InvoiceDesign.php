<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * Everything that decides how an invoice looks: the blocks, the logo and the house style.
 *
 * @internal
 */
final readonly class InvoiceDesign
{
    public function __construct(
        public InvoiceLayoutDefinition $definition,
        public ?InvoiceLogo $logo,
        public InvoiceBrand $brand,
    ) {
    }

    /**
     * The same for designs that look the same.
     */
    public function hash(): string
    {
        $json = json_encode([$this->definition->toArray(), $this->brand->toArray()], \JSON_THROW_ON_ERROR | \JSON_UNESCAPED_UNICODE | \JSON_UNESCAPED_SLASHES);

        return hash('sha256', $json . "\0" . ($this->logo->bytes ?? ''));
    }
}
