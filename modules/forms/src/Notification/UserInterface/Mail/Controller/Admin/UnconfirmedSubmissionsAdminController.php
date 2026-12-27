<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\UserInterface\Mail\Controller\Admin;

use Psr\Clock\ClockInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\Clock\NativeClock;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Notification\Application\Monitoring\MissingConfirmations;
use Yiggle\Hive\Processing\Application\Admin\ProcessingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * Submissions whose confirmation has not gone out in time.
 *
 * @internal
 */
#[AsController]
final readonly class UnconfirmedSubmissionsAdminController
{
    public function __construct(
        private MissingConfirmations $missing,
        private TranslatorInterface $translator,
        private ClockInterface $clock = new NativeClock(),
    ) {
    }

    #[Route(ProcessingAdminKeys::API . '/unconfirmed', name: 'hive_processing_unconfirmed', methods: ['GET'])]
    #[RequiresPermission(ProcessingAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function __invoke(Request $request): JsonResponse
    {
        $locale = $request->getLocale();

        return ListAnswer::whole('hive_unconfirmed_submissions', array_map(fn (SubmissionInterface $submission): array => [
            'id' => $submission->getUuid(),
            'reference' => $submission->getReference(),
            'createdAt' => $submission->getCreatedAt()->format(\DATE_ATOM),
            'form' => $submission->getForm()->getTitle(),
            'status' => $this->translator->trans('yiggle_hive.submission.status.' . $submission->getStatus()->value, [], 'yiggle_hive', $locale),
        ], $this->missing->submissions($this->clock->now())));
    }
}
