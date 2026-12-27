<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Input;

/**
 * The layout the editor saves; the model checks the definition itself.
 *
 * @internal
 */
final readonly class InvoiceLayoutInput
{
    /**
     * @param array<mixed> $definition
     */
    public function __construct(
        public array $definition = [],
    ) {
    }
}
