<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Ticket\Domain\Model\Access;
use Yiggle\Hive\Ticket\Domain\Model\Kind;

/**
 * What a kind of ticket is, for who chooses one.
 *
 * @internal
 */
final readonly class KindTexts
{
    public function __construct(
        private SiteClock $clock,
    ) {
    }

    /**
     * In the words of the organiser, else what it opens when the name alone does not say it.
     */
    public function description(Kind $kind): string
    {
        if ($kind->getDescription() !== null) {
            return $kind->getDescription();
        }
        $access = $kind->getAccess();
        if (\count($access) === 1 && (int) $access[0]->getTimes() <= 1) {
            return '';
        }

        return implode(', ', array_filter(array_map(static fn (Access $access): string => ($access->getTimes() > 1 ? $access->getTimes() . '× ' : '') . $access->getPart()->getName(), $access), static fn (string $opens): bool => $opens !== $kind->getName()));
    }

    /**
     * The only day it is good for, such as `2027-05-22`.
     */
    public function day(Kind $kind): ?string
    {
        $from = array_unique(array_map(fn (Access $access): ?string => $access->getPart()->getFrom() === null ? null : $this->clock->local($access->getPart()->getFrom())->format('Y-m-d'), $kind->getAccess()));

        return \count($from) === 1 ? $from[array_key_first($from)] : null;
    }
}
