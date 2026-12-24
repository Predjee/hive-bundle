<?php

declare(strict_types=1);

namespace Yiggle\Hive\Processing\UserInterface\Controller\Admin;

use Psr\Clock\ClockInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Mail\Confirmation\ConfirmationDelivery;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Processing\Application\Monitoring\ProcessingOverviewBuilder;
use Yiggle\Hive\Processing\Application\Query\ProcessingQueryInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * @internal Submissions whose confirmation has not gone out in time.
 */
#[AsController]
final readonly class UnconfirmedSubmissionsAdminController
{
    public function __construct(
        private ProcessingQueryInterface $processing,
        private TranslatorInterface $translator,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[Route(ProcessingCollection::PATH . '/unconfirmed', name: 'hive_processing_unconfirmed', methods: ['GET'])]
    #[RequiresPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request): JsonResponse
    {
        $before = ProcessingOverviewBuilder::unconfirmedBefore($this->clock->now());
        $locale = $request->getLocale();

        return ProcessingCollection::of(
            ProcessingAdminKeys::RESOURCE_KEY_UNCONFIRMED,
            array_map(fn (SubmissionInterface $submission): array => [
                'id' => $submission->getUuid(),
                'reference' => $submission->getReference(),
                'createdAt' => $submission->getCreatedAt()->format(\DATE_ATOM),
                'form' => $submission->getForm()->getTitle(),
                'status' => $this->translator->trans('yiggle_hive.submission.status.' . $submission->getStatus()->value, [], 'yiggle_hive', $locale),
            ], $this->processing->findUnconfirmed(ConfirmationDelivery::TYPES, $before, FailedMessageRows::LIST_LIMIT)),
            $this->processing->countUnconfirmed(ConfirmationDelivery::TYPES, $before),
        );
    }
}
