<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ticket\Application\Offer;

use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FieldConfig;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataProcessorInterface;
use Yiggle\Hive\Submission\Application\Flow\SubmittedDataRejected;
use Yiggle\Hive\Ticket\Domain\Model\Kind;
use Yiggle\Hive\Ticket\Domain\Repository\FormTicketsRepositoryInterface;
use Yiggle\Hive\Ticket\Domain\Repository\OccasionRepositoryInterface;

/**
 * Refuses an extra that only goes with a ticket, such as the water park of a park, when whoever chose it chose no ticket.
 *
 * @internal
 */
final readonly class ExtraNeedsTicket implements SubmittedDataProcessorInterface
{
    public function __construct(
        private OccasionRepositoryInterface $occasions,
        private FormTicketsRepositoryInterface $forms,
    ) {
    }

    #[\Override]
    public function process(FormInterface $form, array $submittedData): array
    {
        $shared = [$this->forms->ofForm($form->getUuid())?->getKind()];
        $people = [];
        foreach ($form->getSteps() as $step) {
            $answers = $submittedData[$step->getUuid()] ?? [];
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                $answer = $answers[$field->getName()] ?? null;
                $shared = [...$shared, ...$this->chosen($field->getOptionSource(), $answer)];
                $people = [...$people, ...$this->ofRows($field, $answer)];
            }
        }
        // Nobody by themselves: then it is about whoever fills it in.
        foreach ($people === [] ? [[]] : $people as $own) {
            self::check(array_values(array_filter([...$shared, ...$own])));
        }

        return $submittedData;
    }

    /**
     * @return list<list<Kind>> of a group in which people choose tickets
     */
    private function ofRows(Field $field, mixed $answer): array
    {
        $asked = array_filter(array_map(static fn (array $row): ?string => FieldConfig::of($row)->nullableString('optionSource'), FieldConfig::of($field->getConfig())->namedRowFields()), static fn (?string $source): bool => str_starts_with((string) $source, KindOptions::KEY . ':'));
        if ($asked === []) {
            return [];
        }

        return array_values(array_map(
            fn (array $row): array => array_merge(...array_values(array_map(fn (string $name, ?string $source): array => $this->chosen($source, $row[$name] ?? null), array_keys($asked), array_values($asked)))),
            array_filter(\is_array($answer) ? $answer : [], \is_array(...)),
        ));
    }

    /**
     * @return list<Kind>
     */
    private function chosen(?string $source, mixed $answer): array
    {
        if (! str_starts_with((string) $source, KindOptions::KEY . ':')) {
            return [];
        }

        return array_values(array_filter(array_map($this->occasions->kind(...), array_filter((array) $answer, \is_string(...)))));
    }

    /**
     * @param list<Kind> $kinds
     */
    private static function check(array $kinds): void
    {
        $alone = array_find($kinds, static fn (Kind $extra): bool => $extra->needsTicket() && ! array_any($kinds, static fn (Kind $kind): bool => ! $kind->isExtra() && $kind->getOccasion() === $extra->getOccasion()));
        if ($alone !== null) {
            throw new SubmittedDataRejected('yiggle_hive.tickets.needs_ticket', [
                '%ticket%' => $alone->getName(),
            ]);
        }
    }
}
