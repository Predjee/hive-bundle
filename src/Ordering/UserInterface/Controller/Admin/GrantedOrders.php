<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * The order of a submission, or the submission itself, checked against the permissions on its form.
 *
 * @internal
 */
final readonly class GrantedOrders
{
    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private OrderRepositoryInterface $orders,
        private FormAccessInterface $formAccess,
    ) {
    }

    /**
     * Marking paid needs view and edit on the form's submissions.
     */
    public function forSubmissionEditor(string $submissionUuid): OrderInterface
    {
        return $this->orderOf($this->submission($submissionUuid, [
            [SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW],
            [SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT],
        ]));
    }

    /**
     * Money going back needs view on the form's submissions and view and edit on its payments.
     */
    public function forPaymentEditor(string $submissionUuid): OrderInterface
    {
        return $this->orderOf($this->paymentSubmission($submissionUuid));
    }

    public function paymentSubmission(string $submissionUuid): SubmissionInterface
    {
        return $this->submission($submissionUuid, [
            [SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW],
            [PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW],
            [PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT],
        ]);
    }

    /**
     * @param list<array{string, string}> $permissions security context and permission, all needed
     */
    private function submission(string $uuid, array $permissions): SubmissionInterface
    {
        $submission = $this->submissions->findByUuid($uuid) ?? throw new NotFoundHttpException();
        $formUuid = $submission->getForm()->getUuid();
        foreach ($permissions as [$context, $permission]) {
            $this->formAccess->isGranted($formUuid, $context, $permission) || throw new AccessDeniedHttpException();
        }

        return $submission;
    }

    private function orderOf(SubmissionInterface $submission): OrderInterface
    {
        return $this->orders->findBySubmission($submission) ?? throw new NotFoundHttpException();
    }
}
