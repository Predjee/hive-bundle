<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Shipping;

use Yiggle\Hive\Shared\Domain\Refusal\RefusedChangeInterface;

/**
 * A shipping service gives no label, or no answer. An editor reads the reason, so say what they can do about it.
 *
 * @api
 */
final class ShippingFailed extends \DomainException implements RefusedChangeInterface
{
    public function __construct(
        private readonly string $service,
        private readonly string $reason,
        ?\Throwable $previous = null,
    ) {
        parent::__construct('yiggle_hive.shop.shipping.error.refused', 0, $previous);
    }

    public function reason(): string
    {
        return $this->reason;
    }

    #[\Override]
    public function property(): string
    {
        return '';
    }

    #[\Override]
    public function parameters(): array
    {
        return [
            '{service}' => $this->service,
            '{reason}' => $this->reason,
        ];
    }
}
