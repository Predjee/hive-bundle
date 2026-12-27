<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\Application;

use Yiggle\Hive\Discount\Domain\DiscountCodeGenerator;
use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Discount\Domain\Model\DiscountCodeSeries;
use Yiggle\Hive\Discount\Domain\Repository\DiscountCodeRepositoryInterface;

/**
 * A clash with an existing code is drawn again.
 *
 * @internal
 */
final readonly class DiscountCodeIssuer
{
    // With 40+ bits per code a clash is already rare; running out of rounds means something else is wrong.
    private const int MAX_ROUNDS = 10;

    /**
     * @var \Closure(string, int): string
     */
    private \Closure $draw;

    /**
     * @param (\Closure(string, int): string)|null $draw draws one code for a prefix and length; random by default
     */
    public function __construct(
        private DiscountCodeRepositoryInterface $codes,
        ?\Closure $draw = null,
    ) {
        $this->draw = $draw ?? new DiscountCodeGenerator()->generate(...);
    }

    /**
     * Does not write them; the caller flushes.
     *
     * @return list<DiscountCode>
     * @throws \InvalidArgumentException for a count below one
     */
    public function issue(DiscountCodeSeries $series, int $count): array
    {
        if ($count < 1) {
            throw new \InvalidArgumentException('At least one code is issued.');
        }

        $unique = [];
        for ($round = 0; \count($unique) < $count; ++$round) {
            if ($round === self::MAX_ROUNDS) {
                throw new \RuntimeException(\sprintf('Could not find %d unused discount codes.', $count));
            }

            foreach ($this->unused($this->draw($series, $count - \count($unique), $unique)) as $code) {
                $unique[$code] = true;
            }
        }

        $issued = [];
        foreach (array_keys($unique) as $code) {
            $issued[] = $discountCode = $series->newCode((string) $code);
            $this->codes->add($discountCode);
        }

        return $issued;
    }

    /**
     * @param array<string, true> $taken codes already found in an earlier round
     * @return list<string> distinct codes, none of them taken
     */
    private function draw(DiscountCodeSeries $series, int $count, array $taken): array
    {
        $candidates = [];
        while (\count($candidates) < $count) {
            $code = DiscountCode::normalize(($this->draw)($series->getPrefix(), $series->getCodeLength()));
            if (! isset($taken[$code])) {
                $candidates[$code] = true;
            }
        }

        return array_map(strval(...), array_keys($candidates));
    }

    /**
     * @param list<string> $candidates
     * @return list<string> those no code in the database has
     */
    private function unused(array $candidates): array
    {
        return array_values(array_diff($candidates, $this->codes->existingCodes($candidates)));
    }
}
