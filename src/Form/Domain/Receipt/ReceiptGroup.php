<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * @internal
 */
final readonly class ReceiptGroup
{
    /**
     * @param ReceiptGroupItem[] $items
     */
    public function __construct(
        public string $key,
        public string $title,
        public array $items,
    ) {
    }

    /**
     * Lines with the same item title share an item; a line without one goes under "-".
     */
    public function withLine(ReceiptLine $line): self
    {
        $title = $line->itemTitle ?? '-';
        $items = $this->items;
        $index = array_find_key($items, static fn (ReceiptGroupItem $item): bool => $item->title === $title);
        if ($index === null) {
            $items[] = new ReceiptGroupItem($title, [$line]);
        } else {
            $items[$index] = $items[$index]->withLine($line);
        }

        return new self($this->key, $this->title, $items);
    }

    /**
     * 0 when there is no such item.
     */
    public function itemTotalMinor(string $itemTitle): int
    {
        foreach ($this->items as $item) {
            if ($item->title === $itemTitle) {
                return array_sum(array_map(static fn (ReceiptLine $line): int => $line->amountMinor, $item->lines));
            }
        }

        return 0;
    }
}
