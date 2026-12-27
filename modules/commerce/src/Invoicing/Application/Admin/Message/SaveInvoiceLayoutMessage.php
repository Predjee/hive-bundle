<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Message;

/**
 * @internal
 */
final readonly class SaveInvoiceLayoutMessage
{
    /**
     * @param array<mixed> $definition as the editor sends it; checked when the version is made
     */
    public function __construct(
        public array $definition,
        public ?int $savedBy,
    ) {
    }
}
