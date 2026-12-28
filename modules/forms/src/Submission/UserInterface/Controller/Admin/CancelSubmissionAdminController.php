<?php

declare(strict_types=1);

namespace Yiggle\Hive\Submission\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\AutowireIterator;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Domain\Mail\RegistrationMailType;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\Input\CancelSubmissionInput;
use Yiggle\Hive\Submission\Application\Admin\Message\CancelSubmissionMessage;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Application\Availability\HandedOverInterface;
use Yiggle\Hive\Submission\Application\Availability\SubmissionReservations;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Model\SubmissionStatus;

/**
 * Both need edit on the submissions of the form. Money is never refunded here.
 *
 * @internal
 */
final class CancelSubmissionAdminController extends AbstractController
{
    /**
     * @param iterable<HandedOverInterface> $handedOver
     */
    public function __construct(
        private readonly GrantedSubmissions $submissions,
        private readonly SubmissionReservations $reservations,
        private readonly TranslatorInterface $translator,
        private readonly AdminCommands $commands,
        #[AutowireIterator(HandedOverInterface::class)]
        private readonly iterable $handedOver = [],
    ) {
    }

    #[Route('/admin/api/hive/submissions/{uuid}/cancel', name: 'hive_submissions_cancel_options', methods: ['GET'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
    public function options(string $uuid, Request $request): JsonResponse
    {
        $submission = $this->granted($uuid);
        if (! $submission->getStatus()->canBeCancelled()) {
            return $this->alreadyCancelled($submission, $request);
        }
        $completed = $submission->getStatus() === SubmissionStatus::Completed;

        $isOrder = $this->reservations->isOrderOfItems($submission);

        return new JsonResponse([
            // Only a completed registration has places to give away; an unfinished one always gives them back.
            'places' => $completed ? $this->reservations->heldPlaces($submission) : 0,
            'waiting' => ! $completed && $this->reservations->heldPlaces($submission) > 0,
            'order' => $isOrder,
            // What nobody sent is still there to sell; a place somebody else may take is for the editor to say.
            'release' => $isOrder && ! array_any([...$this->handedOver], static fn (HandedOverInterface $goods): bool => $goods->hasAnyOf($submission)),
            'paid' => $completed && ($submission->getTotalAmountMinor() ?? 0) > 0,
            'mail' => $submission->getForm()->getMailSettings()->getStatusMail(RegistrationMailType::RegistrationCancelled)->enabled,
        ]);
    }

    #[Route('/admin/api/hive/submissions/{uuid}/cancel', name: 'hive_submissions_cancel', methods: ['POST'])]
    #[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
    public function cancel(string $uuid, #[MapRequestPayload] CancelSubmissionInput $input, Request $request): JsonResponse
    {
        $submission = $this->granted($uuid);
        if (! $submission->getStatus()->canBeCancelled()) {
            return $this->alreadyCancelled($submission, $request);
        }
        $this->commands->send(new CancelSubmissionMessage($uuid, $input->releasePlaces));

        return new JsonResponse([
            'message' => $this->trans('done', $submission, $request),
        ]);
    }

    private function granted(string $uuid): SubmissionInterface
    {
        return $this->submissions->get($uuid, PermissionTypes::EDIT);
    }

    private function alreadyCancelled(SubmissionInterface $submission, Request $request): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->trans('already_cancelled', $submission, $request),
        ], Response::HTTP_CONFLICT);
    }

    private function trans(string $key, SubmissionInterface $submission, Request $request): string
    {
        return $this->translator->trans('yiggle_hive.submission.inbox.cancel.' . ($this->reservations->isOrderOfItems($submission) ? 'order.' : '') . $key, [], 'admin', $request->getLocale());
    }
}
