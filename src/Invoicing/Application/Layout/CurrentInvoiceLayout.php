<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBlockCatalogInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;

/**
 * The layout version a new invoice is issued with. A database that did not come through the 0.8 migration gets the
 * standard layout on its first invoice.
 *
 * @internal
 */
final readonly class CurrentInvoiceLayout
{
    public const string STANDARD_NAME = 'Standard';

    public function __construct(
        private InvoiceLayoutRepositoryInterface $layouts,
        private InvoiceBlockCatalogInterface $blocks,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    public function version(): InvoiceLayoutVersion
    {
        $layout = $this->layouts->findDefault();
        $version = $layout?->getCurrentVersion();
        if ($version instanceof InvoiceLayoutVersion) {
            return $version;
        }

        return $this->layout()->saveVersion(StandardInvoiceLayout::definition(), null, StandardInvoiceLayout::brand(), $this->blocks, null, $this->clock->now());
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
}
