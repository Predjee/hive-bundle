<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;
use Yiggle\Hive\Shared\Domain\Joined;

/**
 * One product in a parcel, however many lines of the order it is on.
 *
 * @internal
 */
final readonly class PackedItem
{
    public function __construct(
        public int $quantity,
        public string $label,
        public ?string $articleNumber,
        public ?string $customerText = null,
        public ?string $contents = null,
    ) {
    }

    /**
     * @param list<OrderLineInterface> $lines
     *
     * @return list<self>
     */
    public static function of(array $lines): array
    {
        return self::left(array_map(static fn (OrderLineInterface $line): GoodsLeft => new GoodsLeft($line, $line->getQuantity()), $lines));
    }

    /**
     * @param list<GoodsLeft> $goods
     *
     * @return list<self>
     */
    public static function left(array $goods): array
    {
        $packed = [];
        foreach ($goods as $left) {
            $line = $left->line;
            $key = $line->getItemReference() . '|' . $line->getLabel();
            $text = Joined::with("\n", [$packed[$key]->customerText ?? null, $line->getCustomerText()]);
            $packed[$key] = new self(($packed[$key]->quantity ?? 0) + $left->units, $line->getLabel(), $line->getArticleNumber(), $text === '' ? null : $text, $line->getContents());
        }

        return array_values($packed);
    }
}
