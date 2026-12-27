<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application;

use Yiggle\Hive\Form\Application\Locale\FormLocaleInterface;
use Yiggle\Hive\Form\Application\Pricing\PriceCalculatorInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\Receipt;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;

/**
 * A typed code that no longer works is refused rather than dropped, so nobody pays more than the receipt they saw.
 *
 * @internal
 */
final readonly class DiscountSnapshotProcessor implements SubmittedDataProcessorInterface
{
    public const string MINIMUM_MESSAGE = 'yiggle_hive.commerce.validation.discount_minimum';

    public function __construct(
        private DiscountResolver $discounts,
        private DiscountCodeHolds $holds,
        private PriceCalculatorInterface $prices,
        private FormLocaleInterface $locale,
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        $snapshot = $this->discounts->snapshot($form, $submittedData);
        if ($this->discounts->acceptsCodes($form) && $this->typedCode($submittedData) && ! $this->hasDiscount($snapshot)) {
            throw new SubmittedDataRejected(DiscountResolver::INVALID_MESSAGE);
        }

        if ($this->hasDiscount($snapshot)) {
            $this->refuseUnmetMinimum($form, $submittedData);
        }

        return $this->holds->hold($snapshot);
    }

    /**
     * Stored without a discount, the code would still count as used.
     *
     * @param array<string, array<string, mixed>> $submittedData
     */
    private function refuseUnmetMinimum(FormInterface $form, array $submittedData): void
    {
        $receipt = $this->prices->getReceipt($form, $submittedData);
        $unmet = $receipt instanceof Receipt ? $receipt->unmetDiscount : null;
        if ($unmet !== null) {
            throw new SubmittedDataRejected(self::MINIMUM_MESSAGE, [
                '%code%' => $unmet->code,
                '%minimum%' => new MoneyFormatter()->format($unmet->minimumMinor, $receipt->getCurrency(), $this->locale->of($form)),
            ]);
        }
    }

    /**
     * @param array<string, array<string, mixed>> $submittedData
     */
    private function typedCode(array $submittedData): bool
    {
        foreach ($submittedData as $stepData) {
            $code = $stepData[DiscountResolver::CODE_FIELD] ?? null;
            if (\is_string($code) && trim($code) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, array<string, mixed>> $submittedData
     */
    private function hasDiscount(array $submittedData): bool
    {
        return array_any($submittedData, fn (array $stepData): bool => \array_key_exists(DiscountResolver::SNAPSHOT, $stepData));
    }
}
