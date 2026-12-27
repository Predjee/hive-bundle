<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin\ShopSettings;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Yiggle\Hive\Ordering\Application\Admin\Shop\ShopSettingsDataMapper;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Ordering\Domain\Shop\BankAccount;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsStoreInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Tax\Application\Regime\TaxQuoter;

/**
 * What the shop settings screen needs to know beyond the settings themselves: whether invoices are on and used,
 * the tax regime, and what the forms sell, so it asks only the questions that apply.
 *
 * @internal
 */
final readonly class ShopSettingsFacts
{
    public function __construct(
        private FormPaymentSettingsStoreInterface $paymentSettings,
        private TaxQuoter $taxes,
        private SiteClock $clock,
        #[Autowire(param: 'yiggle_hive.commerce.invoices.enabled')]
        private bool $invoices,
        private ?OrderDocumentsInterface $documents = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'invoicesEnabled' => $this->invoices,
            'invoicesInUse' => $this->invoices && $this->documents?->anyFormSendsInvoices() === true,
            'nextInvoice' => [
                'perYear' => $this->documents?->nextInvoiceSequence((int) $this->clock->today()->format('Y')) ?? 1,
                'always' => $this->documents?->nextInvoiceSequence(null) ?? 1,
            ],
            'taxRegime' => $this->taxes->regimeAlias(),
            ShopSettingsDataMapper::FORMS_SELL_ABROAD => $this->paymentSettings->anyHasOwnCustomersAbroad(),
            ShopSettingsDataMapper::FORMS_SELL_TO_BUSINESSES => $this->paymentSettings->anyHasOwnBusinessBuyers(),
            ShopSettingsDataMapper::REGION_COUNTRIES => $this->taxes->countriesTaxedPerRegion(),
            ShopSettingsDataMapper::SEPA_COUNTRIES => BankAccount::SEPA_COUNTRIES,
        ];
    }
}
