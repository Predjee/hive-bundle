<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application;

use Psr\Clock\ClockInterface;
use Symfony\Component\Clock\NativeClock;
use Yiggle\Hive\Discount\Domain\Model\AppliedDiscount;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Application\Money\SiteCurrency;

/**
 * Keys start with "fw:", so they never collide with editor field names.
 *
 * @internal
 */
final readonly class DiscountResolver
{
    public const string CODE_FIELD = 'fw:discount_code';

    public const string SNAPSHOT = 'fw:discount';

    /**
     * One message for every kind of unusable code, so it never reveals that a code exists.
     */
    public const string INVALID_MESSAGE = 'yiggle_hive.commerce.validation.discount_invalid';

    public function __construct(
        private ?DiscountCodeRepositoryInterface $codes = null,
        private ClockInterface $clock = new NativeClock(),
        private ?FormPaymentSettingsRepositoryInterface $paymentSettings = null,
        private ?DiscountHolderInterface $holder = null,
        private SiteCurrency $site = new SiteCurrency(),
    ) {
    }

    public function acceptsCodes(FormInterface $form): bool
    {
        return $this->paymentSettings?->settingsFor($form)->isDiscountCodesEnabled() ?? false;
    }

    /**
     * @param array<string, mixed> $submittedData answers per step
     */
    public function resolve(FormInterface $form, array $submittedData): ?AppliedDiscount
    {
        if (! $this->acceptsCodes($form)) {
            return null;
        }

        foreach (array_filter($submittedData, \is_array(...)) as $stepData) {
            if (\array_key_exists(self::SNAPSHOT, $stepData)) {
                return AppliedDiscount::fromArray($stepData[self::SNAPSHOT]);
            }
            if (\is_string($stepData[self::CODE_FIELD] ?? null) && trim($stepData[self::CODE_FIELD]) !== '') {
                return $this->usable($form, $stepData[self::CODE_FIELD]);
            }
        }

        return null;
    }

    /**
     * An amount is in the currency of the site, so a form in another one takes percentages only.
     */
    public function usable(FormInterface $form, string $code): ?AppliedDiscount
    {
        $discount = $this->codes?->findByCode($code);
        $now = $this->clock->now();
        if ($discount === null || ! $discount->isUsableFor($form->getUuid(), \DateTimeImmutable::createFromInterface($now), $this->holder?->id())) {
            return null;
        }
        $applied = $discount->toApplied();

        return $applied->needsCurrency() && $this->paymentSettings?->settingsFor($form)->getCurrency() !== $this->site->currency->code ? null : $applied;
    }

    /**
     * So the stored submission keeps its receipt.
     *
     * @param array<string, array<string, mixed>> $submittedData
     * @return array<string, array<string, mixed>>
     */
    public function snapshot(FormInterface $form, array $submittedData): array
    {
        $discount = $this->resolve($form, $submittedData);
        foreach ($submittedData as $stepUuid => $stepData) {
            if (\array_key_exists(self::CODE_FIELD, $stepData)) {
                unset($submittedData[$stepUuid][self::CODE_FIELD]);
                if ($discount !== null) {
                    $submittedData[$stepUuid][self::SNAPSHOT] = $discount->toArray();
                }
            }
        }

        return $submittedData;
    }
}
