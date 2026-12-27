<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockCatalogInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutDefinition;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;

/**
 * The layout version a new invoice is issued with. It carries the house style as it is when the invoice is issued, so
 * a change of the house style, the configuration or a host's provider reaches the next invoice without the editor
 * saving the layout again. A house style that cannot go on an invoice keeps the version it had.
 *
 * @internal
 */
final readonly class CurrentInvoiceLayout
{
    public const string STANDARD_NAME = 'Standard';

    public function __construct(
        private InvoiceLayoutRepositoryInterface $layouts,
        private InvoiceBlockCatalogInterface $blocks,
        private InvoiceHouseStyle $houseStyle,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    /**
     * Call it inside the transaction that numbers the invoice, so two invoices never both add the next version.
     */
    public function version(): InvoiceLayoutVersion
    {
        $layout = $this->layout();
        $current = $layout->getCurrentVersion();
        $definition = $current?->definition() ?? StandardInvoiceLayout::definition();

        try {
            return $layout->saveVersion($definition, $this->houseStyle->logo(), $this->houseStyle->brand(), $this->blocks, null, $this->clock->now());
        } catch (InvalidInvoiceLayout) {
            return $current ?? $this->standard($layout, $definition);
        }
    }

    /**
     * The installation's layout, made on first use.
     */
    public function layout(): InvoiceLayout
    {
        $layout = $this->layouts->findDefault();
        if (! $layout instanceof InvoiceLayout) {
            $layout = new InvoiceLayout(self::STANDARD_NAME, $this->clock->now());
            $this->layouts->add($layout);
        }

        return $layout;
    }

    private function standard(InvoiceLayout $layout, InvoiceLayoutDefinition $definition): InvoiceLayoutVersion
    {
        return $layout->saveVersion($definition, null, StandardInvoiceLayout::brand(), $this->blocks, null, $this->clock->now());
    }
}
