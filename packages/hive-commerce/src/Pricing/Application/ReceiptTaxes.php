<?php

declare(strict_types=1);

namespace Yiggle\Hive\Pricing\Application;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Tax\Application\CustomerTaxProfileReader;
use Yiggle\Hive\Tax\Application\FormSales;
use Yiggle\Hive\Tax\Application\Regime\TaxQuoter;
use Yiggle\Hive\Tax\Application\Sales;
use Yiggle\Hive\Tax\Domain\Model\CustomerTaxProfile;
use Yiggle\Hive\Tax\Domain\Model\TaxAddress;

/**
 * The VAT on a receipt, decided for the customer the answers describe. The customer is only read when a line needs
 * it.
 *
 * @internal
 */
final readonly class ReceiptTaxes
{
    private CustomerTaxProfileReader $customers;

    public function __construct(
        private TaxQuoter $taxes = new TaxQuoter(),
        ?CustomerTaxProfileReader $customers = null,
        private ?FormSales $sales = null,
    ) {
        $this->customers = $customers ?? new CustomerTaxProfileReader($this->taxes);
    }

    /**
     * @param array<string, mixed> $visibleAnswers
     */
    public function price(PendingReceipt $pending, FormInterface $form, array $visibleAnswers): ReceiptLines
    {
        return $pending->price(
            $this->taxes,
            fn (): CustomerTaxProfile => $this->customers->read($form, $this->sales($form), $visibleAnswers),
            fn (): ?TaxAddress => $this->customers->delivery($form, $this->sales($form), $visibleAnswers),
        );
    }

    private function sales(FormInterface $form): Sales
    {
        return $this->sales?->of($form) ?? new Sales();
    }
}
