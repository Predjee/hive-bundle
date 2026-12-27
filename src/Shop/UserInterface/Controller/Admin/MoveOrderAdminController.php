<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\EnumRequirement;
use Symfony\Contracts\Translation\TranslatorInterface;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\AdminCommands;
use Yiggle\Hive\Shop\Application\Admin\Order\MoveOrderMessage;
use Yiggle\Hive\Shop\Application\Fulfilment\DeliveriesInterface;
use Yiggle\Hive\Shop\Domain\FulfilmentState;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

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
        private GrantedSubmissions $submissions,
        private TranslatorInterface $translator,
        private AdminCommands $commands,
        private DeliveriesInterface $deliveries,
    ) {
    }

    #[Route('/admin/api/hive/shop/orders/{uuid}/{state}', name: self::ROUTE, requirements: [
        'state' => new EnumRequirement(FulfilmentState::class),
    ], methods: ['POST'])]
    public function __invoke(string $uuid, FulfilmentState $state, Request $request): JsonResponse
    {
        $this->submissions->get($uuid, PermissionTypes::EDIT);
        $data = $request->getPayload();
        $link = trim($data->getString('trackingUrl'));

        $this->commands->send(new MoveOrderMessage($uuid, $state, $link === '' ? null : $link, $data->getBoolean('tellCustomer'), self::units($data), $data->getBoolean('restFollows', true)));
        $moved = ($this->deliveries->ofSubmissions([$uuid])[$uuid] ?? null)?->state === FulfilmentState::Open && $state === FulfilmentState::Sent ? 'part' : $state->value;

        return new JsonResponse([
            'message' => $this->translator->trans('yiggle_hive.shop.orders.moved.' . $moved, [], 'admin', $request->getLocale()),
        ]);
    }

    /**
     * @param InputBag<string> $data
     *
     * @return array<int, int>|null by the id of the order line
     */
    private static function units(InputBag $data): ?array
    {
        if (! $data->has('units')) {
            return null;
        }
        $units = [];
        foreach ($data->all('units') as $lineId => $number) {
            $units[(int) $lineId] = is_numeric($number) ? (int) $number : 0;
        }

        return $units;
    }
}
