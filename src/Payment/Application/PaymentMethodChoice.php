<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;
use Yiggle\Hive\Payment\Domain\Model\PaymentMode;
use Yiggle\Hive\Payment\Domain\Repository\FormPaymentSettingsRepositoryInterface;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Application\Assisted\AssistedEntryInterface;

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
        private FormCharges $charges,
        private ?AssistedEntryInterface $assisted = null,
    ) {
    }

    /**
     * An editor who fills in the form for a customer decides how they pay: no rule for visitors limits that.
     */
    public function isUpToAnEditor(FormInterface $form): bool
    {
        return $this->settings->settingsFor($form)->getPaymentMode() === PaymentMode::Online && $this->assisted?->editorOf($form->getUuid()) !== null;
    }

    public function offersTransfer(FormInterface $form): bool
    {
        return $this->charges->costsMoney($form) && ($this->settings->settingsFor($form)->allowsBusinessTransfer() || $this->isUpToAnEditor($form));
    }

    /**
     * Whether a buyer needs no company name and tax number for it.
     */
    public function offersTransferToEveryone(FormInterface $form): bool
    {
        return $this->offersTransfer($form) && ($this->settings->settingsFor($form)->getTransfer()->toEveryone || $this->isUpToAnEditor($form));
    }

    /**
     * The largest order it is offered for; null for any.
     */
    public function transferLimit(FormInterface $form): ?Money
    {
        $settings = $this->settings->settingsFor($form);
        $limit = $settings->getTransfer()->upToMinor;

        return $limit === null || $this->isUpToAnEditor($form) ? null : new Money($limit, $settings->getCurrency());
    }

    /**
     * @param array<string, mixed> $data answers keyed by step uuid, as {@see PaymentMethodProcessor} leaves them
     */
    public function chosen(FormInterface $form, array $data): OrderPaymentMethod
    {
        $settings = $this->settings->settingsFor($form);
        if ($settings->getPaymentMode() === PaymentMode::Offline) {
            return OrderPaymentMethod::Offline;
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
