<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Input;

use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoicePreviewSource;

/**
 * A layout not saved yet, shown on a sample or a real invoice in the language the editor chose.
 *
 * @internal
 */
final readonly class InvoiceLayoutPreviewInput
{
    /**
     * @param array<mixed> $definition
     */
    public function __construct(
        public array $definition = [],
        public InvoicePreviewSource $source = InvoicePreviewSource::Sample,
        public ?string $locale = null,
    ) {
    }

    public function locale(string $editor): string
    {
        return $this->locale === null || $this->locale === '' ? $editor : $this->locale;
    }
}
