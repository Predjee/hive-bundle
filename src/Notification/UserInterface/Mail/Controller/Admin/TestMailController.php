<?php

declare(strict_types=1);

namespace Yiggle\Hive\Notification\UserInterface\Mail\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Form\Application\Admin\FormAdminPermissions;
use Yiggle\Hive\Form\Domain\Repository\FormRepositoryInterface;
use Yiggle\Hive\Notification\Application\Mail\Port\AdminMailRecipientInterface;
use Yiggle\Hive\Notification\Application\Mail\Test\TestMails;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;

/**
 * Filled with example answers.
 *
 * @internal
 */
#[Route('/admin/api/hive/forms/{id}/test-mail', name: 'hive_admin_test_mail', methods: ['POST'])]
final class TestMailController extends AbstractController
{
    public function __construct(
        private readonly FormRepositoryInterface $forms,
        private readonly AdminMailRecipientInterface $recipient,
        private readonly TestMails $testMails,
        private readonly TranslatorInterface $translator,
        private readonly FormAccessInterface $formAccess,
    ) {
    }

    #[RequiresPermission(FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::ADD)]
    public function __invoke(Request $request, string $id): JsonResponse
    {
        $this->formAccess->isGranted($id, FormAdminPermissions::SECURITY_CONTEXT, PermissionTypes::ADD) || throw new AccessDeniedHttpException();
        $form = $this->forms->findByUuid($id) ?? throw new NotFoundHttpException();
        $to = $this->recipient->current();
        if ($to === null) {
            return $this->json([
                'message' => $this->translator->trans('yiggle_hive.mail.test_mail.no_address', [], 'admin'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $sent = $this->testMails->send($form, $to, $request->getSchemeAndHttpHost());
        if ($sent === 0) {
            return $this->json([
                'message' => $this->translator->trans('yiggle_hive.mail.test_mail.no_sender', [], 'admin'),
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->json([
            'to' => $to,
            'sent' => $sent,
        ]);
    }
}
