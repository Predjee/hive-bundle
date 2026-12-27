<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Form\Domain\FieldType\FieldRole;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Repository\ShopSettingsRepositoryInterface;
use Yiggle\Hive\Tax\Application\FormSales;
use Yiggle\Hive\Tax\Application\Regime\TaxQuoter;

/**
 * The details a form must ask so the right VAT is charged: a VAT number where a business pays differently, and the
 * country where the form sells abroad. None for a shop that charges no VAT.
 *
 * @internal
 */
final readonly class MissingFieldRoles
{
    public function __construct(
        private TaxQuoter $taxes,
        private FormSales $sales,
        private ShopSettingsRepositoryInterface $shopSettings,
    ) {
    }

    /**
     * @return list<FieldRole>
     */
    public function of(FormInterface $form): array
    {
        if (! ($this->shopSettings->find()?->tax()->chargesTax() ?? true)) {
            return [];
        }
        $sales = $this->sales->of($form);
        $needed = [];
        if ($sales->buyers->includesBusinesses() && $this->taxes->taxIdChangesTax($sales->kinds)) {
            $needed[] = FieldRole::TaxId;
        }
        if ($sales->isAbroad()) {
            $needed[] = FieldRole::BillingCountry;
        }

        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $role = FieldRole::fromConfig($stepField->getField()->getConfig()['role'] ?? null);
                $needed = array_values(array_filter($needed, static fn (FieldRole $missing): bool => $missing !== $role));
            }
        }

        return $needed;
    }
}
