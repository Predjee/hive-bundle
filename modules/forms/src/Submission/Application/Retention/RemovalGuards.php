<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\Application\Retention;

use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Yiggle\Hive\Form\Application\Admin\FormRemovalInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionMustStay;

/**
 * @internal
 */
final readonly class RemovalGuards implements FormRemovalInterface
{
    /**
     * @param iterable<RemovalGuardInterface> $guards
     */
    public function __construct(
        #[AutowireIterator(RemovalGuardInterface::class)]
        private iterable $guards = [],
    ) {
    }

    /**
     * @throws SubmissionMustStay
     */
    public function assertSubmissionMayGo(SubmissionInterface $submission): void
    {
        foreach ($this->guards as $guard) {
            if ($guard->keepsSubmission($submission)) {
                throw SubmissionMustStay::hasInvoice();
            }
        }
    }

    #[\Override]
    public function assertFormMayGo(string $formUuid): void
    {
        foreach ($this->guards as $guard) {
            if ($guard->keepsForm($formUuid)) {
                throw SubmissionMustStay::ofForm();
            }
        }
    }
}
