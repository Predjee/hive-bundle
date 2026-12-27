<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Invoice;

use Yiggle\Hive\Invoicing\Application\Layout\CurrentInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Invoice;
use Yiggle\Hive\Invoicing\Domain\Model\InvoiceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsSummaries;
use Yiggle\Hive\Ordering\Domain\Model\ShopSettings;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;

/**
 * Gives a new document its number, date and layout, from the seller's complete business details.
 *
 * @internal
 */
final readonly class InvoiceNumbering
{
    public function __construct(
        private InvoiceRepositoryInterface $invoices,
        private ShopSettingsRepositoryInterface $shopSettings,
        private CurrentInvoiceLayout $layout,
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    /**
     * Null while the business details are incomplete: a document without them may not be issued.
     */
    public function completeShop(): ?ShopSettings
    {
        $shop = $this->shopSettings->find();

        return $shop !== null && ShopSettingsSummaries::missingDetails($shop) === [] ? $shop : null;
    }

    /**
     * So no two documents ever carry the same number. The layout version is taken under the same lock, so two documents
     * issued at once never both add one.
     *
     * @param \Closure(InvoiceLayoutVersion, string, \DateTimeImmutable): InvoiceInterface $create
     */
    public function numbered(ShopSettings $shop, \Closure $create): InvoiceInterface
    {
        $at = $this->clock->now();
        $today = $this->clock->dayOf($at);
        $format = $shop->invoicing()->numberFormat();
        $year = $format->withYear ? (int) $today->format('Y') : 0;

        return $this->invoices->issueNumbered(Invoice::SERIES, $year, fn (int $sequence): InvoiceInterface => $create($this->layout->version(), $format->format($sequence, $today), $at));
    }
}
