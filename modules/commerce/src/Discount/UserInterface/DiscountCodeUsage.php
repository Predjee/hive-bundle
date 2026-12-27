<?php

declare(strict_types=1);

namespace Yiggle\Hive\Discount\UserInterface;

use Yiggle\Hive\Discount\Domain\Model\DiscountCode;
use Yiggle\Hive\Shared\Application\Time\SiteClock;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * @internal
 */
final readonly class DiscountCodeUsage
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private SiteClock $clock = new SiteClock(),
    ) {
    }

    /**
     * Null while unused or when the submission was deleted.
     *
     * @return array{label: string, form: string, at: \DateTimeImmutable}|null
     */
    public function usedOn(DiscountCode $code, string $locale): ?array
    {
        $uuid = $code->usage()->usedBy();
        $submission = $uuid !== null ? $this->submissions->findByUuid($uuid) : null;
        if ($submission === null) {
            return null;
        }

        return [
            'label' => \sprintf('%s, %s', $submission->getForm()->getTitle(), $this->clock->dateTimeText($submission->getCreatedAt(), $locale)),
            'form' => $submission->getForm()->getUuid(),
            'at' => $submission->getCreatedAt(),
        ];
    }
}
