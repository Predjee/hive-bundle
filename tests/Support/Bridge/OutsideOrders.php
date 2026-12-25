<?php

declare(strict_types=1);

namespace Yiggle\Hive\Tests\Support\Bridge;

use Yiggle\Hive\Ordering\Application\Connection\ConnectedOrdersInterface;
use Yiggle\Hive\Ordering\Application\Connection\OrderRefused;
use Yiggle\Hive\Ordering\Application\Connection\OrderReply;
use Yiggle\Hive\Ordering\Application\Connection\OutgoingOrder;
use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;

/**
 * The back office of a webshop outside the site. Like a bridge in a package of its own, it uses public types only.
 */
final class OutsideOrders implements ConnectedOrdersInterface
{
    /**
     * @var array<string, array{number: string, state: string, total: int, refunded: int, email: ?string, city: ?string, country: ?string, units: array<string, int>}> by our id
     */
    public array $orders = [];

    /**
     * @var list<?string>
     */
    public array $references = [];

    public bool $down = false;

    public bool $losesItsAnswer = false;

    public ?string $refuses = null;

    public bool $wantsNothing = false;

    #[\Override]
    public function key(): string
    {
        return 'back_office';
    }

    #[\Override]
    public function name(): string
    {
        return 'Back office';
    }

    #[\Override]
    public function tell(OutgoingOrder $order, ?string $reference): OrderReply
    {
        $this->references[] = $reference;
        if ($this->down) {
            throw new \RuntimeException('No answer.');
        }
        if ($this->refuses !== null) {
            throw new OrderRefused($this->refuses);
        }
        if ($this->wantsNothing) {
            return OrderReply::notForUs();
        }
        $this->orders[$order->id()] = [
            'number' => $order->number(),
            'state' => $order->state()->value,
            'total' => $order->order->getTotal()->minor,
            'refunded' => $order->refunded->minor,
            'email' => $order->buyer->email,
            'city' => $order->deliverTo()->city,
            'country' => $order->deliverTo()->country,
            'units' => array_column(array_map(static fn (OrderLineInterface $line): array => [
                'article' => (string) $line->getArticleNumber(),
                'units' => $line->getQuantity(),
            ], $order->order->getLines()), 'units', 'article'),
        ];
        if ($this->losesItsAnswer) {
            throw new \RuntimeException('The line broke.');
        }

        return OrderReply::taken('B-1', 'https://back-office.example.test/orders/1');
    }
}
