<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\MapRequestPayload;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Application\Admin\OrderingAdminKeys;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shared\UserInterface\Admin\ListAnswer;
use Yiggle\Hive\Shop\Application\Admin\Agreement\CreatePriceAgreementMessage;
use Yiggle\Hive\Shop\Application\Admin\Agreement\ModifyPriceAgreementMessage;
use Yiggle\Hive\Shop\Application\Admin\Agreement\PriceAgreementInput;
use Yiggle\Hive\Shop\Application\Admin\Agreement\PriceAgreementRow;
use Yiggle\Hive\Shop\Application\Admin\Agreement\RemovePriceAgreementMessage;
use Yiggle\Hive\Shop\Application\Admin\ShopAdminKeys;
use Yiggle\Hive\Shop\Application\Sale\Sales;
use Yiggle\Hive\Shop\Domain\AgreedStep;
use Yiggle\Hive\Shop\Domain\AgreementScope;
use Yiggle\Hive\Shop\Domain\Model\PriceAgreement;
use Yiggle\Hive\Shop\Domain\Repository\PriceAgreementRepositoryInterface;

/**
 * *Sales > Price agreements*: part of setting up the shop, so it needs the permission of the shop settings.
 *
 * @internal
 */
#[AsController]
final readonly class PriceAgreementAdminController
{
    private const string PATH = '/admin/api/hive/shop/price-agreements';

    private const string CONTEXT = OrderingAdminKeys::SHOP_SETTINGS_SECURITY_CONTEXT;

    public function __construct(
        private PriceAgreementRepositoryInterface $agreements,
        private PriceAgreementRow $rows,
        private AdminCommands $commands,
        private Sales $sales,
    ) {
    }

    #[Route(self::PATH, name: 'hive_shop_price_agreements_list', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function list(Request $request): JsonResponse
    {
        $rows = array_map(fn (PriceAgreement $agreement): array => $this->rows->of($agreement, $request->getLocale()), $this->agreements->all());

        return ListAnswer::whole(ShopAdminKeys::RESOURCE_KEY_AGREEMENTS, $rows);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_price_agreements_detail', methods: ['GET'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::VIEW)]
    public function detail(string $id): JsonResponse
    {
        return new JsonResponse($this->data($this->agreements->get($id) ?? throw new NotFoundHttpException()));
    }

    #[Route(self::PATH, name: 'hive_shop_price_agreements_create', methods: ['POST'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function create(#[MapRequestPayload] PriceAgreementInput $input): JsonResponse
    {
        return new JsonResponse($this->data($this->commands->write(new CreatePriceAgreementMessage($input), PriceAgreement::class)), Response::HTTP_CREATED);
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_price_agreements_update', methods: ['PUT'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function update(string $id, #[MapRequestPayload] PriceAgreementInput $input): JsonResponse
    {
        return new JsonResponse($this->data($this->commands->write(new ModifyPriceAgreementMessage($id, $input), PriceAgreement::class)));
    }

    #[Route(self::PATH . '/{id}', name: 'hive_shop_price_agreements_delete', methods: ['DELETE'])]
    #[RequiresPermission(self::CONTEXT, PermissionTypes::EDIT)]
    public function delete(string $id): JsonResponse
    {
        $this->commands->send(new RemovePriceAgreementMessage($id));

        return new JsonResponse(null, Response::HTTP_NO_CONTENT);
    }

    /**
     * @return array<string, mixed>
     */
    private function data(PriceAgreement $agreement): array
    {
        return [
            'id' => $agreement->getId(),
            'name' => $agreement->getName(),
            'group' => $agreement->getGroupId() ?? ShopAdminKeys::AGREEMENT_WITH_EVERYBODY,
            'scope' => $agreement->getScope()->value,
            'collections' => $agreement->getScope() === AgreementScope::Collections ? $agreement->getCovered() : [],
            'products' => $agreement->getScope() === AgreementScope::Products ? $agreement->getCovered() : [],
            'steps' => array_map(fn (AgreedStep $step): array => [
                'type' => 'step',
                'from' => $step->from,
                'value' => $this->sales->write($step->value),
            ], $agreement->getSteps()),
            'active' => $agreement->isActive(),
        ];
    }
}
