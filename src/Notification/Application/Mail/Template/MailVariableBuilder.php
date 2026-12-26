<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\Application\Mail\Template;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Domain\Model\Field;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Form\Domain\Receipt\ReceiptInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\MailVariablesInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Money;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class MailVariableBuilder
{
    private const string REPEATABLE_GROUP = 'repeatable_group';

    private const string REFERENCE = 'reference';

    private const string DATE = 'date';

    private const string FORM = 'form';

    /**
     * @param iterable<MailVariablesInterface> $providers
     */
    public function __construct(
        private MailAnswerText $answers,
        #[AutowireIterator(MailVariablesInterface::class)]
        private iterable $providers = [],
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    /**
     * General variables also have Dutch aliases.
     *
     * @param array<string, array<string, mixed>> $visibleData
     * @return array<string, string>
     */
    public function variables(FormInterface $form, SubmissionInterface $submission, array $visibleData, ReceiptInterface $receipt): array
    {
        $variables = [];
        foreach ($form->getSteps() as $step) {
            $stepData = $visibleData[$step->getUuid()] ?? [];
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                if (\is_array($stepData) && \array_key_exists($field->getName(), $stepData) && ! isset($variables[$field->getName()])) {
                    $variables = [...$variables, ...$this->fieldVariables($field, $stepData[$field->getName()])];
                }
            }
        }

        return [...$variables, ...$this->generalVariables($form, $submission, $receipt)];
    }

    /**
     * One variable per field; a repeatable group gives its rows, their count and each row field.
     *
     * @return array<string, string>
     */
    private function fieldVariables(Field $field, mixed $answer): array
    {
        if ($field->getType() === self::REPEATABLE_GROUP) {
            return $this->groupVariables($field->getName(), $this->answers->rows($field->getConfig(), $answer));
        }

        return [
            $field->getName() => $this->answers->text($field, $answer),
        ];
    }

    /**
     * The submission's own and those of other contexts, each also under its Dutch name.
     *
     * @return array<string, string>
     */
    private function generalVariables(FormInterface $form, SubmissionInterface $submission, ReceiptInterface $receipt): array
    {
        $general = [
            self::REFERENCE => $submission->getReference(),
            self::DATE => $this->clock->dayOf($submission->getCreatedAt())->format('d-m-Y'),
            self::FORM => $form->getTitle(),
        ];
        foreach ([
            'referentie' => self::REFERENCE,
            'datum' => self::DATE,
            'formulier' => self::FORM,
        ] as $alias => $name) {
            $general[$alias] = $general[$name];
        }
        $total = $receipt->getCurrency() === '' ? null : new Money($receipt->getTotalMinor(), $receipt->getCurrency());
        foreach ($this->providers as $provider) {
            $general = [...$general, ...$provider->variables($form, $submission, $total)];
        }

        return $general;
    }

    /**
     * In the order the editor's picker shows them.
     *
     * @return list<string>
     */
    public function generalVariableNames(FormInterface $form): array
    {
        $names = [self::REFERENCE, self::DATE];
        foreach ($this->providers as $provider) {
            array_push($names, ...$provider->variableNames($form));
        }

        return [...$names, self::FORM];
    }

    /**
     * @param array<string, array<string, mixed>> $visibleData
     * @return array<string, list<array<string, string>>>
     */
    public function lists(FormInterface $form, array $visibleData): array
    {
        $lists = [];
        foreach ($form->getSteps() as $step) {
            foreach ($step->getStepFields() as $stepField) {
                $field = $stepField->getField();
                if ($field->getType() === self::REPEATABLE_GROUP && ! isset($lists[$field->getName()])) {
                    $lists[$field->getName()] = $this->answers->rows($field->getConfig(), $visibleData[$step->getUuid()][$field->getName()] ?? []);
                }
            }
        }

        return $lists;
    }

    /**
     * Mapped and translated, not flattened.
     */
    public function displayValue(Field $field, mixed $value): mixed
    {
        return $this->answers->display($field, $value);
    }

    /**
     * {{group}} is one line per row, {{group.count}} the number of rows, {{group.field}} a field of all rows.
     *
     * @param list<array<string, string>> $rows
     * @return array<string, string>
     */
    private function groupVariables(string $name, array $rows): array
    {
        $lines = array_map(static function (array $row): string {
            $nr = $row['nr'];
            unset($row['nr']);

            return $nr . '. ' . implode(', ', array_filter($row, static fn (string $part): bool => trim($part) !== ''));
        }, $rows);
        $variables = [
            $name => implode("\n", $lines),
            $name . '.count' => (string) \count($rows),
        ];
        foreach (array_keys($rows[0] ?? []) as $rowField) {
            if ($rowField !== 'nr') {
                $variables[$name . '.' . $rowField] = implode(', ', array_filter(array_column($rows, $rowField), static fn (string $part): bool => trim($part) !== ''));
            }
        }

        return $variables;
    }
}
