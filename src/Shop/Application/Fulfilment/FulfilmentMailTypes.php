<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\Application\Fulfilment;

use Yiggle\Hive\Form\Domain\Mail\LifecycleMailTypeInterface;
use Yiggle\Hive\Notification\Application\Mail\Type\LifecycleMailTypeProviderInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentMailType;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Shop\Domain\Repository\FulfilmentRepositoryInterface;
use Yiggle\Hive\Shop\Domain\Repository\ParcelRepositoryInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * An order marked back in the meantime gets no mail.
 *
 * @internal
 */
final readonly class FulfilmentMailTypes implements LifecycleMailTypeProviderInterface
{
    public function __construct(
        private FulfilmentRepositoryInterface $fulfilments,
        private ParcelRepositoryInterface $parcels,
    ) {
    }

    #[\Override]
    public function mailTypes(): iterable
    {
        return FulfilmentMailType::cases();
    }

    #[\Override]
    public function appliesToSubmission(LifecycleMailTypeInterface $type, SubmissionInterface $submission): bool
    {
        $state = $this->fulfilments->ofSubmission($submission->getUuid())?->getState() ?? FulfilmentState::Open;

        return FulfilmentMailType::of($state) === $type || ($type === FulfilmentMailType::Sent && $this->parcels->ofSubmission($submission->getUuid()) !== []);
    }
}
