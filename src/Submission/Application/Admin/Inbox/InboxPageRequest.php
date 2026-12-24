<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin\Inbox;

/**
 * @internal What the editor asks of the inbox: a page of a view, searched and narrowed.
 */
final readonly class InboxPageRequest
{
    private const int DEFAULT_LIMIT = 20;

    private const int MAX_LIMIT = 100;

    /**
     * @param array<string, mixed> $filter the narrowing as Sulu's list sends it
     */
    private function __construct(
        public int $page,
        public int $limit,
        public ?string $search,
        public string $view,
        public array $filter,
        public string $locale,
    ) {
    }

    /**
     * @param array<string, mixed> $filter
     */
    public static function of(int $page, ?int $limit, string $search, string $view, array $filter, string $locale): self
    {
        $search = trim($search);

        return new self(
            max(1, $page),
            min(self::MAX_LIMIT, max(1, $limit ?? self::DEFAULT_LIMIT)),
            $search !== '' ? $search : null,
            $view,
            $filter,
            $locale,
        );
    }

    public function pages(int $total): int
    {
        return max(1, (int) ceil($total / $this->limit));
    }
}
