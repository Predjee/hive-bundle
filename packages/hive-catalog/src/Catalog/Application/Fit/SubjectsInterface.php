<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * @internal
 */
interface SubjectsInterface
{
    /**
     * @return list<string> the values the products found have: codes of choices, `1` and `0`, numbers or texts
     */
    public function values(SubjectSearch $search, FinderQuestion $question): array;

    /**
     * @return list<NumberSpan> what the products found have for a question that spans numbers
     */
    public function spans(SubjectSearch $search, FinderQuestion $question): array;

    /**
     * Whether there is still something to ask.
     */
    public function areSeveral(SubjectSearch $search): bool;

    /**
     * @return list<Subject> by name
     */
    public function find(SubjectSearch $search, int $limit): array;

    /**
     * @param list<string> $ids
     *
     * @return list<Subject> those of the search's types that the website shows, by name
     */
    public function named(SubjectSearch $search, array $ids, int $limit): array;
}
