<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Domain\Model\Layout;

/**
 * @internal
 */
enum InvoiceBlockSettingKind
{
    case Choice;
    case Switch;

    /**
     * Plain text or one text per locale.
     */
    case Text;
}
