<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Layout;

use Yiggle\Hive\Invoicing\Application\Admin\Layout\InvoiceLogoSourceInterface;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceBrand;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutViolation;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLogo;
use Yiggle\Hive\Shared\Application\Brand\BrandResolver;
use Yiggle\Hive\Shared\Application\File\PublicFilesInterface;
use Yiggle\Hive\Shared\Domain\Brand\BrandChannel;
use Yiggle\Hive\Shared\Domain\Brand\BrandContext;
use Yiggle\Hive\Shared\Domain\Brand\BrandLogo;

/**
 * The house style as the next published layout version keeps it. An invoice belongs to the shop, so no form's brand
 * takes part; a logo from another host is left out, as the PDF reads no remote file.
 *
 * @internal
 */
final readonly class InvoiceHouseStyle
{
    public function __construct(
        private BrandResolver $brands,
        private InvoiceLogoSourceInterface $logos,
        private PublicFilesInterface $files,
    ) {
    }

    /**
     * @throws InvalidInvoiceLayout
     */
    public function brand(): InvoiceBrand
    {
        return InvoiceBrand::of($this->brands->resolve(new BrandContext(BrandChannel::Invoice)));
    }

    /**
     * @throws InvalidInvoiceLayout
     */
    public function logo(): ?InvoiceLogo
    {
        $logo = $this->brands->resolve(new BrandContext(BrandChannel::Invoice))->logo;
        if (! $logo instanceof BrandLogo) {
            return null;
        }
        if ($logo->mediaId !== null) {
            return $this->logos->fromMedia($logo->mediaId);
        }
        if ($logo->path === null || ! str_starts_with($logo->path, '/')) {
            return null;
        }

        $bytes = $this->files->read($logo->path, InvoiceLogo::MAX_BYTES);

        return $bytes === null ? throw InvalidInvoiceLayout::at('brand.logo', InvoiceLayoutViolation::LOGO) : InvoiceLogo::fromBytes($bytes);
    }
}
