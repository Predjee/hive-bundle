<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

/**
 * @internal
 */
interface QrCodeInterface
{
    /**
     * @return non-empty-list<list<bool>> the dark squares, by row, without a margin
     */
    public function squares(string $text): array;
}
