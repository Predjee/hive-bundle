<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Export;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Pricing\FormPaymentProfileInterface;
use Yiggle\Hive\Form\Domain\Condition\ConditionFieldReference;
use Yiggle\Hive\Form\Domain\Condition\ConditionOperator;
use Yiggle\Hive\Form\Domain\Condition\ConditionRule;
use Yiggle\Hive\Form\Domain\Model\FormInterface;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Shared\Domain\Money\Currency;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Answer filters may only use the fields and operators of that form, so nothing arbitrary reaches the data.
 *
 * @internal
 * @phpstan-import-type FilterField from ExportFilterQuestions
 */
final readonly class ExportFilterFactory
{
    public function __construct(
        private ExportFilterQuestions $questions,
        private TranslatorInterface $translator,
        private FormPaymentProfileInterface $payments,
        private SpreadsheetExportWriterInterface $spreadsheets,
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    /**
     * @return array{formats: list<string>, hasPayment: bool, currency: string, statuses: list<array{value: string, label: string}>, defaultStatuses: list<string>, fields: list<FilterField>}
     */
    public function options(FormInterface $form, string $locale): array
    {
        return [
            'formats' => $this->spreadsheets->isSupported() ? ['xlsx', 'csv'] : ['csv'],
            'hasPayment' => $this->payments->collectsPayment($form),
            'currency' => $this->payments->currency($form),
            'statuses' => array_map(fn (SubmissionStatus $status): array => [
                'value' => $status->value,
                'label' => $this->translator->trans('yiggle_hive.submission.status.' . $status->value, [], 'yiggle_hive', $locale),
            ], $this->statuses()),
            'defaultStatuses' => $this->defaultStatuses($form),
            'fields' => array_values($this->questions->of($form, $locale)),
        ];
    }

    /**
     * Completed only for a form that collects payment; otherwise everything but cancelled.
     *
     * @return list<string>
     */
    public function defaultStatuses(FormInterface $form): array
    {
        if ($this->payments->collectsPayment($form)) {
            return [SubmissionStatus::Completed->value];
        }

        return array_values(array_map(
            static fn (SubmissionStatus $status): string => $status->value,
            array_filter($this->statuses(), static fn (SubmissionStatus $status): bool => $status !== SubmissionStatus::Cancelled),
        ));
    }

    /**
     * @return list<SubmissionStatus>
     */
    private function statuses(): array
    {
        return array_values(array_filter(
            SubmissionStatus::cases(),
            fn (SubmissionStatus $status): bool => $this->payments->offersPayments() || $status !== SubmissionStatus::AwaitingPayment,
        ));
    }

    /**
     * @param array<string, mixed> $query
     *
     * @throws \InvalidArgumentException when a value is not valid for this form
     */
    public function fromQuery(FormInterface $form, array $query): SubmissionExportFilter
    {
        $from = self::edge($query['from'] ?? null, $this->clock->startOf(...));
        $until = self::edge($query['to'] ?? null, $this->clock->endOf(...));
        if ($from !== null && $until !== null && $until <= $from) {
            throw new \InvalidArgumentException('The period ends before it starts.');
        }

        $statuses = [];
        foreach ((array) ($query['statuses'] ?? []) as $status) {
            if ($status === '') {
                continue;
            }
            $statuses[] = SubmissionStatus::tryFrom(\is_string($status) ? $status : '') ?? throw new \InvalidArgumentException('Unknown submission status.');
        }

        return new SubmissionExportFilter(
            from: $from,
            until: $until,
            statuses: $statuses,
            minTotalMinor: $this->minor($query['minTotal'] ?? null, $currency = Currency::of($this->payments->currency($form))),
            maxTotalMinor: $this->minor($query['maxTotal'] ?? null, $currency),
            fields: $this->fieldFilters($form, $query['filters'] ?? null),
        );
    }

    /**
     * @return list<ExportFieldFilter>
     */
    private function fieldFilters(FormInterface $form, mixed $raw): array
    {
        if ($raw === null || $raw === '' || $raw === '[]') {
            return [];
        }
        $fields = $this->questions->of($form);

        return array_map(static fn (mixed $filter): ExportFieldFilter => self::fieldFilter($fields, $filter), self::decoded($raw));
    }

    /**
     * @return list<mixed>
     */
    private static function decoded(mixed $raw): array
    {
        $filters = \is_string($raw) ? json_decode($raw, true) : null;
        if (! \is_array($filters) || ! array_is_list($filters)) {
            throw new \InvalidArgumentException('Invalid answer filters.');
        }

        return $filters;
    }

    /**
     * A filter on a question the form offers, with an operator that question allows; a question inside a repeatable
     * group is tested per row.
     *
     * @param array<string, FilterField> $fields by key
     */
    private static function fieldFilter(array $fields, mixed $filter): ExportFieldFilter
    {
        $field = \is_array($filter) && \is_string($filter['key'] ?? null) ? ($fields[$filter['key']] ?? null) : null;
        $operator = \is_array($filter) && \is_string($filter['operator'] ?? null) ? ConditionOperator::tryFrom($filter['operator']) : null;
        if ($field === null || $operator === null || ! \in_array($operator->value, $field['operators'], true)) {
            throw new \InvalidArgumentException('Unknown field or operator in the answer filters.');
        }
        $reference = new ConditionFieldReference($field['group'] === null ? $field['step'] : ConditionFieldReference::CURRENT_ROW, $field['field']);

        return new ExportFieldFilter($field['step'], new ConditionRule($reference, $operator, $filter['value'] ?? null), $field['group']);
    }

    /**
     * @param \Closure(string): \DateTimeImmutable $moment
     */
    private static function edge(mixed $day, \Closure $moment): ?\DateTimeImmutable
    {
        if ($day === null || $day === '') {
            return null;
        }

        return $moment(\is_string($day) ? $day : '');
    }

    private function minor(mixed $value, Currency $currency): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }
        $normalized = \is_string($value) ? str_replace(',', '.', $value) : $value;
        if (! is_numeric($normalized)) {
            throw new \InvalidArgumentException('Invalid amount.');
        }

        return $currency->toMinor(\is_string($normalized) ? $normalized : (string) $normalized);
    }
}
