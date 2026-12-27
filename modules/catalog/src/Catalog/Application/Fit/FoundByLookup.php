<?php

declare(strict_types=1);

namespace Yiggle\Hive\Catalog\Application\Fit;

/**
 * What a lookup knows: the very product, or answers to some of the finder's questions. What it does not know is asked.
 *
 * @api
 */
final readonly class FoundByLookup
{
    /**
     * @param array<string, string> $answers
     */
    private function __construct(
        public ?string $articleNumber,
        public array $answers,
    ) {
    }

    public static function product(string $articleNumber): self
    {
        return new self($articleNumber, []);
    }

    /**
     * @param array<string, string> $answers by the code of the question: the code or the label of a choice, in any case
     */
    public static function answers(array $answers): self
    {
        return new self(null, $answers);
    }
}
