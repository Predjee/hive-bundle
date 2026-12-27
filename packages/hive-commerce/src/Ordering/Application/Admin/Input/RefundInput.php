<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\Application\Admin\Input;

use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Only the selection travels; the amount is worked out on the server.
 *
 * @internal
 */
final readonly class RefundInput
{
    /**
     * @param array<array-key, mixed>|null $quantities quantity per row position; null for everything that is left
     */
    public function __construct(
        #[Assert\NotBlank(message: 'yiggle_hive.validation.idempotency_key', normalizer: 'trim')]
        #[Assert\Regex(pattern: IdempotencyKey::PATTERN, message: 'yiggle_hive.validation.idempotency_key')]
        public string $idempotencyKey = '',
        public ?array $quantities = null,
        public bool $releasePlaces = false,
    ) {
    }

    #[Assert\Callback]
    public function validateQuantities(ExecutionContextInterface $context): void
    {
        foreach ($this->quantities ?? [] as $position => $quantity) {
            if (! \is_int($position) || ! \is_int($quantity) || $quantity < 0) {
                $context->buildViolation('yiggle_hive.validation.quantities')->atPath('quantities')->addViolation();

                return;
            }
        }
    }

    /**
     * @return array<int, int>|null
     */
    public function quantities(): ?array
    {
        return $this->quantities === null ? null : array_map(intval(...), $this->quantities);
    }
}
