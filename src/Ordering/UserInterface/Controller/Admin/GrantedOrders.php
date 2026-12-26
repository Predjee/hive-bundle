<?php

declare(strict_types=1);

namespace Yiggle\Hive\Ordering\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Payment\Application\Admin\PaymentAdminKeys;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Model\SubmissionInterface;

/**
 * The order of a submission, or the submission itself, checked against the permissions on its form.
 *
 * @internal
 */
final readonly class GrantedOrders
{
    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private GrantedForms $forms,
    ) {
    }

    /**
     * Marking paid needs view and edit on the form's submissions.
     */
    public function forSubmissionEditor(string $submissionUuid): OrderInterface
    {
        return $this->orderOf($this->submission($submissionUuid, [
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
            [PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW],
            [PaymentAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT],
        ]);
    }

    /**
     * @param list<array{string, string}> $permissions security context and permission, all needed besides view on the submission
     */
    private function submission(string $uuid, array $permissions): SubmissionInterface
    {
        $submission = $this->submissions->get($uuid, PermissionTypes::VIEW);
        $formUuid = $submission->getForm()->getUuid();
        foreach ($permissions as [$context, $permission]) {
            $this->forms->require($formUuid, $context, $permission);
        }

        return $submission;
    }

    private function orderOf(SubmissionInterface $submission): OrderInterface
    {
        return $this->orders->findBySubmission($submission) ?? throw new NotFoundHttpException();
    }
}
