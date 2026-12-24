<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Admin;

use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Money\MoneyFormatter;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Submissions as rows of the admin inbox, with the columns other contexts add.
 *
 * @internal
 */
final readonly class SubmissionListRows
{
    public function __construct(
        private SubmissionListColumns $columns,
        private MoneyFormatter $money,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * @param list<SubmissionInterface> $submissions
     * @return list<array<string, scalar|null>>
     */
    public function of(array $submissions, string $locale): array
    {
        $columns = $this->columns->for($submissions, $locale);

        return array_map(
            fn (SubmissionInterface $submission): array => [...$this->row($submission, $locale), ...$columns[$submission->getUuid()] ?? []],
            $submissions,
        );
    }

    /**
     * @return array<string, scalar|null>
     */
    public function one(SubmissionInterface $submission, string $locale): array
    {
        return $this->of([$submission], $locale)[0];
    }

    /**
     * @return array<string, string|int|bool|null>
     */
    private function row(SubmissionInterface $submission, string $locale): array
    {
        $cents = $submission->getTotalAmountMinor();

        return [
            'id' => $submission->getUuid(),
            'reference' => $submission->getReference(),
            'createdAt' => $submission->getCreatedAt()->format(\DATE_ATOM),
            'total' => $cents !== null && $cents > 0 ? $this->money->format($cents, $submission->getCurrency(), $locale) : null,
            'status' => $this->translator->trans('yiggle_hive.submission.status.' . $submission->getStatus()->value, [], 'yiggle_hive', $locale),
            'handled' => $submission->getHandledAt() !== null,
            'amount' => $cents,
            'currency' => $submission->getCurrency(),
            'submissionStatus' => $submission->getStatus()->value,
        ];
    }
}
