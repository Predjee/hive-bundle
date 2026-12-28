<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;
use Yiggle\Hive\Submission\Application\Availability\HandedOverInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal
 */
final readonly class SentGoods implements HandedOverInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private ParcelRepositoryInterface $parcels,
    ) {
    }

    #[\Override]
    public function hasAnyOf(SubmissionInterface $submission): bool
    {
        $state = $this->fulfilments->ofSubmission($submission->getUuid())?->getState();

        return \in_array($state?->value, FulfilmentState::done(), true) || $this->parcels->ofSubmission($submission->getUuid()) !== [];
    }
}
