<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Returns\Application\Admin\Message\EndReturnMessage;
use Yiggle\Hive\Returns\Application\Admin\Message\MakeReturnLabelMessage;
use Yiggle\Hive\Returns\Application\Admin\Message\ReceiveReturnMessage;
use Yiggle\Hive\Returns\Domain\Repository\ReturnRepositoryInterface;
use Yiggle\Hive\Returns\Domain\ReturnedLine;
use Yiggle\Hive\Returns\Domain\ReturnReason;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Returns\UserInterface\Admin\GrantedReturns;
use Yiggle\Hive\Returns\UserInterface\Admin\UnitsPerLine;
use Yiggle\Hive\Returns\UserInterface\Website\LabelFile;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * What happens to a return at the shop.
 *
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class ReturnAdminController
{
    private const string PATH = '/admin/api/hive/returns/{id}';

    public function __construct(
        private GrantedReturns $returns,
        private ReturnRepositoryInterface $repository,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
    ) {
    }

    #[Route(self::PATH . '/receive', name: 'hive_return_announced', methods: ['GET'])]
    public function announced(string $id): JsonResponse
    {
        $return = $this->returns->get($id, PermissionTypes::VIEW);

        return new JsonResponse([
            'isBroken' => $return->getReason() === ReturnReason::Damaged,
            'goods' => array_map(static fn (ReturnedLine $line): array => [
                'id' => $line->line,
                'units' => $line->units,
                'label' => $line->label,
                'number' => $line->number,
            ], $return->getLines()),
        ]);
    }

    #[Route(self::PATH . '/receive', name: 'hive_return_receive', methods: ['POST'])]
    public function receive(string $id, Request $request): JsonResponse
    {
        $this->returns->get($id, PermissionTypes::EDIT);
        $data = $request->getPayload();
        $this->commands->send(new ReceiveReturnMessage($id, UnitsPerLine::in($data, 'received'), UnitsPerLine::in($data, 'sellable'), $data->getBoolean('tellCustomer')));

        return $this->done('received', $request);
    }

    #[Route(self::PATH . '/{state}', name: 'hive_return_end', requirements: [
        'state' => 'settled|cancelled',
    ], methods: ['POST'])]
    public function end(string $id, ReturnState $state, Request $request): JsonResponse
    {
        $this->returns->get($id, PermissionTypes::EDIT);
        $this->commands->send(new EndReturnMessage($id, $state));

        return $this->done($state->value, $request);
    }

    #[Route('/admin/api/hive/returns/{id}/label', name: 'hive_return_label', methods: ['GET'])]
    public function label(string $id): Response
    {
        return LabelFile::of($this->repository->labelOf($this->returns->get($id, PermissionTypes::VIEW)) ?? throw new NotFoundHttpException());
    }

    #[Route(self::PATH . '/label', name: 'hive_return_label_make', methods: ['POST'])]
    public function makeLabel(string $id, Request $request): JsonResponse
    {
        $this->returns->get($id, PermissionTypes::EDIT);
        $this->commands->send(new MakeReturnLabelMessage($id));

        return $this->done('labelled', $request);
    }

    private function done(string $what, Request $request): JsonResponse
    {
        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.returns.done.' . $what, [], 'admin', $request->getLocale()),
        ]);
    }
}
