<?php

declare(strict_types=1);

namespace Yiggle\Hive\Payment\Application;

use Yiggle\Hive\Ordering\Domain\Model\OrderPaymentMethod;

/**
 * How somebody chose to pay, in the answers of a form.
 *
 * @api
 */
final class PaymentMethodAnswer
{
    /**
     * @param array<string, mixed> $data the answers per step
     *
     * @return OrderPaymentMethod|null null when nothing was chosen
     */
    public static function in(array $data): ?OrderPaymentMethod
    {
        foreach ($data as $answers) {
            if (\is_array($answers) && \is_string($answers[PaymentMethodChoice::FIELD] ?? null)) {
                return OrderPaymentMethod::tryFrom($answers[PaymentMethodChoice::FIELD]);
            }
        }

        return null;
    }
}
