<?php

declare(strict_types=1);

namespace Yiggle\Hive\Form\Domain\Receipt;

/**
 * @api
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
     * The same choices together, such as "2 × Adult", where rows are only numbers. Empty when somebody named the rows, as then it matters
     * who has what.
     *
     * @return list<array{title: string, amountMinor: int}>
     */
    public function getCountedLines(): array
    {
        if (! array_all($this->items, static fn (ReceiptGroupItem $item): bool => preg_match('/^# \d+$/', $item->title) === 1)) {
            return [];
        }
        $counted = [];
        foreach (array_merge(...array_map(static fn (ReceiptGroupItem $item): array => $item->lines, $this->items)) as $line) {
            $key = $line->description ?? $line->label;
            [$units, $minor] = $counted[$key . '|' . $line->unitPriceMinor()] ?? [0, 0];
            $counted[$key . '|' . $line->unitPriceMinor()] = [$units + $line->quantity, $minor + $line->amountMinor, $key];
        }

        return array_values(array_map(static fn (array $line): array => [
            'title' => $line[0] . ' × ' . $line[2],
            'amountMinor' => $line[1],
        ], $counted));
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
