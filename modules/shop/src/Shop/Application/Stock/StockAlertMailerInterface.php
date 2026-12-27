<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Yiggle\Hive\Shop\Domain\Model\StockAlert;

/**
 * @internal
 */
interface StockAlertMailerInterface
{
    /**
     * @param string $name of the item, in the language of the alert
     * @param string $url  its page
     */
    public function mail(StockAlert $alert, string $name, string $url): void;
}
