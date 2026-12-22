<?php

declare(strict_types=1);

namespace Yiggle\Hive\Invoicing\Application\Admin\Help;

use Yiggle\Hive\Invoicing\Application\Admin\InvoicingAdminKeys;
use Yiggle\Hive\Invoicing\Application\Layout\InvoiceHouseStyle;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvalidInvoiceLayout;
use Yiggle\Hive\Invoicing\Domain\Model\Layout\InvoiceLayoutVersion;
use Yiggle\Hive\Invoicing\Domain\Repository\InvoiceLayoutRepositoryInterface;
use Yiggle\Hive\Ordering\Application\Admin\Help\ShopHelpFacts;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Brand\BrandAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFact;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpFactsProviderInterface;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpLink;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpSubject;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpTopic;
use Yiggle\Hive\Shared\Application\Admin\Help\HelpView;

/**
 * The look the next invoice takes, the version in use, and the seller details it prints.
 *
 * @internal
 */
final readonly class InvoicingHelpFacts implements HelpFactsProviderInterface
{
    private const string KEY = 'yiggle_hive.help.facts.invoicing.';

    public function __construct(
        private InvoiceHouseStyle $houseStyle,
        private InvoiceLayoutRepositoryInterface $layouts,
        private ShopHelpFacts $shop,
    ) {
    }

    #[\Override]
    public function views(): array
    {
        return [
            new HelpView(InvoicingAdminKeys::LAYOUT_VIEW, OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, [HelpTopic::Style]),
            new HelpView(InvoicingAdminKeys::LIST_VIEW, InvoicingAdminKeys::SECURITY_CONTEXT),
        ];
    }

    #[\Override]
    public function facts(string $view, HelpSubject $subject): array
    {
        if ($view === InvoicingAdminKeys::LAYOUT_VIEW) {
            return [$this->nextLook(), $this->versionInUse(), $this->shop->sellerDetails()];
        }

        $version = $this->versionInUse();

        return [$this->nextLook(), $version->key !== self::KEY . 'version' ? $version : $version->withLink(new HelpLink(InvoicingAdminKeys::LAYOUT_VIEW, OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT, 'yiggle_hive.help.open.invoice_layout'))];
    }

    private function nextLook(): HelpFact
    {
        $houseStyle = new HelpLink(BrandAdminKeys::VIEW, BrandAdminKeys::SECURITY_CONTEXT, 'yiggle_hive.brand.house_style.open');
        try {
            $brand = $this->houseStyle->brand();
        } catch (InvalidInvoiceLayout) {
            return HelpFact::of(self::KEY . 'house_style_unusable')->withLink($houseStyle);
        }

        return HelpFact::of(self::KEY . 'next_look', [
            'color' => $brand->accent,
            'font' => $brand->body->family,
        ])->withSwatch($brand->accent)->withLink($houseStyle);
    }

    private function versionInUse(): HelpFact
    {
        $version = $this->layouts->findDefault()?->getCurrentVersion();
        if (! $version instanceof InvoiceLayoutVersion) {
            return HelpFact::of(self::KEY . 'no_version');
        }

        return HelpFact::of(self::KEY . 'version', [
            'number' => $version->getNumber(),
            'date' => $version->getCreatedAt()->getTimestamp() * 1000,
        ]);
    }
}
