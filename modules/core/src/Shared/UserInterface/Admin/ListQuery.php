<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shared\UserInterface\Admin;

/**
 * What a list view of Sulu asks for. Take it with `#[MapQueryString]`.
 *
 * @internal
 */
final readonly class ListQuery
{
    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    private const int MAX_CHOSEN = 500;

    /**
     * @param string $chip the view chosen above the list
     * @param array<string, mixed> $filter
     * @param string|null $ids what a selection field asks for, such as `a,b`
     */
    public function __construct(
        private ?int $page = null,
        private ?int $limit = null,
        private ?string $search = null,
        public string $chip = '',
        public array $filter = [],
        private ?string $ids = null,
    ) {
    }

    public function page(): int
    {
        return max(1, $this->page ?? 1);
    }

    public function limit(): int
    {
        return min(self::MAX_LIMIT, max(1, $this->limit ?? self::DEFAULT_LIMIT));
    }

    public function offset(): int
    {
        return ($this->page() - 1) * $this->limit();
    }

    /**
     * How many pages a number of records fills.
     */
    public function pages(int $total): int
    {
        return max(1, (int) ceil($total / $this->limit()));
    }

    public function search(): ?string
    {
        $search = trim((string) $this->search);

        return $search === '' ? null : $search;
    }

    /**
     * The chosen ids in their order, null when the whole list is asked for.
     *
     * @return list<string>|null
     */
    public function ids(): ?array
    {
        if ($this->ids === null) {
            return null;
        }
        $ids = array_filter(explode(',', $this->ids), static fn (string $id): bool => $id !== '');

        return \array_slice(array_values(array_unique($ids)), 0, self::MAX_CHOSEN);
    }
}
