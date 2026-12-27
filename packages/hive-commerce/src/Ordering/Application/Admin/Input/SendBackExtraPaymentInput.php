<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * The amount is always the payment's own; the browser never sends one.
 *
 * @internal
 */
final readonly class SendBackExtraPaymentInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'yiggle_hive.validation.idempotency_key', normalizer: 'trim')]
        #[Assert\Regex(pattern: IdempotencyKey::PATTERN, message: 'yiggle_hive.validation.idempotency_key')]
        public string $idempotencyKey = '',
    ) {
    }
}
