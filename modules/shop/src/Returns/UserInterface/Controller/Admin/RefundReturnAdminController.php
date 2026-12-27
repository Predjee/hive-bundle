<?php

declare(strict_types=1);

namespace Yiggle\Hive\Returns\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Form\Application\Admin\GrantedForms;
use Yiggle\Hive\Ordering\Application\Refund\MoneyOfOrdersInterface;
use Yiggle\Hive\Returns\Application\Admin\Message\RefundReturnMessage;
use Yiggle\Hive\Returns\Application\Admin\ReturnRefund;
use Yiggle\Hive\Returns\Domain\Model\CustomerReturn;
use Yiggle\Hive\Returns\Domain\ReturnRefused;
use Yiggle\Hive\Returns\Domain\ReturnState;
use Yiggle\Hive\Returns\UserInterface\Admin\GrantedReturns;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\Domain\WholeNumber;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * @internal
 */
#[AsController]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
#[RequiresPermission(MoneyOfOrdersInterface::SECURITY_CONTEXT, PermissionTypes::EDIT)]
final readonly class RefundReturnAdminController
{
    private const string PATH = '/admin/api/hive/returns/{id}/refund';

    public function __construct(
        private GrantedReturns $returns,
        private GrantedForms $forms,
        private ReturnRefund $refund,
        private AdminCommands $commands,
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * `?with=3,4`: positions besides the goods; left out for what goes back by itself.
     */
    #[Route(self::PATH, name: 'hive_return_refund_plan', methods: ['GET'])]
    public function plan(string $id, Request $request): JsonResponse
    {
        $with = $request->query->has('with') ? self::positions(explode(',', $request->query->getString('with'))) : null;

        return new JsonResponse($this->refund->plan($this->received($id), $with, $request->getLocale()));
    }

    #[Route(self::PATH, name: 'hive_return_refund', methods: ['POST'])]
    public function refund(string $id, Request $request): JsonResponse
    {
        $this->received($id);
        $isBack = $this->commands->send(new RefundReturnMessage($id, self::positions($request->getPayload()->all('with')))) === true;

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.returns.done.' . ($isBack ? 'refunded' : 'on_its_way'), [], 'admin', $request->getLocale()),
        ]);
    }

    private function received(string $id): CustomerReturn
    {
        $return = $this->returns->get($id, PermissionTypes::VIEW);
        $this->forms->require($return->getOrder()->getSubmission()->getForm()->getUuid(), MoneyOfOrdersInterface::SECURITY_CONTEXT, PermissionTypes::EDIT);

        return $return->getState() === ReturnState::Received ? $return : throw ReturnRefused::alreadyMoved();
    }

    /**
     * @param array<mixed> $positions
     *
     * @return list<int>
     */
    private static function positions(array $positions): array
    {
        return array_values(array_filter(array_map(WholeNumber::of(...), $positions), \is_int(...)));
    }
}
