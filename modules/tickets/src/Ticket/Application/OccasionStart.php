<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\Pattern;
use Yiggle\Hive\Ticket\Domain\Period;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Makes an event with one entrance and one kind of ticket, for a form that needs no more.
 *
 * @internal
 */
final readonly class OccasionStart
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private TranslatorInterface $translator,
    ) {
    }

    public function make(string $title, Pattern $pattern): Occasion
    {
        $occasion = new Occasion(mb_substr($title, 0, Occasion::MAX_LENGTH));
        $part = $occasion->addPart($this->translator->trans('yiggle_hive.tickets.event.entrance', [], 'admin'));
        $occasion->addKind($this->translator->trans('yiggle_hive.tickets.event.ticket', [], 'admin'))
            ->giveAccess($part, $pattern === Pattern::Always ? null : 1, $pattern === Pattern::Daily ? Period::Day : Period::Total);
        $this->occasions->add($occasion);

        return $occasion;
    }
}
