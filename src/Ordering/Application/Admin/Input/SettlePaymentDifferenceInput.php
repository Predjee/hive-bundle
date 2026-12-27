<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * @internal
 */
final readonly class SettlePaymentDifferenceInput
{
    public function __construct(
        #[Assert\NotBlank(message: 'yiggle_hive.validation.day', normalizer: 'trim')]
        #[Assert\Date(message: 'yiggle_hive.validation.day')]
        public string $settledOn = '',
        #[Assert\Length(max: 255, maxMessage: 'yiggle_hive.validation.too_long')]
        public string $reason = '',
    ) {
    }

    public function day(): \DateTimeImmutable
    {
        return AdminDay::of($this->settledOn);
    }
}
