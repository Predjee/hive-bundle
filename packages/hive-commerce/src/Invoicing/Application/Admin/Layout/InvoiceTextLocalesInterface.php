<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Layout;

/**
 * @internal
 */
interface InvoiceTextLocalesInterface
{
    /**
     * The languages the editor types layout texts in, the default locale first.
     *
     * @return non-empty-list<string>
     */
    public function locales(): array;
}
