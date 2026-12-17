<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Invoicing;

use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLayoutAuthorsInterface;

final class FixedInvoiceLayoutAuthors implements InvoiceLayoutAuthorsInterface
{
    public const int EDITOR = 7;

    public const string EDITOR_NAME = 'Erin Editor';

    #[\Override]
    public function namesOf(array $userIds): array
    {
        return \in_array(self::EDITOR, $userIds, true) ? [
            self::EDITOR => self::EDITOR_NAME,
        ] : [];
    }
}
