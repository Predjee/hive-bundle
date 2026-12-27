<?php

declare(strict_types=1);

namespace Yiggle\Hive\Shop\UserInterface\Controller\Admin;

use Sulu\Component\Security\Authorization\PermissionTypes;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Attribute\Cache;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Yiggle\Hive\Ordering\Domain\Model\OrderInterface;
use Yiggle\Hive\Ordering\Domain\Repository\OrderRepositoryInterface;
use Yiggle\Hive\Shared\Application\Admin\Input\BatchInput;
use Yiggle\Hive\Shared\Application\Admin\Security\RequiresPermission;
use Yiggle\Hive\Shared\UserInterface\Admin\ListQuery;
use Yiggle\Hive\Shop\Application\Fulfilment\PackingSlipsInterface;
use Yiggle\Hive\Submission\Application\Admin\GrantedSubmissions;
use Yiggle\Hive\Submission\Application\Admin\SubmissionAdminKeys;

/**
 * Pages to print and put in the parcel, in the customer's language and without prices, as it may be a gift.
 *
 * @internal
 */
#[AsController]
#[Cache(public: false, noStore: true)]
#[RequiresPermission(SubmissionAdminKeys::SECURITY_CONTEXT, PermissionTypes::VIEW)]
final readonly class PackingSlipAdminController
{
    public const string ROUTE = 'hive_shop_packing_slip';

    public function __construct(
        private GrantedSubmissions $submissions,
        private OrderRepositoryInterface $orders,
        private PackingSlipsInterface $slips,
    ) {
    }

    /**
     * Of an order that was sent, too: with what went.
     */
    #[Route('/admin/api/hive/shop/orders/{uuid}/packing-slip', name: self::ROUTE, methods: ['GET'])]
    public function one(string $uuid): Response
    {
        return $this->page([$uuid]);
    }

    /**
     * `?ids=a,b`: a sheet per order. What holds nothing to send is left out.
     */
    #[Route('/admin/api/hive/shop/packing-slips', name: 'hive_shop_packing_slips', methods: ['GET'])]
    public function several(#[MapQueryString] ListQuery $list): Response
    {
        return $this->page(\array_slice($list->ids() ?? [], 0, BatchInput::MAX));
    }

    /**
     * @param list<string> $uuids
     */
    private function page(array $uuids): Response
    {
        $orders = array_values(array_filter(array_map(fn (string $uuid): ?OrderInterface => $this->orders->findBySubmission($this->submissions->get($uuid, PermissionTypes::VIEW)), $uuids)));

        return new Response($this->slips->page($orders) ?? throw new NotFoundHttpException());
    }
}
