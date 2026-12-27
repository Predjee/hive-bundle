<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Infrastructure\Symfony;

use Yiggle\Hive\Shop\Application\Stock\StockAlertMailerInterface;
use Yiggle\Hive\Shop\Domain\Model\StockAlert;

/**
 * @internal
 */
final readonly class StockAlertMailer implements StockAlertMailerInterface
{
    public function __construct(
        private CustomerMailer $mailer,
    ) {
    }

    #[\Override]
    public function mail(StockAlert $alert, string $name, string $url): void
    {
        $this->mailer->send(new CustomerMail(new CustomerAddress($alert->getEmail(), $alert->getSite(), $alert->getLocale()), 'back_in_stock', 'yiggle_hive.shop.stock_alert.mail.subject', [
            '{name}' => $name,
        ], [
            'name' => $name,
            'url' => $url,
        ]));
    }
}
