<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceTextLocalesInterface;

final class FixedInvoiceTextLocales implements InvoiceTextLocalesInterface
{
    #[\Override]
    public function locales(): array
    {
        return ['en', 'nl'];
    }
}
