<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Ordering\Domain\Model\OrderLineInterface;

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
        $packed = [];
        foreach ($lines as $line) {
            $key = $line->getItemReference() . '|' . $line->getLabel();
            $packed[$key] = new self(($packed[$key]->quantity ?? 0) + $line->getQuantity(), $line->getLabel(), $line->getArticleNumber(), implode("\n", array_filter([$packed[$key]->customerText ?? null, $line->getCustomerText()])) ?: null, $line->getContents());
        }

        return array_values($packed);
    }
}
