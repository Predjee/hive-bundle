<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Admin\Message;

/**
 * Sold by mistake: its tickets let nobody in.
 *
 * @internal
 */
final readonly class TakeBackSale
{
    public function __construct(
        public string $saleId,
    ) {
    }
}
