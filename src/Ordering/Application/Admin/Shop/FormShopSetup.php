<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Shop;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Application\Order\OrderDocumentsInterface;
use Yiggle\Hive\Payment\Application\FormCharges;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Tax\Application\FormSales;
use Yiggle\Hive\Tax\Application\FormTaxCategories;

/**
 * The shop setup issues that matter to one form: none for a form that costs nothing.
 *
 * @internal
 */
final readonly class FormShopSetup
{
    public function __construct(
        private ShopSetupCheck $check,
        private FormTaxCategories $taxCategories,
        private FormSales $sales,
        private FormCharges $charges,
        private FormPaymentSettingsRepositoryInterface $paymentSettings,
        private ?OrderDocumentsInterface $documents = null,
    ) {
    }

    /**
     * @return list<ShopSetupIssue>
     */
    public function issues(FormInterface $form): array
    {
        if (! $this->charges->costsMoney($form)) {
            return [];
        }

        return $this->check->issues(
            $this->paymentSettings->settingsFor($form),
            $this->sales->of($form),
            $this->taxCategories->of($form),
            $this->documents?->sendsInvoices($form) === true,
        );
    }
}
