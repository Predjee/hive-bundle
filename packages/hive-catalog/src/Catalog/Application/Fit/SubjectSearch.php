<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * The products of some types the website shows, narrowed by what a visitor answered.
 *
 * @internal
 */
final readonly class SubjectSearch
{
    /**
     * @param list<string>       $productTypeIds
     * @param list<FinderAnswer> $answers
     */
    public function __construct(
        public string $locale,
        public array $productTypeIds,
        public array $answers = [],
    ) {
    }

    public function with(FinderAnswer $answer): self
    {
        return new self($this->locale, $this->productTypeIds, [...$this->answers, $answer]);
    }
}
