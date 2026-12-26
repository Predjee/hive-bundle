<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;
use Yiggle\Hive\Tax\Application\CustomerTaxProfileReader;
use Yiggle\Hive\Tax\Application\FormSales;

/**
 * Paying by transfer gives the buyer credit, so only an identified business gets it, unless the form gives it to
 * everyone, and never for more than the form's limit; the choice is kept only where the form offers it.
 *
 * @internal
 */
final readonly class PaymentMethodProcessor implements SubmittedDataProcessorInterface
{
    public const string BUSINESSES_ONLY = 'yiggle_hive.commerce.payment_method.businesses_only';

    public const string OVER_LIMIT = 'yiggle_hive.commerce.payment_method.over_limit';

    public function __construct(
        private PaymentMethodChoice $methods,
        private FormSales $sales,
        private PriceCalculatorInterface $prices,
        private FormLocaleInterface $locale,
        private CustomerTaxProfileReader $customers = new CustomerTaxProfileReader(),
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        $answer = PaymentMethodChoice::answer($submittedData);
        foreach ($submittedData as $stepUuid => $stepData) {
            unset($submittedData[$stepUuid][PaymentMethodChoice::FIELD]);
        }
        if ($answer !== OrderPaymentMethod::Offline || ! $this->methods->offersTransfer($form)) {
            return $submittedData;
        }
        if (! $this->methods->offersTransferToEveryone($form) && ! $this->customers->read($form, $this->sales->of($form), $submittedData)->isIdentifiedBusiness()) {
            throw new SubmittedDataRejected(self::BUSINESSES_ONLY);
        }

        $this->refuseOverLimit($form, $submittedData);

        $lastStep = array_key_last($submittedData);
        if ($lastStep !== null) {
            $submittedData[$lastStep][PaymentMethodChoice::FIELD] = OrderPaymentMethod::Offline->value;
        }

        return $submittedData;
    }

    /**
     * @param array<string, array<string, mixed>> $submittedData
     */
    private function refuseOverLimit(FormInterface $form, array $submittedData): void
    {
        $limit = $this->methods->transferLimit($form);
        if ($limit !== null && $this->prices->getReceipt($form, $submittedData)->getTotalMinor() > $limit->minor) {
            throw new SubmittedDataRejected(self::OVER_LIMIT, [
                '%limit%' => new MoneyFormatter()->format($limit->minor, $limit->currency, $this->locale->of($form)),
            ]);
        }
    }
}
