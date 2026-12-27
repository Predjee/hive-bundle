<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * @internal
 */
final readonly class PayBackOverpaymentInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'yiggle_hive.validation.day', normalizer: 'trim')]
        #[Assert\Date(message: 'yiggle_hive.validation.day')]
        public string $paidBackOn = '',
        #[Assert\NotNull(message: 'yiggle_hive.validation.amount')]
        public ?int $amount = null,
    ) {
    }

    public function day(): \DateTimeImmutable
    {
        return AdminDay::of($this->paidBackOn);
    }
}
