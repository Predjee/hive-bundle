<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Domain;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;

/**
 * Tells the customer where the goods are. The editor decides per order whether it goes out.
 *
 * @internal
 */
enum FulfilmentMailType: string implements LifecycleMailTypeInterface
{
    case Sent = 'order_sent';
    case Ready = 'order_ready';

    public static function of(FulfilmentState $state): ?self
    {
        return match ($state) {
            FulfilmentState::Sent => self::Sent,
            FulfilmentState::Ready => self::Ready,
            default => null,
        };
    }

    #[\Override]
    public function key(): string
    {
        return $this->value;
    }

    #[\Override]
    public function isDelayed(): bool
    {
        return false;
    }

    #[\Override]
    public function isAlwaysOn(): bool
    {
        return true;
    }
}
