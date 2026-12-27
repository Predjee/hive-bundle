<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Without an amount, the whole open amount is received.
 *
 * @internal
 */
final readonly class ReceiveOfflinePaymentInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'yiggle_hive.validation.day', normalizer: 'trim')]
        #[Assert\Date(message: 'yiggle_hive.validation.day')]
        public string $receivedOn = '',
        public ?int $amount = null,
        public bool $sendInvoice = false,
    ) {
    }

    public function day(): \DateTimeImmutable
    {
        return AdminDay::of($this->receivedOn);
    }
}
