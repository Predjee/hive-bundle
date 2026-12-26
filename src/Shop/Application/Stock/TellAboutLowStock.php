<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Stock;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Event\StockRanLowEvent;

/**
 * Mails the shop, at the address that also hears about its invoices. A mail that cannot be sent never stops the order.
 *
 * @internal
 */
final readonly class TellAboutLowStock
{
    public function __construct(
        private LowStockMailerInterface $mailer,
        private ShopSettingsRepositoryInterface $settings,
        private FormLocaleInterface $locale,
        private LoggerInterface $logger,
    ) {
    }

    #[AsEventListener]
    public function ranLow(StockRanLowEvent $event): void
    {
        $to = $this->settings->find()?->invoicing()->invoiceEmail() ?? '';
        if ($to === '') {
            return;
        }

        try {
            $this->mailer->mail($to, $event->items, $this->locale->of($event->order->getSubmission()->getForm()));
        } catch (\Throwable $exception) {
            $this->logger->error('The mail about low stock could not be sent.', [
                'exception' => $exception,
            ]);
        }
    }
}
