<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Messenger\Infrastructure\Symfony\Messenger\FlushMiddleware\EnableFlushStamp;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Messenger\Envelope;
use Symfony\Component\Messenger\Exception\HandlerFailedException;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\FormAccessInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shop\Application\Admin\Order\MoveOrderMessage;
use Yiggle\Hive\Shop\Domain\FulfilmentNotPossible;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;
use Yiggle\Hive\Submission\Domain\Repository\SubmissionRepositoryInterface;

/**
 * An order is sent, ready, picked up, or open again: `{trackingUrl, tellCustomer}`, both optional.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class MoveOrderAdminController
{
    public const string ROUTE = 'hive_shop_order_move';

    public function __construct(
        private SubmissionRepositoryInterface $submissions,
        private FormAccessInterface $formAccess,
        private TranslatorInterface $translator,
        #[Autowire(service: 'sulu_message_bus')]
        private MessageBusInterface $messageBus,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/{state}', name: self::ROUTE, requirements: [
        'state' => new EnumRequirement(FulfilmentState::class),
    ], methods: ['POST'])]
    public function __invoke(string $uuid, FulfilmentState $state, Request $request): JsonResponse
    {
        $submission = $this->submissions->findByUuid($uuid) ?? throw new NotFoundHttpException();
        $this->formAccess->isGranted($submission->getForm()->getUuid(), SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::EDIT) || throw new AccessDeniedHttpException();
        $data = $request->getPayload();
        $link = trim($data->getString('trackingUrl'));

        try {
            $this->messageBus->dispatch(new Envelope(new MoveOrderMessage($uuid, $state, $link === '' ? null : $link, $data->getBoolean('tellCustomer')), [new EnableFlushStamp()]));
        } catch (HandlerFailedException $exception) {
            $refusal = $exception->getPrevious();

            return $refusal instanceof FulfilmentNotPossible ? $this->message($refusal->getMessage(), $request, Response::HTTP_UNPROCESSABLE_ENTITY) : throw $exception;
        } catch (FulfilmentNotPossible $refusal) {
            return $this->message($refusal->getMessage(), $request, Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        return $this->message('yiggle_hive.shop.orders.moved.' . $state->value, $request);
    }

    private function message(string $key, Request $request, int $status = Response::HTTP_OK): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->translator->trans($key, [], 'admin', $request->getLocale()),
        ], $status);
    }
}
