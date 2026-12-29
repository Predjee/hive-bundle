<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Plan;

use Yiggle\Hive\Shared\Domain\Joined;
use Yiggle\Hive\Submission\Application\Entries\CountedEntriesInterface;
use Yiggle\Hive\Submission\Application\Entries\CountedEntry;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Ticket\Domain\FormRow;
use Yiggle\Hive\Ticket\Domain\Model\FormTickets;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Model\Occasion;
use Yiggle\Hive\Ticket\Domain\PlannedTicket;
use Yiggle\Hive\Ticket\Domain\Repository\FormTicketsRepositoryInterface;

/**
 * One ticket for everybody in a registration: of the kind they chose, else of the kind the form gives.
 *
 * @internal
 */
final readonly class FormTicketSource implements TicketSourceInterface
{
    public function __construct(
        private FormTicketsRepositoryInterface $forms,
        private CountedEntriesInterface $entries,
        private ChosenTickets $chosen,
    ) {
    }

    #[\Override]
    public function planned(SubmissionInterface $submission): array
    {
        $settings = $this->forms->ofForm($submission->getForm()->getUuid());
        $shared = $this->entries->choices($submission);
        $question = $this->question($submission, $settings, $shared);
        if ($settings === null && $question === null && $this->chosen->kinds($shared) === []) {
            return [];
        }
        $planned = [];
        foreach ($this->entries->of($submission, $question) as $number => $entry) {
            foreach ($this->ofEntry($entry, $shared, $settings) as $one) {
                $planned[] = $question === null ? $one : $one->inRow(new FormRow($question, $number + 1));
            }
        }

        return $planned;
    }

    /**
     * What the settings say. Without that, a group where everybody chooses a ticket gives each of them one.
     *
     * @param array<string, array<string, string>> $shared
     */
    private function question(SubmissionInterface $submission, ?FormTickets $settings, array $shared): ?string
    {
        if ($settings?->getQuestion() !== null) {
            return $settings->getQuestion();
        }

        return $this->chosen->kinds($shared) !== [] ? null : array_find(
            array_map(strval(...), array_keys($this->entries->questions($submission->getForm()))),
            fn (string $question): bool => array_any($this->entries->of($submission, $question), fn (CountedEntry $entry): bool => $this->chosen->kinds($entry->choices) !== []),
        );
    }

    /**
     * @param array<string, array<string, string>> $shared
     *
     * @return list<PlannedTicket>
     */
    private function ofEntry(CountedEntry $entry, array $shared, ?FormTickets $settings): array
    {
        $choices = $entry->choices;
        foreach ($shared as $source => $chosen) {
            $choices[$source] = ($choices[$source] ?? []) + $chosen;
        }
        $given = $settings?->getKind();
        $kinds = self::withGiven($given, $this->chosen->kinds($choices));
        $said = [...ChosenTickets::otherLabels($entry->choices), $entry->kind ?? ''];
        $planned = [];
        foreach (self::byOccasion($kinds) as [$occasion, $ofIt]) {
            // The name of what everybody gets says nothing beside what this person chose.
            $named = Joined::with('', $said) === '' ? $ofIt : array_filter($ofIt, static fn (Kind $kind): bool => $kind !== $given);
            $label = Joined::with(', ', [...array_values(array_map(static fn (Kind $kind): string => $kind->getName(), $named)), ...$said]);
            $planned[] = new PlannedTicket($occasion, $ofIt, $entry->name, $label ?: null, $this->chosen->times($occasion, $ofIt, $choices));
        }

        return $planned;
    }

    /**
     * What everybody gets, unless they chose something of their own. Two drinks on top are not that.
     *
     * @param list<Kind> $chosen
     *
     * @return list<Kind>
     */
    private static function withGiven(?Kind $given, array $chosen): array
    {
        $hasOwn = array_any($chosen, static fn (Kind $kind): bool => ! $kind->isExtra() && $kind->getOccasion() === $given?->getOccasion());

        return $given === null || $hasOwn ? $chosen : [$given, ...$chosen];
    }

    /**
     * @param list<Kind> $kinds
     *
     * @return array<string, array{Occasion, list<Kind>}>
     */
    private static function byOccasion(array $kinds): array
    {
        $groups = [];
        foreach ($kinds as $kind) {
            $occasion = $kind->getOccasion();
            $known = $groups[$occasion->getId()][1] ?? [];
            $groups[$occasion->getId()] = [$occasion, \in_array($kind, $known, true) ? $known : [...$known, $kind]];
        }

        return $groups;
    }
}
