<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;

/**
 * An offline form's orders are always paid offline; on an online form the visitor may choose transfer only where the
 * form allows it, to businesses or to everyone, which {@see PaymentMethodProcessor} enforces before anything is stored.
 *
 * @internal
 */
final readonly class PaymentMethodChoice
{
    public const string FIELD = 'fw:payment_method';

    public function __construct(
        private FormPaymentSettingsRepositoryInterface $settings,
    ) {
    }

    public function offersTransfer(FormInterface $form): bool
    {
        return $this->settings->settingsFor($form)->allowsBusinessTransfer();
    }

    /**
     * Whether a buyer needs no company name and tax number for it.
     */
    public function offersTransferToEveryone(FormInterface $form): bool
    {
        return $this->offersTransfer($form) && $this->settings->settingsFor($form)->getTransfer()->toEveryone;
    }

    /**
     * The largest order it is offered for; null for any.
     */
    public function transferLimit(FormInterface $form): ?Money
    {
        $settings = $this->settings->settingsFor($form);
        $limit = $settings->getTransfer()->upToMinor;

        return $limit === null ? null : new Money($limit, $settings->getCurrency());
    }

    /**
     * @param array<string, mixed> $data answers keyed by step uuid
     */
    public function chosen(FormInterface $form, array $data): OrderPaymentMethod
    {
        $settings = $this->settings->settingsFor($form);
        if ($settings->getPaymentMode() === PaymentMode::Offline) {
            return OrderPaymentMethod::Offline;
        }
        if (! $settings->allowsBusinessTransfer()) {
            return OrderPaymentMethod::Online;
        }

        return self::answer($data) === OrderPaymentMethod::Offline ? OrderPaymentMethod::Offline : OrderPaymentMethod::Online;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function answer(array $data): ?OrderPaymentMethod
    {
        foreach ($data as $stepData) {
            if (\is_array($stepData) && \is_string($stepData[self::FIELD] ?? null)) {
                return OrderPaymentMethod::tryFrom($stepData[self::FIELD]);
            }
        }

        return null;
    }
}
