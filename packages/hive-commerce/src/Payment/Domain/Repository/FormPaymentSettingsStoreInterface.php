<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Domain\Repository;

use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Payment\Domain\Model\PaymentSettings;

/**
 * @internal
 */
interface FormPaymentSettingsStoreInterface extends FormPaymentSettingsRepositoryInterface
{
    /**
     * Apart from the shop settings.
     */
    public function anyHasOwnCustomersAbroad(): bool;

    /**
     * Apart from the shop settings.
     */
    public function anyHasOwnBusinessBuyers(): bool;

    /**
     * The caller flushes.
     */
    public function save(FormInterface $form, PaymentSettings $settings): void;
}
